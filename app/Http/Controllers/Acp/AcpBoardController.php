<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Board;
use App\Models\BoardGroupPermission;
use App\Models\Setting;
use App\Models\UserGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcpBoardController extends Controller
{
    public function index(): View
    {
        $boards = Board::query()
            ->with('parent')
            ->orderBy('parent_id')
            ->orderBy('sort_order')
            ->get();

        $categories = Board::query()->whereNull('parent_id')->orderBy('sort_order')->with([
            'children' => fn ($q) => $q->orderBy('sort_order')->with('children'),
        ])->get();

        $prefixesEnabled = Setting::featureEnabled('feature_thread_prefixes');

        return view('acp.boards.index', compact('boards', 'categories', 'prefixesEnabled'));
    }

    public function store(Request $request): RedirectResponse
    {
        $prefixesEnabled = Setting::featureEnabled('feature_thread_prefixes');

        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:boards,id'],
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:boards,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['nullable', 'string', 'max:48'],
            'icon_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'custom_icon_svg' => ['nullable', 'file', 'max:256', 'extensions:svg'],
            'thread_prefixes' => ['nullable', 'string', 'max:2000'],
            'prefix_colors' => ['nullable', 'array'],
            'is_category' => ['nullable', 'boolean'],
            'is_closed' => ['nullable', 'boolean'],
            'is_hidden' => ['nullable', 'boolean'],
            'show_active_threads' => ['nullable', 'boolean'],
            'count_user_posts' => ['nullable', 'boolean'],
            'allow_best_answer' => ['nullable', 'boolean'],
            'thread_template' => ['nullable', 'string', 'max:10000'],
            'allow_bbcode' => ['nullable', 'boolean'],
            'allow_smilies' => ['nullable', 'boolean'],
            'allow_attachments' => ['nullable', 'boolean'],
            'external_url' => ['nullable', 'url', 'max:255'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $isCategory = $request->boolean('is_category');
        $customIconPath = null;
        if (! $isCategory && $request->hasFile('custom_icon_svg')) {
            $customIconPath = $this->storeSanitizedSvg($request->file('custom_icon_svg'));
            if ($customIconPath === null) {
                return back()->withInput()->withErrors(['custom_icon_svg' => 'Die hochgeladene Datei ist kein gültiges SVG-Icon.']);
            }
        }

        $resolvedSlug = null;
        if ($isCategory) {
            $rawSlug = trim((string) ($validated['slug'] ?? ''));
            $resolvedSlug = $rawSlug !== '' ? $rawSlug : Board::generateUniqueSlug($validated['title']);
        }

        $created = Board::create([
            'parent_id' => ($validated['parent_id'] ?? null) ?: null,
            'title' => $validated['title'],
            'slug' => $resolvedSlug,
            'description' => ($validated['description'] ?? null) ?: null,
            'icon' => ($validated['icon'] ?? null) ?: null,
            'icon_color' => $isCategory ? null : (($validated['icon_color'] ?? null) ?: null),
            'custom_icon_path' => $customIconPath,
            'thread_prefixes' => ($prefixesEnabled && ! $isCategory)
                ? Board::normalizePrefixes($validated['thread_prefixes'] ?? null)
                : null,
            'is_category' => $isCategory,
            'is_closed' => $request->boolean('is_closed'),
            'is_hidden' => $request->boolean('is_hidden'),
            'show_active_threads' => $isCategory && $request->boolean('show_active_threads'),
            'count_user_posts' => $request->boolean('count_user_posts', true),
            'allow_bbcode' => $request->boolean('allow_bbcode', true),
            'allow_smilies' => $request->boolean('allow_smilies', true),
            'allow_attachments' => $request->boolean('allow_attachments', true),
            'external_url' => ($validated['external_url'] ?? null) ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        AuditLog::record('admin', 'board.create', ($isCategory ? 'Kategorie' : 'Forum').' „'.$created->title.'“ angelegt.', $created);

        return redirect()->route('acp.boards.index')->with('status', 'Forum / Kategorie wurde angelegt.');
    }

    public function edit(Board $board): View
    {
        $possibleParents = Board::query()->where('id', '!=', $board->id)->orderBy('title')->get();
        $groups = UserGroup::query()->orderBy('sort_order')->get();
        $permissions = $board->groupPermissions()->get()->keyBy('user_group_id');
        $prefixesEnabled = Setting::featureEnabled('feature_thread_prefixes');

        return view('acp.boards.edit', compact('board', 'possibleParents', 'groups', 'permissions', 'prefixesEnabled'));
    }

    public function update(Request $request, Board $board): RedirectResponse
    {
        $prefixesEnabled = Setting::featureEnabled('feature_thread_prefixes');

        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:boards,id'],
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', \Illuminate\Validation\Rule::unique('boards', 'slug')->ignore($board->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['nullable', 'string', 'max:48'],
            'icon_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'custom_icon_svg' => ['nullable', 'file', 'max:256', 'extensions:svg'],
            'remove_custom_icon' => ['nullable', 'boolean'],
            'thread_prefixes' => ['nullable', 'string', 'max:2000'],
            'prefix_colors' => ['nullable', 'array'],
            'is_category' => ['nullable', 'boolean'],
            'is_closed' => ['nullable', 'boolean'],
            'is_hidden' => ['nullable', 'boolean'],
            'show_active_threads' => ['nullable', 'boolean'],
            'count_user_posts' => ['nullable', 'boolean'],
            'allow_best_answer' => ['nullable', 'boolean'],
            'thread_template' => ['nullable', 'string', 'max:10000'],
            'allow_bbcode' => ['nullable', 'boolean'],
            'allow_smilies' => ['nullable', 'boolean'],
            'allow_attachments' => ['nullable', 'boolean'],
            'external_url' => ['nullable', 'url', 'max:255'],
            'sort_order' => ['nullable', 'integer'],
            'group_permissions' => ['nullable', 'array'],
        ]);

        $parentId = ($validated['parent_id'] ?? null) ?: null;
        if ($parentId !== null && (int) $parentId === $board->id) {
            return back()->withErrors(['parent_id' => 'Ein Forum kann nicht sein eigenes Eltern-Forum sein.']);
        }
        // Prevent cycles when moving a board under one of its own descendants
        if ($parentId !== null) {
            $cursor = Board::find($parentId);
            $guard = 0;
            while ($cursor !== null && $guard < 50) {
                $guard++;
                if ($cursor->id === $board->id) {
                    return back()->withErrors(['parent_id' => 'Ungültige Hierarchie: Ein Forum kann nicht in ein eigenes Unterforum verschoben werden.']);
                }
                $cursor = $cursor->parent_id ? Board::find($cursor->parent_id) : null;
            }
        }

        $isCategory = $request->boolean('is_category');
        $customIconPath = $board->custom_icon_path;

        if ($isCategory || $request->boolean('remove_custom_icon')) {
            $this->deleteCustomIconFile($customIconPath);
            $customIconPath = null;
        }

        if (! $isCategory && $request->hasFile('custom_icon_svg')) {
            $uploadedPath = $this->storeSanitizedSvg($request->file('custom_icon_svg'));
            if ($uploadedPath === null) {
                return back()->withInput()->withErrors(['custom_icon_svg' => 'Die hochgeladene Datei ist kein gültiges SVG-Icon.']);
            }
            $this->deleteCustomIconFile($customIconPath);
            $customIconPath = $uploadedPath;
        }

        $resolvedSlug = null;
        if ($isCategory) {
            $submittedSlug = trim((string) ($validated['slug'] ?? ''));
            if ($submittedSlug !== '') {
                $resolvedSlug = $submittedSlug;
            } elseif (trim((string) ($board->slug ?? '')) !== '') {
                // Keep existing slug stable when renaming the category
                $resolvedSlug = $board->slug;
            } else {
                $resolvedSlug = Board::generateUniqueSlug($validated['title'], $board->id);
            }
        }

        $updateData = [
            'parent_id' => $parentId,
            'title' => $validated['title'],
            'slug' => $resolvedSlug,
            'description' => ($validated['description'] ?? null) ?: null,
            'icon' => ($validated['icon'] ?? null) ?: null,
            'icon_color' => $isCategory ? null : (($validated['icon_color'] ?? null) ?: null),
            'custom_icon_path' => $customIconPath,
            'is_category' => $isCategory,
            'is_closed' => $request->boolean('is_closed'),
            'is_hidden' => $request->boolean('is_hidden'),
            'show_active_threads' => $isCategory && $request->boolean('show_active_threads'),
            'count_user_posts' => $request->boolean('count_user_posts'),
            'allow_best_answer' => $isCategory ? false : $request->boolean('allow_best_answer'),
            'thread_template' => $isCategory ? null : (trim((string) ($validated['thread_template'] ?? '')) !== '' ? $validated['thread_template'] : null),
            'allow_bbcode' => $request->boolean('allow_bbcode'),
            'allow_smilies' => $request->boolean('allow_smilies'),
            'allow_attachments' => $request->boolean('allow_attachments'),
            'external_url' => ($validated['external_url'] ?? null) ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];

        if ($prefixesEnabled) {
            $updateData['thread_prefixes'] = $isCategory
                ? null
                : Board::normalizePrefixes($validated['thread_prefixes'] ?? null);

            $rawColors = (array) $request->input('prefix_colors', []);
            $validKeys = array_keys(\App\Support\PrefixPalette::presets());
            $cleanColors = [];
            foreach ($rawColors as $pName => $cKey) {
                $pClean = trim((string) $pName);
                if ($pClean !== '' && in_array((string) $cKey, $validKeys, true)) {
                    $cleanColors[$pClean] = (string) $cKey;
                }
            }
            $updateData['prefix_colors'] = $isCategory ? null : ($cleanColors !== [] ? $cleanColors : null);
        }

        $board->update($updateData);

        if ($prefixesEnabled) {
            $allowedPrefixes = $isCategory ? [] : Board::parsePrefixes($updateData['thread_prefixes'] ?? null);
            if ($allowedPrefixes === []) {
                $board->threads()->whereNotNull('prefix')->update(['prefix' => null]);
            } else {
                $allowedLower = array_map(static fn (string $p): string => mb_strtolower($p), $allowedPrefixes);
                $board->threads()
                    ->whereNotNull('prefix')
                    ->get(['id', 'prefix'])
                    ->each(static function (\App\Models\Thread $thread) use ($allowedLower): void {
                        if (! in_array(mb_strtolower(trim((string) $thread->prefix)), $allowedLower, true)) {
                            $thread->update(['prefix' => null]);
                        }
                    });
            }
        }

        $rawPerms = (array) $request->input('group_permissions', []);
        foreach (UserGroup::all() as $group) {
            $gPerm = $rawPerms[$group->id] ?? null;
            if (! is_array($gPerm)) {
                continue;
            }

            $parseTri = static fn (mixed $v): ?bool => match ((string) $v) {
                '1' => true,
                '0' => false,
                default => null,
            };

            $canView = $parseTri($gPerm['can_view'] ?? '');
            $canStart = $parseTri($gPerm['can_start_thread'] ?? '');
            $canReply = $parseTri($gPerm['can_reply'] ?? '');

            if ($canView === null && $canStart === null && $canReply === null) {
                BoardGroupPermission::query()
                    ->where('board_id', $board->id)
                    ->where('user_group_id', $group->id)
                    ->delete();
            } else {
                BoardGroupPermission::query()->updateOrCreate(
                    ['board_id' => $board->id, 'user_group_id' => $group->id],
                    [
                        'can_view' => $canView,
                        'can_start_thread' => $canStart,
                        'can_reply' => $canReply,
                    ]
                );
            }
        }

        AuditLog::record('admin', 'board.update', 'Forum „'.$board->title.'“ bearbeitet.', $board);

        return redirect()->route('acp.boards.edit', $board)->with('status', 'Forum „'.$board->title.'“ wurde gespeichert.');
    }

    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:boards,id'],
            'items.*.sort_order' => ['required', 'integer'],
        ]);

        foreach ($validated['items'] as $item) {
            Board::query()->whereKey((int) $item['id'])->update([
                'sort_order' => (int) $item['sort_order'],
            ]);
        }

        AuditLog::record('admin', 'board.reorder', 'Foren-Reihenfolge per Drag & Drop aktualisiert ('.count($validated['items']).' Elemente).');

        return response()->json(['ok' => true]);
    }

    public function destroy(Board $board): RedirectResponse
    {
        $title = $board->title;
        $this->deleteCustomIconFile($board->custom_icon_path);
        $board->delete();

        AuditLog::record('admin', 'board.delete', 'Forum „'.$title.'“ gelöscht.');

        return redirect()->route('acp.boards.index')->with('status', 'Forum "'.$title.'" wurde gelöscht.');
    }

    public function toggleClosed(Board $board): RedirectResponse
    {
        $board->update(['is_closed' => ! $board->is_closed]);
        $state = $board->is_closed ? 'geschlossen' : 'geöffnet';
        AuditLog::record('admin', 'board.toggle_closed', 'Forum „'.$board->title.'“ '.$state.'.', $board);

        return back()->with('status', 'Forum „'.$board->title.'“ wurde '.$state.'.');
    }

    /**
     * Duplicate board configuration ONLY (no threads, posts, attachments, or member data).
     */
    public function duplicate(Board $board): RedirectResponse
    {
        $copy = \Illuminate\Support\Facades\DB::transaction(function () use ($board): Board {
            $clone = Board::create([
                'parent_id' => $board->parent_id,
                'title' => $board->title.' (Kopie)',
                'slug' => $board->is_category ? Board::generateUniqueSlug($board->title.' kopie') : null,
                'description' => $board->description,
                'icon' => $board->icon,
                'icon_color' => $board->icon_color,
                'thread_prefixes' => $board->thread_prefixes,
                'prefix_colors' => $board->prefix_colors,
                'is_category' => $board->is_category,
                'is_closed' => $board->is_closed,
                'is_hidden' => $board->is_hidden,
                'show_active_threads' => $board->show_active_threads,
                'count_user_posts' => $board->count_user_posts,
                'allow_best_answer' => $board->allow_best_answer,
                'thread_template' => $board->thread_template,
                'allow_bbcode' => $board->allow_bbcode,
                'allow_smilies' => $board->allow_smilies,
                'allow_attachments' => $board->allow_attachments,
                'external_url' => $board->external_url,
                'sort_order' => ((int) $board->sort_order) + 1,
            ]);

            foreach ($board->groupPermissions()->get() as $perm) {
                $clone->groupPermissions()->create([
                    'user_group_id' => $perm->user_group_id,
                    'can_view' => $perm->can_view,
                    'can_start_thread' => $perm->can_start_thread,
                    'can_reply' => $perm->can_reply,
                    'can_moderate' => $perm->can_moderate,
                ]);
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('board_permission_overrides')) {
                $overrides = \Illuminate\Support\Facades\DB::table('board_permission_overrides')
                    ->where('board_id', $board->id)
                    ->get();
                foreach ($overrides as $ov) {
                    \Illuminate\Support\Facades\DB::table('board_permission_overrides')->updateOrInsert(
                        [
                            'board_id' => $clone->id,
                            'user_group_id' => $ov->user_group_id,
                            'permission_key' => $ov->permission_key,
                        ],
                        [
                            'value' => $ov->value,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }
            }

            return $clone;
        });

        AuditLog::record('admin', 'board.duplicate', 'Forum „'.$board->title.'“ als „'.$copy->title.'“ dupliziert (nur Konfiguration).', $copy);

        return redirect()->route('acp.boards.edit', $copy)->with('status', 'Forum-Konfiguration wurde als „'.$copy->title.'“ dupliziert.');
    }

    /**
     * Copy board permissions from another source board (replace or merge).
     */
    public function copyPermissions(Request $request, Board $board): RedirectResponse
    {
        $validated = $request->validate([
            'source_board_id' => ['required', 'integer', 'exists:boards,id', 'not_in:'.$board->id],
            'mode' => ['nullable', 'in:replace,merge'],
        ]);

        $source = Board::query()->findOrFail($validated['source_board_id']);
        $mode = $validated['mode'] ?? 'replace';

        \Illuminate\Support\Facades\DB::transaction(function () use ($source, $board, $mode): void {
            if ($mode === 'replace') {
                $board->groupPermissions()->delete();
            }

            foreach ($source->groupPermissions()->get() as $perm) {
                if ($mode === 'merge' && $board->groupPermissions()->where('user_group_id', $perm->user_group_id)->exists()) {
                    continue;
                }
                $board->groupPermissions()->updateOrCreate(
                    ['user_group_id' => $perm->user_group_id],
                    [
                        'can_view' => $perm->can_view,
                        'can_start_thread' => $perm->can_start_thread,
                        'can_reply' => $perm->can_reply,
                        'can_moderate' => $perm->can_moderate,
                    ]
                );
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('board_permission_overrides')) {
                if ($mode === 'replace') {
                    \Illuminate\Support\Facades\DB::table('board_permission_overrides')
                        ->where('board_id', $board->id)
                        ->delete();
                }

                $overrides = \Illuminate\Support\Facades\DB::table('board_permission_overrides')
                    ->where('board_id', $source->id)
                    ->get();
                foreach ($overrides as $ov) {
                    $exists = \Illuminate\Support\Facades\DB::table('board_permission_overrides')
                        ->where('board_id', $board->id)
                        ->where('user_group_id', $ov->user_group_id)
                        ->where('permission_key', $ov->permission_key)
                        ->exists();
                    if ($mode === 'merge' && $exists) {
                        continue;
                    }
                    \Illuminate\Support\Facades\DB::table('board_permission_overrides')->updateOrInsert(
                        [
                            'board_id' => $board->id,
                            'user_group_id' => $ov->user_group_id,
                            'permission_key' => $ov->permission_key,
                        ],
                        [
                            'value' => $ov->value,
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                }
            }
        });

        \App\Permissions\PermissionResolver::flushCache();
        AuditLog::record('admin', 'board.permissions.copy', 'Forenrechte von „'.$source->title.'“ auf „'.$board->title.'“ kopiert (Modus: '.$mode.').', $board);

        return back()->with('status', 'Rechte von „'.$source->title.'“ wurden übernommen ('.($mode === 'merge' ? 'Zusammengeführt' : 'Ersetzt').').');
    }

    private function storeSanitizedSvg(\Illuminate\Http\UploadedFile $file): ?string
    {
        $raw = @file_get_contents($file->getRealPath());
        if (! is_string($raw)) {
            return null;
        }

        $sanitized = \App\Support\BoardIcons::sanitizeSvg($raw);
        if ($sanitized === null) {
            return null;
        }

        $dir = public_path('uploads/board-icons');
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $filename = 'board-icon-'.bin2hex(random_bytes(8)).'.svg';
        file_put_contents($dir.DIRECTORY_SEPARATOR.$filename, $sanitized);

        return 'uploads/board-icons/'.$filename;
    }

    private function deleteCustomIconFile(?string $relativePath): void
    {
        if (! $relativePath || ! str_starts_with($relativePath, 'uploads/board-icons/')) {
            return;
        }
        $fullPath = public_path($relativePath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
