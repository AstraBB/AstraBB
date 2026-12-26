<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CustomProfileField;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AcpProfileFieldController extends Controller
{
    public function index(): View
    {
        $fields = CustomProfileField::query()->orderBy('sort_order')->orderBy('id')->get();

        return view('acp.profile-fields', compact('fields'));
    }

    public function create(): View
    {
        $field = new CustomProfileField(['type' => 'text', 'is_active' => true, 'show_in_postbit' => false]);

        return view('acp.profile-fields-form', compact('field'));
    }

    public function edit(CustomProfileField $field): View
    {
        return view('acp.profile-fields-form', compact('field'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', 'in:text,textarea,url,select'],
            'options' => ['nullable', 'string', 'max:1000'],
            'placeholder' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer'],
            'show_in_postbit' => ['nullable', 'boolean'],
        ]);

        $slug = Str::slug($validated['name']);
        if ($slug === '' || CustomProfileField::where('slug', $slug)->exists()) {
            $slug = ($slug ?: 'field').'-'.Str::lower(Str::random(4));
        }

        $field = CustomProfileField::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'type' => $validated['type'],
            'options' => $validated['type'] === 'select' ? (($validated['options'] ?? null) ?: null) : null,
            'placeholder' => ($validated['placeholder'] ?? null) ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => true,
            'show_in_postbit' => $request->boolean('show_in_postbit'),
        ]);

        AuditLog::record('admin', 'profile_field.create', 'Profilfeld „'.$field->name.'“ angelegt.', $field);

        return redirect()->route('acp.profile-fields.index')->with('status', 'Profilfeld wurde angelegt.');
    }

    public function update(Request $request, CustomProfileField $field): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', 'in:text,textarea,url,select'],
            'options' => ['nullable', 'string', 'max:1000'],
            'placeholder' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer'],
            'show_in_postbit' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $field->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'options' => $validated['type'] === 'select' ? (($validated['options'] ?? null) ?: null) : null,
            'placeholder' => ($validated['placeholder'] ?? null) ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? $field->sort_order),
            'show_in_postbit' => $request->boolean('show_in_postbit'),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $field->is_active,
        ]);

        AuditLog::record('admin', 'profile_field.update', 'Profilfeld „'.$field->name.'“ aktualisiert.', $field);

        return redirect()->route('acp.profile-fields.index')->with('status', 'Profilfeld „'.$field->name.'“ wurde aktualisiert.');
    }

    public function toggle(CustomProfileField $field): RedirectResponse
    {
        $field->update(['is_active' => ! $field->is_active]);

        return back()->with('status', 'Profilfeld „'.$field->name.'“ aktualisiert.');
    }

    public function destroy(CustomProfileField $field): RedirectResponse
    {
        $name = $field->name;
        $field->delete();

        AuditLog::record('admin', 'profile_field.delete', 'Profilfeld „'.$name.'“ gelöscht.');

        return back()->with('status', 'Profilfeld wurde gelöscht.');
    }
}
