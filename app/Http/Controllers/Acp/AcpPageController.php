<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CmsMedia;
use App\Models\CmsPageRedirect;
use App\Models\CmsPageRevision;
use App\Models\CustomPage;
use App\Models\NavigationItem;
use App\Models\Style;
use App\Models\UserGroup;
use App\Support\BoardIcons;
use App\Support\CmsContentConverter;
use App\Support\CmsHtmlSanitizer;
use App\Support\NavigationManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcpPageController extends Controller
{
    public function index(Request $request): View
    {
        CustomPage::ensureDefaultPages();

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $sort = (string) $request->query('sort', 'updated_desc');

        $query = $status === 'trash'
            ? CustomPage::onlyTrashed()
            : CustomPage::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', '%'.$search.'%')
                    ->orWhere('slug', 'like', '%'.$search.'%')
                    ->orWhere('subtitle', 'like', '%'.$search.'%');
            });
        }

        if (in_array($status, [CustomPage::STATUS_PUBLISHED, CustomPage::STATUS_DRAFT, CustomPage::STATUS_UNPUBLISHED], true)) {
            $query->where('status', $status);
        }

        match ($sort) {
            'title_asc' => $query->orderBy('title'),
            'title_desc' => $query->orderByDesc('title'),
            'updated_asc' => $query->orderBy('updated_at'),
            default => $query->orderByDesc('updated_at'),
        };

        $pages = $query->with('editor:id,name')->paginate(20)->withQueryString();

        // Preload navigation placements for all listed pages (avoid N+1)
        $pageIds = $pages->getCollection()->pluck('id')->all();
        $navByPage = NavigationItem::query()
            ->where('type', NavigationItem::TYPE_PAGE)
            ->whereIn('target_id', $pageIds)
            ->get()
            ->groupBy('target_id');

        $counts = [
            'all' => CustomPage::query()->count(),
            'published' => CustomPage::query()->where('status', CustomPage::STATUS_PUBLISHED)->count(),
            'draft' => CustomPage::query()->where('status', CustomPage::STATUS_DRAFT)->count(),
            'unpublished' => CustomPage::query()->where('status', CustomPage::STATUS_UNPUBLISHED)->count(),
            'trash' => CustomPage::onlyTrashed()->count(),
        ];

        return view('acp.pages.index', compact('pages', 'navByPage', 'search', 'status', 'sort', 'counts'));
    }

    public function create(Request $request): View
    {
        $templates = CustomPage::starterTemplates();
        $selectedTemplateKey = (string) $request->query('template', 'blank');
        $selectedTemplate = $templates[$selectedTemplateKey] ?? $templates['blank'];

        $page = new CustomPage([
            'title' => $selectedTemplate['title'],
            'subtitle' => $selectedTemplate['subtitle'],
            'content' => $selectedTemplate['html'],
            'content_format' => CustomPage::FORMAT_HTML,
            'status' => CustomPage::STATUS_DRAFT,
            'layout' => $selectedTemplate['layout'],
            'show_title' => true,
            'show_subtitle' => true,
            'show_breadcrumbs' => true,
            'show_cover_image' => true,
            'show_toc' => $selectedTemplate['show_toc'],
            'show_updated_at' => true,
            'visibility' => CustomPage::VISIBILITY_PUBLIC,
            'is_indexable' => true,
            'show_in_nav' => false,
            'show_in_footer' => false,
        ]);

        return view('acp.pages.edit', array_merge($this->editorFormContext($page), [
            'isNew' => true,
            'templates' => $templates,
            'selectedTemplateKey' => $selectedTemplateKey,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePageRequest($request);
        $slug = $this->resolveUniqueSlug($validated['slug'] ?? '', $validated['title']);
        if ($slug === null) {
            return back()
                ->withErrors(['slug' => 'Dieser URL-Slug ist ungültig, reserviert oder bereits vergeben.'])
                ->withInput();
        }

        $action = (string) $request->input('submit_action', 'draft');
        $canPublish = (bool) Auth::user()?->canPermission('admin.pages.publish');
        $status = ($action === 'publish' && $canPublish)
            ? CustomPage::STATUS_PUBLISHED
            : CustomPage::STATUS_DRAFT;

        $format = $validated['content_format'];
        $cleanContent = $format === CustomPage::FORMAT_HTML
            ? CmsHtmlSanitizer::sanitize($validated['content'])
            : $validated['content'];

        $page = CustomPage::create([
            'slug' => $slug,
            'title' => trim($validated['title']),
            'subtitle' => ($validated['subtitle'] ?? '') !== '' ? trim((string) $validated['subtitle']) : null,
            'nav_title' => ($validated['nav_title'] ?? '') !== '' ? trim((string) $validated['nav_title']) : null,
            'icon' => ($validated['icon'] ?? '') !== '' ? $validated['icon'] : null,
            'cover_image_id' => $validated['cover_image_id'] ?? null,
            'content' => $cleanContent,
            'content_format' => $format,
            'status' => $status,
            'is_published' => $status === CustomPage::STATUS_PUBLISHED,
            'published_at' => $status === CustomPage::STATUS_PUBLISHED ? now() : null,
            'layout' => $validated['layout'],
            'show_title' => $request->boolean('show_title', true),
            'show_subtitle' => $request->boolean('show_subtitle', true),
            'show_breadcrumbs' => $request->boolean('show_breadcrumbs', true),
            'show_cover_image' => $request->boolean('show_cover_image', true),
            'show_toc' => $request->boolean('show_toc'),
            'show_updated_at' => $request->boolean('show_updated_at', true),
            'visibility' => $validated['visibility'],
            'allowed_group_ids' => $validated['visibility'] === CustomPage::VISIBILITY_GROUPS
                ? array_values(array_map('intval', (array) ($validated['allowed_group_ids'] ?? [])))
                : null,
            'seo_title' => ($validated['seo_title'] ?? '') !== '' ? trim((string) $validated['seo_title']) : null,
            'meta_description' => ($validated['meta_description'] ?? '') !== '' ? trim((string) $validated['meta_description']) : null,
            'og_image_id' => $validated['og_image_id'] ?? null,
            'canonical_url' => ($validated['canonical_url'] ?? '') !== '' ? trim((string) $validated['canonical_url']) : null,
            'is_indexable' => $request->boolean('is_indexable', true),
            'show_in_nav' => $request->boolean('show_in_nav'),
            'show_in_footer' => $request->boolean('show_in_footer'),
            'is_system' => false,
            'sort_order' => (int) ($validated['sort_order'] ?? 50),
            'content_version' => 1,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        $page->recordRevision(Auth::user(), 'Seite erstellt');

        NavigationManager::syncPagePlacement(
            $page,
            $request->boolean('show_in_nav'),
            $request->boolean('show_in_footer'),
            $request->filled('nav_parent_id') ? (int) $request->input('nav_parent_id') : null
        );

        CustomPage::flushCache();
        AuditLog::record('admin', 'page.create', 'Seite „'.$page->title.'“ (/page/'.$page->slug.') erstellt.', $page);

        return redirect()->route('acp.pages.edit', $page)
            ->with('status', $status === CustomPage::STATUS_PUBLISHED
                ? 'Seite „'.$page->title.'“ wurde erstellt und veröffentlicht.'
                : 'Seite „'.$page->title.'“ wurde als Entwurf gespeichert.');
    }

    public function edit(CustomPage $page): View
    {
        return view('acp.pages.edit', array_merge($this->editorFormContext($page), [
            'isNew' => false,
            'templates' => [],
            'selectedTemplateKey' => 'blank',
        ]));
    }

    public function update(Request $request, CustomPage $page): RedirectResponse
    {
        $validated = $this->validatePageRequest($request, $page);

        // Optimistic concurrency guard against parallel edits (Section 11)
        $submittedVersion = (int) $request->input('content_version', 0);
        if ($submittedVersion > 0 && $submittedVersion !== (int) $page->content_version && ! $request->boolean('force_overwrite')) {
            return back()
                ->withErrors(['conflict' => 'Diese Seite wurde zwischenzeitlich von einem anderen Administrator geändert (Version #'.$page->content_version.'). Bitte prüfe die Änderungen oder bestätige das Überschreiben.'])
                ->withInput();
        }

        $oldSlug = $page->slug;
        $newSlug = $this->resolveUniqueSlug($validated['slug'] ?? '', $validated['title'], $page->id);
        if ($newSlug === null) {
            return back()
                ->withErrors(['slug' => 'Dieser URL-Slug ist ungültig, reserviert oder bereits vergeben.'])
                ->withInput();
        }

        $action = (string) $request->input('submit_action', 'save');
        $canPublish = (bool) Auth::user()?->canPermission('admin.pages.publish');
        $format = $validated['content_format'];
        $cleanContent = $format === CustomPage::FORMAT_HTML
            ? CmsHtmlSanitizer::sanitize($validated['content'])
            : $validated['content'];

        $commonMeta = [
            'nav_title' => ($validated['nav_title'] ?? '') !== '' ? trim((string) $validated['nav_title']) : null,
            'icon' => ($validated['icon'] ?? '') !== '' ? $validated['icon'] : null,
            'cover_image_id' => $validated['cover_image_id'] ?? null,
            'layout' => $validated['layout'],
            'show_title' => $request->boolean('show_title', true),
            'show_subtitle' => $request->boolean('show_subtitle', true),
            'show_breadcrumbs' => $request->boolean('show_breadcrumbs', true),
            'show_cover_image' => $request->boolean('show_cover_image', true),
            'show_toc' => $request->boolean('show_toc'),
            'show_updated_at' => $request->boolean('show_updated_at', true),
            'visibility' => $validated['visibility'],
            'allowed_group_ids' => $validated['visibility'] === CustomPage::VISIBILITY_GROUPS
                ? array_values(array_map('intval', (array) ($validated['allowed_group_ids'] ?? [])))
                : null,
            'seo_title' => ($validated['seo_title'] ?? '') !== '' ? trim((string) $validated['seo_title']) : null,
            'meta_description' => ($validated['meta_description'] ?? '') !== '' ? trim((string) $validated['meta_description']) : null,
            'og_image_id' => $validated['og_image_id'] ?? null,
            'canonical_url' => ($validated['canonical_url'] ?? '') !== '' ? trim((string) $validated['canonical_url']) : null,
            'is_indexable' => $request->boolean('is_indexable', true),
            'show_in_nav' => $request->boolean('show_in_nav'),
            'show_in_footer' => $request->boolean('show_in_footer'),
            'sort_order' => (int) ($validated['sort_order'] ?? $page->sort_order),
            'updated_by' => Auth::id(),
            'content_version' => ((int) $page->content_version) + 1,
        ];

        // If page is already published and user explicitly saves a draft -> keep live content untouched! (Section 8)
        if ($page->isPublishedStatus() && $action === 'save_draft') {
            $page->update(array_merge($commonMeta, [
                'draft_title' => trim($validated['title']),
                'draft_subtitle' => ($validated['subtitle'] ?? '') !== '' ? trim((string) $validated['subtitle']) : null,
                'draft_content' => $cleanContent,
                'draft_content_format' => $format,
                'draft_updated_at' => now(),
                'draft_updated_by' => Auth::id(),
            ]));

            AuditLog::record('admin', 'page.draft', 'Änderungsentwurf für veröffentlichte Seite „'.$page->title.'“ gespeichert.', $page);

            return redirect()->route('acp.pages.edit', $page)
                ->with('status', 'Änderungen wurden als Entwurf gespeichert. Die veröffentlichte Seite bleibt unverändert.');
        }

        // Determine target publication status
        $newStatus = $page->status ?: ($page->is_published ? CustomPage::STATUS_PUBLISHED : CustomPage::STATUS_DRAFT);
        if ($action === 'publish') {
            if (! $canPublish) {
                abort(403, 'Fehlende Berechtigung zum Veröffentlichen von Seiten (admin.pages.publish).');
            }
            $newStatus = CustomPage::STATUS_PUBLISHED;
        } elseif ($action === 'unpublish') {
            if (! $canPublish) {
                abort(403, 'Fehlende Berechtigung zum Zurücknehmen von Veröffentlichungen (admin.pages.publish).');
            }
            $newStatus = CustomPage::STATUS_UNPUBLISHED;
        } elseif ($request->filled('status') && in_array($request->input('status'), [CustomPage::STATUS_DRAFT, CustomPage::STATUS_PUBLISHED, CustomPage::STATUS_UNPUBLISHED], true)) {
            $reqStatus = (string) $request->input('status');
            if ($reqStatus === CustomPage::STATUS_PUBLISHED && ! $canPublish) {
                $reqStatus = CustomPage::STATUS_DRAFT;
            }
            $newStatus = $reqStatus;
        }

        // Optional permanent 301 redirect when slug changed (Section 7)
        if ($oldSlug !== $newSlug && $request->boolean('create_slug_redirect', true)) {
            CmsPageRedirect::query()->updateOrCreate(
                ['old_slug' => $oldSlug],
                ['custom_page_id' => $page->id, 'created_at' => now()]
            );
            CmsPageRedirect::query()->where('old_slug', $newSlug)->delete();
        }

        $page->update(array_merge($commonMeta, [
            'slug' => $newSlug,
            'title' => trim($validated['title']),
            'subtitle' => ($validated['subtitle'] ?? '') !== '' ? trim((string) $validated['subtitle']) : null,
            'content' => $cleanContent,
            'content_format' => $format,
            'status' => $newStatus,
            'is_published' => $newStatus === CustomPage::STATUS_PUBLISHED,
            'published_at' => $newStatus === CustomPage::STATUS_PUBLISHED ? ($page->published_at ?? now()) : $page->published_at,
            // Clear pending draft when publishing or overwriting live version
            'draft_title' => null,
            'draft_subtitle' => null,
            'draft_content' => null,
            'draft_content_format' => null,
            'draft_updated_at' => null,
            'draft_updated_by' => null,
        ]));

        $page->recordRevision(Auth::user(), $action === 'publish' ? 'Veröffentlicht' : 'Gespeichert');

        NavigationManager::syncPagePlacement(
            $page,
            $request->boolean('show_in_nav'),
            $request->boolean('show_in_footer'),
            $request->filled('nav_parent_id') ? (int) $request->input('nav_parent_id') : null
        );

        CustomPage::flushCache();
        AuditLog::record('admin', $action === 'publish' ? 'page.publish' : 'page.update', 'Seite „'.$page->title.'“ '.($action === 'publish' ? 'veröffentlicht' : 'aktualisiert').'.', $page);

        return redirect()->route('acp.pages.edit', $page)
            ->with('status', $action === 'publish'
                ? 'Seite „'.$page->title.'“ wurde veröffentlicht.'
                : 'Seite „'.$page->title.'“ wurde gespeichert.');
    }

    /**
     * Debounced server-side autosave endpoint (never publishes, never spams revisions, detects conflicts).
     */
    public function autosave(Request $request, CustomPage $page): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:1', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'content_format' => ['required', Rule::in([CustomPage::FORMAT_HTML, CustomPage::FORMAT_BBCODE])],
            'content_version' => ['nullable', 'integer'],
        ]);

        $clientVersion = (int) ($validated['content_version'] ?? 0);
        if ($clientVersion > 0 && $clientVersion !== (int) $page->content_version) {
            return response()->json([
                'ok' => false,
                'conflict' => true,
                'server_version' => $page->content_version,
                'message' => 'Parallele Bearbeitung erkannt: Ein anderer Administrator hat diese Seite zwischenzeitlich gespeichert.',
            ], 409);
        }

        $cleanContent = $validated['content_format'] === CustomPage::FORMAT_HTML
            ? CmsHtmlSanitizer::sanitize($validated['content'])
            : $validated['content'];

        $page->update([
            'draft_title' => trim($validated['title']),
            'draft_subtitle' => ($validated['subtitle'] ?? '') !== '' ? trim((string) $validated['subtitle']) : null,
            'draft_content' => $cleanContent,
            'draft_content_format' => $validated['content_format'],
            'draft_updated_at' => now(),
            'draft_updated_by' => Auth::id(),
        ]);

        return response()->json([
            'ok' => true,
            'saved_at' => now()->format('H:i:s'),
            'content_version' => $page->content_version,
        ]);
    }

    /**
     * Real authenticated frontend preview (supports pending draft, unpublished pages, and style selection).
     */
    public function preview(Request $request, CustomPage $page): View
    {
        $useDraft = $request->boolean('draft', true) && $page->draft_content !== null;
        $title = $useDraft && $page->draft_title ? $page->draft_title : $page->title;
        $subtitle = $useDraft && $page->draft_subtitle !== null ? $page->draft_subtitle : $page->subtitle;
        $rawContent = $useDraft && $page->draft_content !== null ? $page->draft_content : $page->content;
        $format = $useDraft && $page->draft_content_format ? $page->draft_content_format : ($page->content_format ?: CustomPage::FORMAT_BBCODE);

        $rendered = CmsContentConverter::renderPageContent($rawContent, $format);

        // Optional temporary style preview without changing user's persistent style
        $previewStyle = null;
        if ($request->filled('style_id')) {
            $previewStyle = Style::query()->where('is_active', true)->find((int) $request->query('style_id'));
        }

        return view('forum.page', [
            'page' => $page,
            'pageTitle' => $title,
            'pageSubtitle' => $subtitle,
            'content' => $rawContent,
            'renderedHtml' => $rendered['html'],
            'tocItems' => $rendered['toc'],
            'isPreview' => true,
            'isDraftPreview' => $useDraft,
            'previewStyle' => $previewStyle,
            'availablePreviewStyles' => Style::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function publish(CustomPage $page): RedirectResponse
    {
        $updates = [
            'status' => CustomPage::STATUS_PUBLISHED,
            'is_published' => true,
            'published_at' => $page->published_at ?? now(),
            'updated_by' => Auth::id(),
            'content_version' => ((int) $page->content_version) + 1,
        ];

        if ($page->draft_content !== null) {
            $updates['title'] = $page->draft_title ?: $page->title;
            $updates['subtitle'] = $page->draft_subtitle;
            $updates['content'] = $page->draft_content;
            $updates['content_format'] = $page->draft_content_format ?: $page->content_format;
            $updates['draft_title'] = null;
            $updates['draft_subtitle'] = null;
            $updates['draft_content'] = null;
            $updates['draft_content_format'] = null;
            $updates['draft_updated_at'] = null;
            $updates['draft_updated_by'] = null;
        }

        $page->update($updates);
        $page->recordRevision(Auth::user(), 'Veröffentlicht');
        CustomPage::flushCache();
        AuditLog::record('admin', 'page.publish', 'Seite „'.$page->title.'“ veröffentlicht.', $page);

        return back()->with('status', 'Seite „'.$page->title.'“ ist jetzt öffentlich sichtbar.');
    }

    public function unpublish(CustomPage $page): RedirectResponse
    {
        $page->update([
            'status' => CustomPage::STATUS_UNPUBLISHED,
            'is_published' => false,
            'updated_by' => Auth::id(),
        ]);
        CustomPage::flushCache();
        AuditLog::record('admin', 'page.unpublish', 'Veröffentlichung von Seite „'.$page->title.'“ zurückgenommen.', $page);

        return back()->with('status', 'Veröffentlichung von „'.$page->title.'“ wurde zurückgenommen.');
    }

    public function duplicate(CustomPage $page): RedirectResponse
    {
        $copyTitle = $page->title.' (Kopie)';
        $baseSlug = Str::slug($page->slug.'-kopie') ?: 'seite-kopie';
        $slug = $baseSlug;
        $n = 2;
        while (CustomPage::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$n;
            $n++;
        }

        $copy = $page->replicate([
            'published_at', 'draft_title', 'draft_subtitle', 'draft_content',
            'draft_content_format', 'draft_updated_at', 'draft_updated_by', 'deleted_at', 'deleted_by',
        ]);
        $copy->slug = $slug;
        $copy->title = $copyTitle;
        $copy->status = CustomPage::STATUS_DRAFT;
        $copy->is_published = false;
        $copy->show_in_nav = false;
        $copy->show_in_footer = false;
        $copy->content_version = 1;
        $copy->created_by = Auth::id();
        $copy->updated_by = Auth::id();
        $copy->save();

        $copy->recordRevision(Auth::user(), 'Dupliziert aus „'.$page->title.'“');
        AuditLog::record('admin', 'page.create', 'Seite „'.$copy->title.'“ als Duplikat erstellt.', $copy);

        return redirect()->route('acp.pages.edit', $copy)
            ->with('status', 'Seite wurde als Entwurf „'.$copy->title.'“ dupliziert.');
    }

    public function destroy(CustomPage $page): RedirectResponse
    {
        $title = $page->title;
        $page->update(['deleted_by' => Auth::id(), 'is_published' => false]);
        $page->delete();
        CustomPage::flushCache();

        AuditLog::record('admin', 'page.delete', 'Seite „'.$title.'“ in den Papierkorb verschoben.');

        return redirect()->route('acp.pages.index')->with('status', 'Seite „'.$title.'“ wurde in den Papierkorb verschoben.');
    }

    public function restore(int $pageId): RedirectResponse
    {
        $page = CustomPage::onlyTrashed()->findOrFail($pageId);
        $page->restore();
        $page->update([
            'deleted_by' => null,
            'status' => CustomPage::STATUS_DRAFT,
            'is_published' => false,
        ]);
        CustomPage::flushCache();

        AuditLog::record('admin', 'page.restore', 'Seite „'.$page->title.'“ aus dem Papierkorb wiederhergestellt.', $page);

        return redirect()->route('acp.pages.index')->with('status', 'Seite „'.$page->title.'“ wurde als Entwurf wiederhergestellt.');
    }

    public function forceDestroy(int $pageId): RedirectResponse
    {
        $page = CustomPage::onlyTrashed()->findOrFail($pageId);
        $title = $page->title;

        // Clean up navigation items pointing to this permanently deleted page
        NavigationItem::query()
            ->where('type', NavigationItem::TYPE_PAGE)
            ->where('target_id', $page->id)
            ->delete();

        $page->forceDelete();
        CustomPage::flushCache();

        AuditLog::record('admin', 'page.force_delete', 'Seite „'.$title.'“ endgültig gelöscht.');

        return redirect()->route('acp.pages.index', ['status' => 'trash'])
            ->with('status', 'Seite „'.$title.'“ wurde endgültig gelöscht.');
    }

    public function revisions(Request $request, CustomPage $page): View
    {
        $revisions = $page->revisions()->with('author:id,name')->get();
        $leftId = (int) $request->query('left', $revisions->get(1)?->id ?? 0);
        $rightId = (int) $request->query('right', $revisions->get(0)?->id ?? 0);

        $leftRev = $revisions->firstWhere('id', $leftId);
        $rightRev = $revisions->firstWhere('id', $rightId);

        return view('acp.pages.revisions', compact('page', 'revisions', 'leftRev', 'rightRev'));
    }

    public function restoreRevision(CustomPage $page, CmsPageRevision $revision): RedirectResponse
    {
        if ($revision->custom_page_id !== $page->id) {
            abort(404);
        }

        $page->update([
            'title' => $revision->title,
            'subtitle' => $revision->subtitle,
            'content' => $revision->content,
            'content_format' => $revision->content_format,
            'updated_by' => Auth::id(),
            'content_version' => ((int) $page->content_version) + 1,
        ]);

        // Restoring a revision always creates a new revision (Section 13)
        $page->recordRevision(Auth::user(), 'Wiederhergestellt aus Revision #'.$revision->revision_number);
        CustomPage::flushCache();

        AuditLog::record('admin', 'page.revision_restore', 'Revision #'.$revision->revision_number.' für Seite „'.$page->title.'“ wiederhergestellt.', $page);

        return redirect()->route('acp.pages.edit', $page)
            ->with('status', 'Revision #'.$revision->revision_number.' wurde als neue Revision wiederhergestellt.');
    }

    /**
     * AJAX helper for switching between visual HTML mode and BBCode mode with loss-warning check.
     */
    public function convertMode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'content' => ['nullable', 'string'],
            'from' => ['required', Rule::in([CustomPage::FORMAT_HTML, CustomPage::FORMAT_BBCODE])],
            'to' => ['required', Rule::in([CustomPage::FORMAT_HTML, CustomPage::FORMAT_BBCODE])],
            'confirm_lossy' => ['nullable', 'boolean'],
        ]);

        $content = (string) ($validated['content'] ?? '');

        if ($validated['from'] === $validated['to']) {
            return response()->json(['ok' => true, 'content' => $content, 'warnings' => []]);
        }

        if ($validated['from'] === CustomPage::FORMAT_BBCODE && $validated['to'] === CustomPage::FORMAT_HTML) {
            return response()->json([
                'ok' => true,
                'content' => $content !== '' ? CmsContentConverter::bbcodeToHtml($content) : '<p></p>',
                'warnings' => [],
            ]);
        }

        // HTML -> BBCode: check for incompatible structures first
        $warnings = CmsContentConverter::detectBbcodeIncompatibilities($content);
        if ($warnings !== [] && ! $request->boolean('confirm_lossy')) {
            return response()->json([
                'ok' => false,
                'requires_confirmation' => true,
                'warnings' => $warnings,
                'message' => 'Folgende Formatierungen gehen beim Wechsel zu BBCode verloren: '.implode(', ', $warnings).'.',
            ], 409);
        }

        return response()->json([
            'ok' => true,
            'content' => $content !== '' ? CmsContentConverter::htmlToBbcode($content) : '',
            'warnings' => $warnings,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function editorFormContext(CustomPage $page): array
    {
        $groups = UserGroup::query()->orderBy('sort_order')->get(['id', 'title']);
        $dropdowns = NavigationItem::query()
            ->where('location', NavigationItem::LOCATION_MAIN)
            ->where('type', NavigationItem::TYPE_DROPDOWN)
            ->orderBy('sort_order')
            ->get(['id', 'title']);
        $allPages = CustomPage::query()->orderBy('title')->get(['id', 'slug', 'title']);
        $iconList = array_keys(BoardIcons::catalog());

        $currentMainNav = $page->exists
            ? NavigationItem::query()->where('location', NavigationItem::LOCATION_MAIN)->where('type', NavigationItem::TYPE_PAGE)->where('target_id', $page->id)->first()
            : null;
        $currentFooterNav = $page->exists
            ? NavigationItem::query()->where('location', NavigationItem::LOCATION_FOOTER)->where('type', NavigationItem::TYPE_PAGE)->where('target_id', $page->id)->first()
            : null;

        $revisions = $page->exists
            ? $page->revisions()->with('author:id,name')->limit(10)->get()
            : collect();

        $coverMedia = $page->cover_image_id ? CmsMedia::find($page->cover_image_id) : null;
        $ogMedia = $page->og_image_id ? CmsMedia::find($page->og_image_id) : null;

        // Effective editor content (prefer pending draft if present)
        $editorFormat = $page->draft_content_format ?: ($page->content_format ?: CustomPage::FORMAT_HTML);
        $editorTitle = $page->draft_title ?: $page->title;
        $editorSubtitle = $page->draft_content !== null ? $page->draft_subtitle : $page->subtitle;
        $editorRaw = $page->draft_content !== null ? $page->draft_content : (string) $page->content;
        $editorHtml = $editorFormat === CustomPage::FORMAT_BBCODE
            ? CmsContentConverter::bbcodeToHtml($editorRaw)
            : $editorRaw;

        return compact(
            'page',
            'groups',
            'dropdowns',
            'allPages',
            'iconList',
            'currentMainNav',
            'currentFooterNav',
            'revisions',
            'coverMedia',
            'ogMedia',
            'editorFormat',
            'editorTitle',
            'editorSubtitle',
            'editorRaw',
            'editorHtml'
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatePageRequest(Request $request, ?CustomPage $page = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'nav_title' => ['nullable', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9\-]+$/i'],
            'icon' => ['nullable', 'string', 'max:64'],
            'cover_image_id' => ['nullable', 'integer', 'exists:cms_media,id'],
            'content' => ['required', 'string', 'min:1'],
            'content_format' => ['required', Rule::in([CustomPage::FORMAT_HTML, CustomPage::FORMAT_BBCODE])],
            'layout' => ['required', Rule::in([CustomPage::LAYOUT_STANDARD, CustomPage::LAYOUT_READING, CustomPage::LAYOUT_FULL])],
            'visibility' => ['required', Rule::in([
                CustomPage::VISIBILITY_PUBLIC,
                CustomPage::VISIBILITY_GUESTS,
                CustomPage::VISIBILITY_MEMBERS,
                CustomPage::VISIBILITY_TEAM,
                CustomPage::VISIBILITY_GROUPS,
            ])],
            'allowed_group_ids' => ['nullable', 'array'],
            'allowed_group_ids.*' => ['integer', 'exists:user_groups,id'],
            'seo_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'og_image_id' => ['nullable', 'integer', 'exists:cms_media,id'],
            'canonical_url' => ['nullable', 'url', 'max:255'],
            'sort_order' => ['nullable', 'integer'],
        ]);
    }

    protected function resolveUniqueSlug(string $rawSlug, string $title, ?int $ignoreId = null): ?string
    {
        $slug = Str::slug($rawSlug !== '' ? $rawSlug : $title);
        if ($slug === '' || in_array($slug, CustomPage::RESERVED_SLUGS, true)) {
            return null;
        }

        $exists = CustomPage::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        return $exists ? null : $slug;
    }
}
