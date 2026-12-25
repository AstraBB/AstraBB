<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\CustomPage;
use App\Support\FaqManager;
use Illuminate\Http\Response;

/**
 * Public XML Sitemap integrating public boards, active public FAQ, and published, public, indexable CMS pages.
 * Drafts, unpublished pages, non-indexable pages, and restricted pages are strictly excluded.
 */
class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = [
            ['loc' => route('forum.index'), 'lastmod' => now()->toAtomString(), 'priority' => '1.0'],
        ];

        $faqModuleActive = FaqManager::isEnabled() && ! FaqManager::hasPendingLegacyImport();
        if ($faqModuleActive && FaqManager::visibleTreeFor(null)->isNotEmpty()) {
            $urls[] = [
                'loc' => route('faq'),
                'lastmod' => now()->toAtomString(),
                'priority' => '0.7',
            ];
        }

        $boards = Board::query()
            ->where('is_category', false)
            ->where('is_hidden', false)
            ->whereNull('external_url')
            ->with('groupPermissions')
            ->orderBy('sort_order')
            ->get();

        foreach ($boards as $board) {
            if (! $board->userCan(null, 'can_view')) {
                continue;
            }
            $urls[] = [
                'loc' => route('forum.board', $board),
                'lastmod' => $board->updated_at?->toAtomString() ?? now()->toAtomString(),
                'priority' => '0.8',
            ];
        }

        // Public, published, indexable CMS pages ONLY (never leak legacy 'faq' CMS page when FAQ module is disabled or active)
        $includeLegacyFaqPage = FaqManager::isEnabled() && FaqManager::hasPendingLegacyImport();
        $pages = CustomPage::query()
            ->where('status', CustomPage::STATUS_PUBLISHED)
            ->where('visibility', CustomPage::VISIBILITY_PUBLIC)
            ->where('is_indexable', true)
            ->when(! $includeLegacyFaqPage, fn ($q) => $q->where('slug', '!=', 'faq'))
            ->orderBy('sort_order')
            ->get();

        foreach ($pages as $page) {
            $urls[] = [
                'loc' => $page->publicUrl(),
                'lastmod' => $page->updated_at?->toAtomString() ?? now()->toAtomString(),
                'priority' => '0.7',
            ];
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>'.e($u['loc'])."</loc>\n";
            $xml .= '    <lastmod>'.e($u['lastmod'])."</lastmod>\n";
            $xml .= '    <priority>'.e($u['priority'])."</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
