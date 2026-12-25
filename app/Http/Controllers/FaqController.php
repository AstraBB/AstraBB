<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\FaqManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        FaqManager::ensureInitialized();

        // If module is disabled -> controlled 404 (never silently leak legacy content)
        if (! FaqManager::isEnabled()) {
            abort(404);
        }

        // Until operator completes/confirms import of customized legacy CMS FAQ, keep serving it as fallback (Section 12)
        if (FaqManager::hasPendingLegacyImport()) {
            return app(MemberController::class)->showPage('faq');
        }

        $user = Auth::user();
        $activeCategory = trim((string) $request->query('kategorie', ''));
        $search = trim((string) $request->query('q', ''));

        // All visible categories (for sidebar navigation without search filter)
        $allCategoriesTree = FaqManager::visibleTreeFor($user, null, '');
        $navCategories = $allCategoriesTree->map(fn (array $entry) => [
            'category' => $entry['category'],
            'count' => $entry['items']->count(),
        ]);

        // If requested category does not exist / is not visible, reset cleanly
        if ($activeCategory !== '' && ! $navCategories->contains(fn (array $c): bool => $c['category']->slug === $activeCategory)) {
            $activeCategory = '';
        }

        $filteredTree = FaqManager::visibleTreeFor($user, $activeCategory !== '' ? $activeCategory : null, $search);
        $totalMatchingQuestions = $filteredTree->sum(fn (array $entry): int => $entry['items']->count());
        $totalAllQuestions = $allCategoriesTree->sum(fn (array $entry): int => $entry['items']->count());

        $faqTitle = trim((string) Setting::getValue('faq_title', 'Häufig gestellte Fragen')) ?: 'Häufig gestellte Fragen';
        $faqIntro = trim((string) Setting::getValue('faq_intro', 'Hier findest du Antworten auf häufig gestellte Fragen zur Nutzung unserer Community.'));
        $showSearch = Setting::getValue('faq_show_search', '1') === '1';
        $showCategories = Setting::getValue('faq_show_categories', '1') === '1';
        $singleOpen = Setting::getValue('faq_single_open', '0') === '1';
        $supportLink = FaqManager::resolveSupportLink();
        $slugRedirects = FaqManager::slugRedirectMap();

        return view('forum.faq', compact(
            'faqTitle',
            'faqIntro',
            'showSearch',
            'showCategories',
            'singleOpen',
            'supportLink',
            'slugRedirects',
            'navCategories',
            'filteredTree',
            'activeCategory',
            'search',
            'totalMatchingQuestions',
            'totalAllQuestions'
        ));
    }
}
