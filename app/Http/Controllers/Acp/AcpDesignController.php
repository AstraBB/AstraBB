<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Rank;
use App\Models\Smiley;
use App\Models\Style;
use App\Models\UserGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AcpDesignController extends Controller
{
    public function ranks(): View
    {
        $ranks = Rank::query()->with('userGroup')->orderBy('user_group_id')->orderBy('min_posts')->get();
        $groups = UserGroup::query()->orderBy('sort_order')->get();

        return view('acp.ranks', compact('ranks', 'groups'));
    }

    public function createRank(): View
    {
        $rank = new Rank(['min_posts' => 0, 'stars' => 1]);
        $groups = UserGroup::query()->orderBy('sort_order')->get();

        return view('acp.ranks-form', compact('rank', 'groups'));
    }

    public function editRank(Rank $rank): View
    {
        $groups = UserGroup::query()->orderBy('sort_order')->get();

        return view('acp.ranks-form', compact('rank', 'groups'));
    }

    /**
     * Validate local asset paths (Medienbibliothek /media/... or safe relative public/storage paths).
     * Rejects traversal, backslashes, dangerous schemes, and unvalidated remote downloads.
     */
    private function safeLocalAssetPathRule(): \Closure
    {
        return static function (string $attribute, mixed $value, \Closure $fail): void {
            if ($value === null || trim((string) $value) === '') {
                return;
            }
            $path = trim((string) $value);
            if (
                str_contains($path, '..')
                || str_contains($path, '\\')
                || str_contains($path, "\0")
                || preg_match('#^(https?:|javascript:|data:|vbscript:|file:|//)#i', $path)
                || ! preg_match('#^(/[A-Za-z0-9_\-./]+|[A-Za-z0-9_\-]+/[A-Za-z0-9_\-./]+)$#', $path)
            ) {
                $fail('Bitte nur sichere lokale Medien- oder Asset-Pfade angeben (z. B. /media/... oder images/...). Externe URLs oder Pfadwechsel sind nicht zulässig.');
            }
        };
    }

    public function storeRank(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:64'],
            'min_posts' => ['required', 'integer', 'min:0'],
            'stars' => ['required', 'integer', 'min:1', 'max:10'],
            'user_group_id' => ['nullable', 'integer', 'exists:user_groups,id'],
            'icon_path' => ['nullable', 'string', 'max:255', $this->safeLocalAssetPathRule()],
        ]);

        Rank::create([
            'title' => $validated['title'],
            'min_posts' => (int) $validated['min_posts'],
            'stars' => (int) $validated['stars'],
            'user_group_id' => ($validated['user_group_id'] ?? null) ?: null,
            'icon_path' => ($validated['icon_path'] ?? null) ?: null,
        ]);

        return redirect()->route('acp.ranks.index')->with('status', 'Benutzerrang wurde angelegt.');
    }

    public function updateRank(Request $request, Rank $rank): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:64'],
            'min_posts' => ['required', 'integer', 'min:0'],
            'stars' => ['required', 'integer', 'min:1', 'max:10'],
            'user_group_id' => ['nullable', 'integer', 'exists:user_groups,id'],
            'icon_path' => ['nullable', 'string', 'max:255', $this->safeLocalAssetPathRule()],
        ]);

        $rank->update([
            'title' => $validated['title'],
            'min_posts' => (int) $validated['min_posts'],
            'stars' => (int) $validated['stars'],
            'user_group_id' => ($validated['user_group_id'] ?? null) ?: null,
            'icon_path' => ($validated['icon_path'] ?? null) ?: null,
        ]);

        return redirect()->route('acp.ranks.index')->with('status', 'Benutzerrang „'.$rank->title.'“ wurde aktualisiert.');
    }

    public function duplicateRank(Rank $rank): RedirectResponse
    {
        $copy = Rank::create([
            'title' => $rank->title.' (Kopie)',
            'min_posts' => $rank->min_posts,
            'stars' => $rank->stars,
            'user_group_id' => $rank->user_group_id,
            'icon_path' => $rank->icon_path,
        ]);

        return back()->with('status', 'Benutzerrang wurde als „'.$copy->title.'“ dupliziert.');
    }

    public function destroyRank(Rank $rank): RedirectResponse
    {
        $rank->delete();

        return back()->with('status', 'Benutzerrang wurde gelöscht.');
    }

    public function smilies(): View
    {
        $smilies = Smiley::query()->orderBy('sort_order')->get();

        return view('acp.smilies', compact('smilies'));
    }

    public function createSmiley(): View
    {
        $smiley = new Smiley(['fallback_glyph' => '🙂', 'category' => 'Standard', 'is_active' => true]);

        return view('acp.smilies-form', compact('smiley'));
    }

    public function editSmiley(Smiley $smiley): View
    {
        return view('acp.smilies-form', compact('smiley'));
    }

    public function storeSmiley(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:smilies,code'],
            'title' => ['required', 'string', 'max:64'],
            'category' => ['nullable', 'string', 'max:40'],
            'fallback_glyph' => ['nullable', 'string', 'max:16'],
            'image_path' => ['nullable', 'string', 'max:255', $this->safeLocalAssetPathRule()],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data = [
            'code' => $validated['code'],
            'title' => $validated['title'],
            'fallback_glyph' => ($validated['fallback_glyph'] ?? null) ?: '🙂',
            'image_path' => ($validated['image_path'] ?? null) ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('smilies', 'category')) {
            $data['category'] = ($validated['category'] ?? null) ?: 'Standard';
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('smilies', 'is_active')) {
            $data['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;
        }

        Smiley::create($data);
        Smiley::forgetCache();

        return redirect()->route('acp.smilies.index')->with('status', 'Smiley wurde hinzugefügt.');
    }

    public function updateSmiley(Request $request, Smiley $smiley): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32', \Illuminate\Validation\Rule::unique('smilies', 'code')->ignore($smiley->id)],
            'title' => ['required', 'string', 'max:64'],
            'category' => ['nullable', 'string', 'max:40'],
            'fallback_glyph' => ['nullable', 'string', 'max:16'],
            'image_path' => ['nullable', 'string', 'max:255', $this->safeLocalAssetPathRule()],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $update = [
            'code' => $validated['code'],
            'title' => $validated['title'],
            'fallback_glyph' => ($validated['fallback_glyph'] ?? null) ?: '🙂',
            'image_path' => ($validated['image_path'] ?? null) ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? $smiley->sort_order),
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('smilies', 'category')) {
            $update['category'] = ($validated['category'] ?? null) ?: 'Standard';
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('smilies', 'is_active')) {
            $update['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : false;
        }

        $smiley->update($update);
        Smiley::forgetCache();

        return redirect()->route('acp.smilies.index')->with('status', 'Smiley „'.$smiley->title.'“ wurde aktualisiert.');
    }

    public function destroySmiley(Smiley $smiley): RedirectResponse
    {
        $smiley->delete();
        Smiley::forgetCache();

        return back()->with('status', 'Smiley wurde entfernt.');
    }

    public function styles(): View
    {
        $styles = Style::query()->orderByDesc('is_default')->orderBy('name')->get();

        return view('acp.styles.index', compact('styles'));
    }

    public function createStyle(): View
    {
        return view('acp.styles.create');
    }

    public function storeStyle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'logo_path' => ['nullable', 'string', 'max:255', $this->safeLocalAssetPathRule()],
            'icon_pack_dir' => ['nullable', 'string', 'max:255'],
            'css_vars' => ['nullable', 'array'],
        ]);

        Style::create([
            'name' => $validated['name'],
            'is_default' => false,
            'is_active' => true,
            'logo_path' => ($validated['logo_path'] ?? null) ?: null,
            'icon_pack_dir' => ($validated['icon_pack_dir'] ?? null) ?: 'images/icons/default',
            'css_vars' => $validated['css_vars'] ?? (new Style)->resolvedVars(),
        ]);

        return redirect()->route('acp.styles.index')->with('status', 'Style wurde angelegt.');
    }

    public function editStyle(Style $style): View
    {
        return view('acp.styles.edit', compact('style'));
    }

    public function updateStyle(Request $request, Style $style): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'logo_path' => ['nullable', 'string', 'max:255', $this->safeLocalAssetPathRule()],
            'logo_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,gif,webp,svg', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'icon_pack_dir' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'css_vars' => ['nullable', 'array'],
            'bg_images' => ['nullable', 'array'],
            'bg_images.*' => ['nullable', 'string', 'max:255'],
            'custom_css' => ['nullable', 'string', 'max:20000'],
        ]);

        $logoPath = ($validated['logo_path'] ?? null) ?: null;

        if ($request->boolean('remove_logo')) {
            if ($style->logo_path && str_starts_with($style->logo_path, 'logos/')) {
                Storage::disk('public')->delete($style->logo_path);
            }
            $logoPath = null;
        } elseif ($request->hasFile('logo_file') && $request->file('logo_file')->isValid()) {
            if ($style->logo_path && str_starts_with($style->logo_path, 'logos/')) {
                Storage::disk('public')->delete($style->logo_path);
            }
            $file = $request->file('logo_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $filename = 'style-'.$style->id.'-'.time().'.'.$ext;
            $file->storeAs('logos', $filename, 'public');
            $logoPath = 'logos/'.$filename;
        }

        $style->update([
            'name' => $validated['name'],
            'logo_path' => $logoPath,
            'icon_pack_dir' => ($validated['icon_pack_dir'] ?? null) ?: 'images/icons/default',
            'is_active' => $style->is_default ? true : $request->boolean('is_active'),
            'css_vars' => array_merge($style->resolvedVars(), $validated['css_vars'] ?? []),
            'bg_images' => array_merge($style->resolvedBgImages(), $validated['bg_images'] ?? []),
            'custom_css' => ($validated['custom_css'] ?? null) ?: null,
        ]);

        AuditLog::record('admin', 'style.update', 'Style „'.$style->name.'“ bearbeitet.', $style);

        return redirect()->route('acp.styles.index')->with('status', 'Style "'.$style->name.'" wurde gespeichert.');
    }

    public function exportStyle(Style $style): Response
    {
        $filename = 'astrabb-style-'.Str::slug($style->name).'.json';
        $json = json_encode($style->toExportArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function importStyle(Request $request): RedirectResponse
    {
        $request->validate([
            'style_file' => ['nullable', 'file', 'max:512'],
            'style_json' => ['nullable', 'string', 'max:50000'],
        ]);

        $raw = $request->hasFile('style_file')
            ? (string) $request->file('style_file')->get()
            : (string) $request->input('style_json', '');

        $data = json_decode($raw, true);
        if (! is_array($data) || empty($data['name']) || ! is_string($data['name'])) {
            return back()->withErrors(['style_file' => 'Ungültige Style-JSON-Datei (Feld "name" fehlt oder ungültiges JSON).']);
        }

        $defaults = (new Style)->resolvedVars();
        $importedVars = is_array($data['css_vars'] ?? null)
            ? array_intersect_key($data['css_vars'], $defaults)
            : [];

        $defaultBgs = (new Style)->resolvedBgImages();
        $importedBgs = is_array($data['bg_images'] ?? null)
            ? array_intersect_key($data['bg_images'], $defaultBgs)
            : [];

        $style = Style::create([
            'name' => mb_substr(trim($data['name']), 0, 80),
            'is_default' => false,
            'is_active' => true,
            'logo_path' => is_string($data['logo_path'] ?? null) ? mb_substr($data['logo_path'], 0, 255) : null,
            'icon_pack_dir' => is_string($data['icon_pack_dir'] ?? null) && $data['icon_pack_dir'] !== ''
                ? mb_substr($data['icon_pack_dir'], 0, 255)
                : 'images/icons/default',
            'css_vars' => array_merge($defaults, $importedVars),
            'bg_images' => array_merge($defaultBgs, $importedBgs),
            'custom_css' => is_string($data['custom_css'] ?? null) ? mb_substr($data['custom_css'], 0, 20000) : null,
        ]);

        return redirect()->route('acp.styles.edit', $style)->with('status', 'Style "'.$style->name.'" wurde erfolgreich importiert.');
    }

    public function setDefaultStyle(Style $style): RedirectResponse
    {
        Style::query()->update(['is_default' => false]);
        $style->update(['is_default' => true, 'is_active' => true]);
        if (auth()->user()?->style_id === null) {
            session()->forget('obb_style_id');
        }
        AuditLog::record('admin', 'style.default', 'Style „'.$style->name.'“ als Standard-Design gesetzt.', $style);

        return back()->with('status', '"'.$style->name.'" ist jetzt der Standard-Style.');
    }

    public function destroyStyle(Style $style): RedirectResponse
    {
        if ($style->is_default) {
            return back()->withErrors(['style' => 'Der Standard-Style kann nicht gelöscht werden.']);
        }

        $name = $style->name;
        $style->delete();
        AuditLog::record('admin', 'style.delete', 'Style „'.$name.'“ gelöscht.');

        return back()->with('status', 'Style wurde gelöscht.');
    }
}
