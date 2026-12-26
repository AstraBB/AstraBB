<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Board;
use App\Models\CustomPage;
use App\Models\FaqCategory;
use App\Models\FaqItem;
use App\Models\FaqSlugRedirect;
use App\Models\Setting;
use App\Models\UserGroup;
use App\Support\BoardIcons;
use App\Support\CmsHtmlSanitizer;
use App\Support\FaqManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcpFaqController extends Controller
{
    public function index(Request $request): View
    {
        FaqManager::ensureInitialized();

        $search = trim((string) $request->query('q', ''));
        $categoryId = (int) $request->query('category_id', 0);
        $status = (string) $request->query('status', 'all');

        $categories = FaqCategory::query()
            ->withCount('items')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $query = FaqItem::query()
            ->with('category')
            ->orderBy('faq_category_id')
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($categoryId > 0) {
            $query->where('faq_category_id', $categoryId);
        }
        if ($status === 'published') {
            $query->where('is_published', true);
        } elseif ($status === 'draft') {
            $query->where('is_published', false);
        }
        if ($search !== '') {
            $query->where(function ($sub) use ($search): void {
                $sub->where('question', 'like', '%'.$search.'%')
                    ->orWhere('answer_html', 'like', '%'.$search.'%')
                    ->orWhere('slug', 'like', '%'.$search.'%');
            });
        }

        $items = $query->get();
        $totalItemsCount = FaqItem::query()->count();
        $totalCategoriesCount = $categories->count();
        $hasPendingLegacyImport = FaqManager::hasPendingLegacyImport();
        $linkableModules = FaqManager::linkableModules();
        $moduleEnabledMap = [];
        foreach (array_keys($linkableModules) as $modKey) {
            $moduleEnabledMap[$modKey] = Setting::featureEnabled($modKey);
        }
        $isCatalogEmpty = $categories->isEmpty() && $totalItemsCount === 0;
        $hasActiveFilters = $search !== '' || $categoryId > 0 || $status !== 'all';

        // Group items by category in exact public FAQ category order
        $itemsByCategory = $items->groupBy('faq_category_id');
        $groupedCategories = $categories
            ->when($categoryId > 0, fn ($col) => $col->where('id', $categoryId))
            ->map(function (FaqCategory $cat) use ($itemsByCategory): array {
                return [
                    'category' => $cat,
                    'items' => ($itemsByCategory->get($cat->id) ?? collect())->values(),
                ];
            })
            ->when($hasActiveFilters, fn ($col) => $col->filter(fn (array $entry): bool => $entry['items']->isNotEmpty()))
            ->values();

        return view('acp.faq.index', compact(
            'categories',
            'groupedCategories',
            'items',
            'totalItemsCount',
            'totalCategoriesCount',
            'search',
            'categoryId',
            'status',
            'hasActiveFilters',
            'hasPendingLegacyImport',
            'linkableModules',
            'moduleEnabledMap',
            'isCatalogEmpty'
        ));
    }

    public function create(Request $request): View
    {
        FaqManager::ensureInitialized();

        $item = new FaqItem([
            'faq_category_id' => (int) $request->query('category_id', 0) ?: (FaqCategory::query()->orderBy('sort_order')->value('id') ?? 0),
            'is_published' => (bool) Auth::user()?->canPermission('admin.faq.publish'),
            'visibility' => FaqItem::VISIBILITY_PUBLIC,
        ]);

        return view('acp.faq.edit', array_merge($this->formContext(), [
            'item' => $item,
            'isNew' => true,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateItem($request);
        $canPublish = (bool) Auth::user()?->canPermission('admin.faq.publish');
        $isPublished = $request->boolean('is_published') && $canPublish;

        $slug = FaqManager::uniqueItemSlug(($data['slug'] ?? '') ?: $data['question']);
        $maxSort = (int) FaqItem::query()->where('faq_category_id', $data['faq_category_id'])->max('sort_order');

        $item = FaqItem::create([
            'faq_category_id' => $data['faq_category_id'],
            'slug' => $slug,
            'question' => trim($data['question']),
            'answer_html' => CmsHtmlSanitizer::sanitize($data['answer_html']),
            'sort_order' => $maxSort + 10,
            'is_published' => $isPublished,
            'visibility' => $data['visibility'],
            'allowed_group_ids' => $data['visibility'] === FaqItem::VISIBILITY_GROUPS
                ? array_values(array_map('intval', (array) ($data['allowed_group_ids'] ?? [])))
                : null,
            'required_module' => ($data['required_module'] ?? '') !== '' ? $data['required_module'] : null,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        FaqManager::flushCache();
        AuditLog::record('admin', 'faq.create', 'FAQ-Frage „'.$item->question.'“ erstellt.', $item);

        return redirect()->route('acp.faq.index')
            ->with('status', 'FAQ-Frage „'.$item->question.'“ wurde gespeichert.');
    }

    public function edit(FaqItem $item): View
    {
        return view('acp.faq.edit', array_merge($this->formContext(), [
            'item' => $item,
            'isNew' => false,
        ]));
    }

    public function update(Request $request, FaqItem $item): RedirectResponse
    {
        $data = $this->validateItem($request);
        $canPublish = (bool) Auth::user()?->canPermission('admin.faq.publish');
        $isPublished = $canPublish ? $request->boolean('is_published') : $item->is_published;

        $oldSlug = $item->slug;
        $newSlug = FaqManager::uniqueItemSlug(($data['slug'] ?? '') ?: $data['question'], $item->id);

        if ($oldSlug !== $newSlug) {
            FaqSlugRedirect::query()->updateOrCreate(
                ['old_slug' => $oldSlug],
                ['faq_item_id' => $item->id, 'created_at' => now()]
            );
            FaqSlugRedirect::query()->where('old_slug', $newSlug)->delete();
        }

        $item->update([
            'faq_category_id' => $data['faq_category_id'],
            'slug' => $newSlug,
            'question' => trim($data['question']),
            'answer_html' => CmsHtmlSanitizer::sanitize($data['answer_html']),
            'is_published' => $isPublished,
            'visibility' => $data['visibility'],
            'allowed_group_ids' => $data['visibility'] === FaqItem::VISIBILITY_GROUPS
                ? array_values(array_map('intval', (array) ($data['allowed_group_ids'] ?? [])))
                : null,
            'required_module' => ($data['required_module'] ?? '') !== '' ? $data['required_module'] : null,
            'updated_by' => Auth::id(),
        ]);

        FaqManager::flushCache();
        AuditLog::record('admin', 'faq.update', 'FAQ-Frage „'.$item->question.'“ bearbeitet.', $item);

        return redirect()->route('acp.faq.edit', $item)
            ->with('status', 'Änderungen an „'.$item->question.'“ wurden gespeichert.');
    }

    public function toggle(FaqItem $item): RedirectResponse
    {
        $item->update([
            'is_published' => ! $item->is_published,
            'updated_by' => Auth::id(),
        ]);

        FaqManager::flushCache();
        AuditLog::record('admin', 'faq.toggle', 'FAQ-Frage „'.$item->question.'“ '.($item->is_published ? 'veröffentlicht' : 'deaktiviert').'.', $item);

        return back()->with('status', 'Status für „'.$item->question.'“ wurde geändert.');
    }

    public function duplicate(FaqItem $item): RedirectResponse
    {
        $copy = FaqItem::create([
            'faq_category_id' => $item->faq_category_id,
            'slug' => FaqManager::uniqueItemSlug($item->slug.'-kopie'),
            'question' => $item->question.' (Kopie)',
            'answer_html' => $item->answer_html,
            'sort_order' => $item->sort_order + 1,
            'is_published' => false,
            'visibility' => $item->visibility,
            'allowed_group_ids' => $item->allowed_group_ids,
            'required_module' => $item->required_module,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        FaqManager::flushCache();
        AuditLog::record('admin', 'faq.duplicate', 'FAQ-Frage „'.$item->question.'“ dupliziert.', $copy);

        return redirect()->route('acp.faq.edit', $copy)
            ->with('status', 'FAQ-Frage wurde als Entwurf dupliziert.');
    }

    public function destroy(FaqItem $item): RedirectResponse
    {
        $question = $item->question;
        $item->delete();
        FaqManager::flushCache();

        AuditLog::record('admin', 'faq.delete', 'FAQ-Frage „'.$question.'“ gelöscht.');

        return redirect()->route('acp.faq.index')
            ->with('status', 'FAQ-Frage „'.$question.'“ wurde gelöscht.');
    }

    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*.id' => ['required', 'integer', 'exists:faq_items,id'],
            'order.*.faq_category_id' => ['nullable', 'integer', 'exists:faq_categories,id'],
            'order.*.sort_order' => ['required', 'integer'],
        ]);

        foreach ($validated['order'] as $entry) {
            $update = ['sort_order' => (int) $entry['sort_order']];
            if (! empty($entry['faq_category_id'])) {
                $update['faq_category_id'] = (int) $entry['faq_category_id'];
            }
            FaqItem::where('id', (int) $entry['id'])->update($update);
        }

        FaqManager::flushCache();

        return response()->json(['ok' => true]);
    }

    public function bulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:faq_items,id'],
            'bulk_action' => ['required', Rule::in(['publish', 'unpublish', 'move', 'delete'])],
            'target_category_id' => ['nullable', 'integer', 'exists:faq_categories,id'],
        ]);

        $ids = array_map('intval', $validated['ids']);
        $action = $validated['bulk_action'];

        if (in_array($action, ['publish', 'unpublish'], true)) {
            if (! Auth::user()?->canPermission('admin.faq.publish')) {
                abort(403);
            }
            FaqItem::whereIn('id', $ids)->update(['is_published' => $action === 'publish', 'updated_by' => Auth::id()]);
            $msg = count($ids).' Frage(n) '.($action === 'publish' ? 'veröffentlicht' : 'deaktiviert').'.';
        } elseif ($action === 'move') {
            if (! Auth::user()?->canPermission('admin.faq.edit')) {
                abort(403);
            }
            $targetCatId = (int) ($validated['target_category_id'] ?? 0);
            if ($targetCatId <= 0) {
                return back()->withErrors(['target_category_id' => 'Bitte wähle eine Zielkategorie aus.']);
            }
            FaqItem::whereIn('id', $ids)->update(['faq_category_id' => $targetCatId, 'updated_by' => Auth::id()]);
            $msg = count($ids).' Frage(n) in die ausgewählte Kategorie verschoben.';
        } else {
            if (! Auth::user()?->canPermission('admin.faq.delete')) {
                abort(403);
            }
            FaqItem::whereIn('id', $ids)->delete();
            $msg = count($ids).' Frage(n) gelöscht.';
        }

        FaqManager::flushCache();
        AuditLog::record('admin', 'faq.bulk', 'FAQ-Sammelaktion ('.$action.'): '.$msg);

        return back()->with('status', $msg);
    }

    public function importLegacy(): RedirectResponse
    {
        $res = FaqManager::importLegacyCmsFaq(Auth::user());
        AuditLog::record('admin', 'faq.import_legacy', 'Bestehende CMS-FAQ importiert ('.$res['imported'].' Entwürfe).');

        return redirect()->route('acp.faq.index', ['status' => 'draft'])
            ->with('status', $res['imported'].' Entwurf/Entwürfe aus der bisherigen FAQ-Seite übernommen. Bitte prüfen und veröffentlichen.');
    }

    public function dismissLegacyImport(): RedirectResponse
    {
        $legacyPage = CustomPage::withTrashed()->where('slug', 'faq')->first();
        Setting::setValue('faq_legacy_pending_import', '0', 'internal', 'Legacy-FAQ-Import ausstehend', 'boolean');
        FaqManager::migrateNavigationItemsToFaqModule($legacyPage);
        FaqManager::flushCache();

        AuditLog::record('admin', 'faq.switch_module', 'Auf das neue FAQ-Modul umgeschaltet (bisherige CMS-FAQ bleibt im CMS erhalten).');

        return redirect()->route('acp.faq.index')
            ->with('status', 'Das neue FAQ-Modul ist jetzt unter /faq aktiv.');
    }

    public function seedDefaults(): RedirectResponse
    {
        $res = FaqManager::importDefaultCatalogIdempotent(Auth::user());
        AuditLog::record(
            'admin',
            'faq.seed_defaults',
            'Standard-FAQs importiert ('.$res['categories_created'].' Kategorien, '.$res['items_created'].' Fragen neu, '.$res['items_skipped'].' bereits vorhanden).'
        );

        if ($res['items_created'] === 0 && $res['categories_created'] === 0) {
            return redirect()->route('acp.faq.index')
                ->with('status', 'Alle Standard-FAQs sind bereits vorhanden (keine Duplikate angelegt).');
        }

        return redirect()->route('acp.faq.index')
            ->with('status', $res['items_created'].' Standard-Fragen in '.$res['categories_created'].' neuen Kategorien importiert ('.$res['items_skipped'].' bestehende unverändert erhalten).');
    }

    // =========================================================================
    // CATEGORIES MANAGEMENT
    // =========================================================================

    public function categories(): View
    {
        FaqManager::ensureInitialized();

        $categories = FaqCategory::query()
            ->withCount('items')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $totalItemsCount = FaqItem::query()->count();
        $totalCategoriesCount = $categories->count();

        return view('acp.faq.categories', compact(
            'categories',
            'totalItemsCount',
            'totalCategoriesCount'
        ));
    }

    public function createCategory(): View
    {
        FaqManager::ensureInitialized();

        $category = new FaqCategory([
            'is_active' => true,
            'visibility' => FaqCategory::VISIBILITY_PUBLIC,
            'icon' => '',
        ]);

        return view('acp.faq.category-form', [
            'category' => $category,
            'isNew' => true,
            'groups' => UserGroup::query()->orderBy('sort_order')->get(['id', 'title']),
            'totalItemsCount' => FaqItem::query()->count(),
            'totalCategoriesCount' => FaqCategory::query()->count(),
        ]);
    }

    public function editCategory(FaqCategory $category): View
    {
        return view('acp.faq.category-form', [
            'category' => $category,
            'isNew' => false,
            'groups' => UserGroup::query()->orderBy('sort_order')->get(['id', 'title']),
            'totalItemsCount' => FaqItem::query()->count(),
            'totalCategoriesCount' => FaqCategory::query()->count(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:160'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9\-]+$/i'],
            'description' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', 'max:64', Rule::in(array_merge([''], BoardIcons::keys()))],
            'visibility' => ['required', Rule::in(['public', 'guests', 'members', 'team', 'groups'])],
            'allowed_group_ids' => ['nullable', 'array'],
            'allowed_group_ids.*' => ['integer', 'exists:user_groups,id'],
        ]);

        $maxSort = (int) FaqCategory::query()->max('sort_order');
        $slugSeed = trim((string) ($validated['slug'] ?? '')) !== '' ? $validated['slug'] : $validated['title'];
        $cat = FaqCategory::create([
            'slug' => FaqManager::uniqueCategorySlug($slugSeed),
            'title' => trim($validated['title']),
            'description' => ($validated['description'] ?? '') !== '' ? trim((string) $validated['description']) : null,
            'icon' => ($validated['icon'] ?? '') !== '' ? $validated['icon'] : null,
            'sort_order' => $maxSort + 10,
            'is_active' => $request->boolean('is_active', true),
            'visibility' => $validated['visibility'],
            'allowed_group_ids' => $validated['visibility'] === 'groups'
                ? array_values(array_map('intval', (array) ($validated['allowed_group_ids'] ?? [])))
                : null,
        ]);

        FaqManager::flushCache();
        AuditLog::record('admin', 'faq.category.create', 'FAQ-Kategorie „'.$cat->title.'“ erstellt.', $cat);

        return redirect()->route('acp.faq.categories')->with('status', 'Kategorie „'.$cat->title.'“ wurde erstellt.');
    }

    public function updateCategory(Request $request, FaqCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:160'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9\-]+$/i'],
            'description' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', 'max:64', Rule::in(array_merge([''], BoardIcons::keys()))],
            'visibility' => ['required', Rule::in(['public', 'guests', 'members', 'team', 'groups'])],
            'allowed_group_ids' => ['nullable', 'array'],
            'allowed_group_ids.*' => ['integer', 'exists:user_groups,id'],
        ]);

        $update = [
            'title' => trim($validated['title']),
            'description' => ($validated['description'] ?? '') !== '' ? trim((string) $validated['description']) : null,
            'icon' => ($validated['icon'] ?? '') !== '' ? $validated['icon'] : null,
            'is_active' => $request->boolean('is_active'),
            'visibility' => $validated['visibility'],
            'allowed_group_ids' => $validated['visibility'] === 'groups'
                ? array_values(array_map('intval', (array) ($validated['allowed_group_ids'] ?? [])))
                : null,
        ];

        // Preserve existing slug unless explicitly changed and valid
        $explicitSlug = trim((string) ($validated['slug'] ?? ''));
        if ($explicitSlug !== '' && $explicitSlug !== $category->slug) {
            $update['slug'] = FaqManager::uniqueCategorySlug($explicitSlug, $category->id);
        }

        $category->update($update);

        FaqManager::flushCache();
        AuditLog::record('admin', 'faq.category.update', 'FAQ-Kategorie „'.$category->title.'“ aktualisiert.', $category);

        return redirect()->route('acp.faq.categories')->with('status', 'Kategorie „'.$category->title.'“ wurde gespeichert.');
    }

    public function toggleCategory(FaqCategory $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);
        FaqManager::flushCache();
        AuditLog::record(
            'admin',
            'faq.category.toggle',
            'FAQ-Kategorie „'.$category->title.'“ '.($category->is_active ? 'aktiviert' : 'deaktiviert').'.',
            $category
        );

        return redirect()->route('acp.faq.categories')
            ->with('status', 'Kategorie „'.$category->title.'“ wurde '.($category->is_active ? 'aktiviert' : 'deaktiviert').'.');
    }

    public function reorderCategories(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*.id' => ['required', 'integer', 'exists:faq_categories,id'],
            'order.*.sort_order' => ['required', 'integer'],
        ]);

        foreach ($validated['order'] as $entry) {
            FaqCategory::where('id', (int) $entry['id'])->update(['sort_order' => (int) $entry['sort_order']]);
        }

        FaqManager::flushCache();

        return response()->json(['ok' => true]);
    }

    public function destroyCategory(Request $request, FaqCategory $category): RedirectResponse
    {
        $itemCount = $category->items()->count();

        if ($itemCount > 0) {
            $mode = (string) $request->input('delete_mode', '');
            if ($mode === 'move') {
                $targetId = (int) $request->input('move_to_category_id', 0);
                $target = FaqCategory::where('id', $targetId)->where('id', '!=', $category->id)->first();
                if ($target === null) {
                    return back()->withErrors(['category' => 'Bitte wähle eine gültige Zielkategorie zum Verschieben der Fragen aus.']);
                }
                DB::transaction(function () use ($category, $target): void {
                    FaqItem::where('faq_category_id', $category->id)->update(['faq_category_id' => $target->id]);
                    $category->delete();
                });
            } elseif ($mode === 'delete_with_items') {
                DB::transaction(function () use ($category): void {
                    $category->delete();
                });
            } else {
                return back()->withErrors([
                    'category' => 'Diese Kategorie enthält noch '.$itemCount.' Frage(n). Bitte verschiebe sie zuerst in eine andere Kategorie oder bestätige das gemeinsame Löschen.',
                ]);
            }
        } else {
            $category->delete();
        }

        $title = $category->title;
        FaqManager::flushCache();

        AuditLog::record('admin', 'faq.category.delete', 'FAQ-Kategorie „'.$title.'“ gelöscht.');

        return redirect()->route('acp.faq.categories')->with('status', 'Kategorie „'.$title.'“ wurde gelöscht.');
    }

    // =========================================================================
    // FAQ SETTINGS
    // =========================================================================

    public function settings(): View
    {
        FaqManager::ensureInitialized();

        $settings = [
            'faq_title' => Setting::getValue('faq_title', 'Häufig gestellte Fragen'),
            'faq_intro' => Setting::getValue('faq_intro', 'Hier findest du Antworten auf häufig gestellte Fragen zur Nutzung unserer Community.'),
            'faq_show_search' => Setting::getValue('faq_show_search', '1') === '1',
            'faq_show_categories' => Setting::getValue('faq_show_categories', '1') === '1',
            'faq_single_open' => Setting::getValue('faq_single_open', '0') === '1',
            'faq_hide_nav_when_empty' => Setting::getValue('faq_hide_nav_when_empty', '0') === '1',
            'faq_support_type' => Setting::getValue('faq_support_type', 'none'),
            'faq_support_target_id' => (int) Setting::getValue('faq_support_target_id', '0'),
            'faq_support_url' => Setting::getValue('faq_support_url', ''),
            'faq_support_label' => Setting::getValue('faq_support_label', 'Zum Support'),
        ];

        $boards = Board::query()->where('is_hidden', false)->orderBy('sort_order')->get(['id', 'title', 'is_category']);
        $pages = CustomPage::query()->where('status', CustomPage::STATUS_PUBLISHED)->orderBy('title')->get(['id', 'title', 'slug']);
        $totalItemsCount = FaqItem::query()->count();
        $totalCategoriesCount = FaqCategory::query()->count();

        return view('acp.faq.settings', compact('settings', 'boards', 'pages', 'totalItemsCount', 'totalCategoriesCount'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'faq_title' => ['required', 'string', 'min:2', 'max:160'],
            'faq_intro' => ['nullable', 'string', 'max:500'],
            'faq_support_type' => ['required', Rule::in(['none', 'board', 'page', 'url'])],
            'faq_support_target_id' => ['nullable', 'integer'],
            'faq_support_url' => ['nullable', 'string', 'max:500'],
            'faq_support_label' => ['nullable', 'string', 'max:80'],
        ]);

        if ($validated['faq_support_type'] === 'url') {
            $url = trim((string) ($validated['faq_support_url'] ?? ''));
            if ($url === '' || ! CmsHtmlSanitizer::isSafeUrl($url, allowRelative: true, allowHash: false, allowMailto: true)) {
                return back()->withErrors(['faq_support_url' => 'Bitte gib eine gültige, sichere Support-URL an.'])->withInput();
            }
        }

        Setting::setValue('faq_title', trim($validated['faq_title']), 'internal', 'FAQ-Seitentitel', 'string');
        Setting::setValue('faq_intro', trim((string) ($validated['faq_intro'] ?? '')), 'internal', 'FAQ-Einleitungstext', 'text');
        Setting::setValue('faq_show_search', $request->boolean('faq_show_search') ? '1' : '0', 'internal', 'FAQ-Suchfeld anzeigen', 'boolean');
        Setting::setValue('faq_show_categories', $request->boolean('faq_show_categories') ? '1' : '0', 'internal', 'FAQ-Kategorienavigation anzeigen', 'boolean');
        Setting::setValue('faq_single_open', $request->boolean('faq_single_open') ? '1' : '0', 'internal', 'Nur eine FAQ-Antwort gleichzeitig öffnen', 'boolean');
        Setting::setValue('faq_hide_nav_when_empty', $request->boolean('faq_hide_nav_when_empty') ? '1' : '0', 'internal', 'FAQ-Navigationslink ausblenden wenn leer', 'boolean');
        Setting::setValue('faq_support_type', $validated['faq_support_type'], 'internal', 'FAQ-Supportlink-Typ', 'string');
        Setting::setValue('faq_support_target_id', (string) ($validated['faq_support_target_id'] ?? ''), 'internal', 'FAQ-Supportlink-Ziel-ID', 'string');
        Setting::setValue('faq_support_url', trim((string) ($validated['faq_support_url'] ?? '')), 'internal', 'FAQ-Supportlink-URL', 'string');
        Setting::setValue('faq_support_label', trim((string) ($validated['faq_support_label'] ?? '')) ?: 'Zum Support', 'internal', 'FAQ-Supportlink-Beschriftung', 'string');

        FaqManager::flushCache();
        AuditLog::record('admin', 'faq.settings', 'FAQ-Einstellungen aktualisiert.');

        return back()->with('status', 'FAQ-Einstellungen wurden gespeichert.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formContext(): array
    {
        return [
            'categories' => FaqCategory::query()->orderBy('sort_order')->orderBy('id')->get(),
            'groups' => UserGroup::query()->orderBy('sort_order')->get(['id', 'title']),
            'linkableModules' => FaqManager::linkableModules(),
            'allPages' => CustomPage::query()->where('status', CustomPage::STATUS_PUBLISHED)->orderBy('title')->get(['id', 'slug', 'title']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateItem(Request $request): array
    {
        return $request->validate([
            'faq_category_id' => ['required', 'integer', 'exists:faq_categories,id'],
            'question' => ['required', 'string', 'min:3', 'max:255'],
            'slug' => ['nullable', 'string', 'max:140', 'regex:/^[a-z0-9\-]+$/i'],
            'answer_html' => ['required', 'string', 'min:1'],
            'visibility' => ['required', Rule::in(['public', 'guests', 'members', 'team', 'groups'])],
            'allowed_group_ids' => ['nullable', 'array'],
            'allowed_group_ids.*' => ['integer', 'exists:user_groups,id'],
            'required_module' => ['nullable', 'string', Rule::in(array_merge([''], array_keys(FaqManager::linkableModules())))],
        ]);
    }
}
