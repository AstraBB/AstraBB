<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CustomPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AcpPageController extends Controller
{
    public function index(): View
    {
        CustomPage::ensureDefaultPages();

        $pages = CustomPage::query()
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        return view('acp.pages.index', compact('pages'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:160'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9\-]+$/i'],
            'content' => ['required', 'string', 'min:2'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $slug = Str::slug((string) (($validated['slug'] ?? '') ?: $validated['title']));
        if ($slug === '' || CustomPage::query()->where('slug', $slug)->exists()) {
            return back()
                ->withErrors(['slug' => 'Dieser URL-Slug ist ungültig oder bereits vergeben.'])
                ->withInput();
        }

        $page = CustomPage::create([
            'slug' => $slug,
            'title' => $validated['title'],
            'content' => $validated['content'],
            'show_in_nav' => $request->boolean('show_in_nav'),
            'show_in_footer' => $request->boolean('show_in_footer', true),
            'is_published' => $request->boolean('is_published', true),
            'is_system' => false,
            'sort_order' => (int) ($validated['sort_order'] ?? 50),
        ]);

        CustomPage::flushCache();
        AuditLog::record('admin', 'page.create', 'Seite „'.$page->title.'“ (/page/'.$page->slug.') erstellt.', $page);

        return redirect()->route('acp.pages.index')->with('status', 'Seite „'.$page->title.'“ wurde erstellt.');
    }

    public function edit(CustomPage $page): View
    {
        return view('acp.pages.edit', compact('page'));
    }

    public function update(Request $request, CustomPage $page): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:160'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9\-]+$/i'],
            'content' => ['required', 'string', 'min:2'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $newSlug = Str::slug((string) (($validated['slug'] ?? '') ?: $validated['title']));

        if ($newSlug === '' || CustomPage::query()->where('slug', $newSlug)->where('id', '!=', $page->id)->exists()) {
            return back()
                ->withErrors(['slug' => 'Dieser URL-Slug ist ungültig oder bereits vergeben.'])
                ->withInput();
        }

        $page->update([
            'slug' => $newSlug,
            'title' => $validated['title'],
            'content' => $validated['content'],
            'show_in_nav' => $request->boolean('show_in_nav'),
            'show_in_footer' => $request->boolean('show_in_footer'),
            'is_published' => $request->boolean('is_published'),
            'is_system' => false,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        CustomPage::flushCache();
        AuditLog::record('admin', 'page.update', 'Seite „'.$page->title.'“ aktualisiert.', $page);

        return redirect()->route('acp.pages.index')->with('status', 'Seite „'.$page->title.'“ wurde gespeichert.');
    }

    public function destroy(CustomPage $page): RedirectResponse
    {
        $title = $page->title;
        $page->delete();
        CustomPage::flushCache();

        AuditLog::record('admin', 'page.delete', 'Seite „'.$title.'“ gelöscht.');

        return redirect()->route('acp.pages.index')->with('status', 'Seite „'.$title.'“ wurde gelöscht.');
    }
}
