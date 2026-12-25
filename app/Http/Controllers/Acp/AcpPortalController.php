<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PortalModule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AcpPortalController extends Controller
{
    public function index(): View
    {
        PortalModule::ensureDefaults();

        $modules = PortalModule::query()
            ->orderByRaw("CASE \"column\" WHEN 'left' THEN 1 WHEN 'center' THEN 2 ELSE 3 END")
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('acp.portal', compact('modules'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:bbcode,html'],
            'column' => ['required', 'in:left,center,right'],
            'sort_order' => ['nullable', 'integer'],
            'content' => ['required', 'string', 'max:20000'],
        ]);

        $mod = PortalModule::create([
            'key' => 'custom_'.Str::slug($validated['title']).'_'.Str::lower(Str::random(4)),
            'title' => $validated['title'],
            'type' => $validated['type'],
            'column' => $validated['column'],
            'sort_order' => (int) ($validated['sort_order'] ?? 50),
            'is_active' => true,
            'content' => $validated['content'],
        ]);

        AuditLog::record('admin', 'portal.module.create', 'Eigenes Portal-Modul „'.$mod->title.'“ angelegt.', $mod);

        return back()->with('status', 'Portal-Modul wurde erstellt.');
    }

    public function update(Request $request, PortalModule $module): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'column' => ['required', 'in:left,center,right'],
            'sort_order' => ['required', 'integer'],
            'is_active' => ['nullable', 'boolean'],
            'content' => ['nullable', 'string', 'max:20000'],
        ]);

        $data = [
            'title' => $validated['title'],
            'column' => $validated['column'],
            'sort_order' => (int) $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ];

        if ($module->type !== 'builtin') {
            $data['content'] = $validated['content'] ?? '';
        }

        $module->update($data);

        AuditLog::record('admin', 'portal.module.update', 'Portal-Modul „'.$module->title.'“ aktualisiert.', $module);

        return back()->with('status', 'Portal-Modul „'.$module->title.'“ gespeichert.');
    }

    public function destroy(PortalModule $module): RedirectResponse
    {
        if ($module->type === 'builtin') {
            return back()->withErrors(['module' => 'Standard-Module können deaktiviert, aber nicht gelöscht werden.']);
        }

        $title = $module->title;
        $module->delete();

        AuditLog::record('admin', 'portal.module.delete', 'Eigenes Portal-Modul „'.$title.'“ gelöscht.');

        return back()->with('status', 'Portal-Modul wurde entfernt.');
    }
}
