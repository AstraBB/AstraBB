<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Board;
use App\Models\Post;
use App\Models\PostReport;
use App\Models\PrivateMessage;
use App\Models\Setting;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AcpDashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'users' => User::count(),
            'boards' => Board::where('is_category', false)->count(),
            'categories' => Board::where('is_category', true)->count(),
            'threads' => Thread::count(),
            'posts' => \App\Support\ForumCounterService::totalVisiblePosts(),
            'pms' => PrivateMessage::count(),
            'attachments' => Attachment::count(),
            'open_reports' => PostReport::where('status', 'open')->count(),
            'online_users' => User::where('last_activity_at', '>=', now()->subMinutes(15))->count(),
        ];

        $recentUsers = User::with('group')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();
        $openReports = PostReport::with(['post.thread', 'reporter'])->where('status', 'open')->latest()->limit(5)->get();

        return view('acp.dashboard', compact('stats', 'recentUsers', 'openReports'));
    }

    public function settings(?string $section = null): View
    {
        Setting::ensureFeatureDefaults();

        $sections = Setting::acpSections();
        $activeSection = ($section !== null && isset($sections[$section])) ? $section : 'general';
        $sectionMeta = $sections[$activeSection];
        $allowedKeys = Setting::acpEditableKeys($activeSection);

        $items = Setting::query()
            ->whereIn('key', $allowedKeys)
            ->orderBy('group')
            ->orderBy('label')
            ->get();

        $displayGroups = [];
        if ($activeSection === 'display') {
            $byKey = $items->keyBy('key');
            $assigned = [];
            foreach (Setting::acpDisplayGroups() as $grp) {
                $grpItems = collect();
                foreach ($grp['keys'] as $k) {
                    if ($byKey->has($k)) {
                        $grpItems->push($byKey->get($k));
                        $assigned[$k] = true;
                    }
                }
                if ($grpItems->isNotEmpty()) {
                    $displayGroups[] = [
                        'id' => $grp['id'],
                        'title' => $grp['title'],
                        'description' => $grp['description'],
                        'items' => $grpItems,
                    ];
                }
            }
            $remaining = $items->reject(fn (Setting $s): bool => isset($assigned[$s->key]))->values();
            if ($remaining->isNotEmpty()) {
                $displayGroups[] = [
                    'id' => 'other_display',
                    'title' => 'Weitere Anzeigeeinstellungen',
                    'description' => '',
                    'items' => $remaining,
                ];
            }
        }

        $portalBoards = collect();
        if ($activeSection === 'display') {
            $portalBoards = Board::query()
                ->with('parent')
                ->where('is_category', false)
                ->whereNull('external_url')
                ->orderBy('parent_id')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        return view('acp.settings', [
            'activeSection' => $activeSection,
            'sectionTitle' => $sectionMeta['title'],
            'items' => $items,
            'displayGroups' => $displayGroups,
            'portalBoards' => $portalBoards,
        ]);
    }

    public function updateSettings(Request $request, ?string $section = null): RedirectResponse
    {
        $sections = Setting::acpSections();

        if ($section !== null && isset($sections[$section])) {
            $allowedKeys = Setting::acpEditableKeys($section);
            $toUpdate = Setting::query()->whereIn('key', $allowedKeys)->get();
        } else {
            // Backwards-compatible fallback: ONLY allow explicitly whitelisted public keys (never internal TUF/system keys)
            $allAllowedKeys = Setting::acpEditableKeys(null);
            $submittedKeys = array_values(array_intersect(
                array_keys((array) $request->input('settings', [])),
                $allAllowedKeys
            ));
            $generalBooleans = Setting::acpEditableKeys('general');
            $toUpdate = Setting::query()
                ->whereIn('key', $submittedKeys)
                ->orWhere(fn ($q) => $q->whereIn('key', $generalBooleans)->where('type', 'boolean'))
                ->get();
        }

        $boardUrlUpdated = false;
        $normalizedBoardUrl = '';

        $wasAwardsEnabled = Setting::featureEnabled('feature_awards');
        $wasThanksEnabled = Setting::featureEnabled('feature_thanks');

        foreach ($toUpdate as $setting) {
            if ($setting->type === 'boolean') {
                Setting::setValue($setting->key, $request->boolean('settings.'.$setting->key));
            } elseif ($request->has('settings.'.$setting->key)) {
                $val = trim((string) $request->input('settings.'.$setting->key, ''));

                if ($setting->key === 'board_url') {
                    if ($val !== '') {
                        if (! preg_match('#^https?://#i', $val)) {
                            $val = 'https://'.$val;
                        }
                        $val = rtrim($val, '/');
                        if (! filter_var($val, FILTER_VALIDATE_URL) || ! parse_url($val, PHP_URL_HOST)) {
                            return back()
                                ->withErrors(['settings.board_url' => 'Bitte gib eine gültige Foren-URL ein (z. B. https://deine-domain.de) oder lasse das Feld leer.'])
                                ->withInput();
                        }
                    }
                    $boardUrlUpdated = true;
                    $normalizedBoardUrl = $val;
                }

                Setting::setValue($setting->key, $val);
            }
        }

        // Catch-up silent evaluation when Awards or Thanks module is reactivated (no notification wave)
        $isAwardsEnabledNow = Setting::featureEnabled('feature_awards');
        $isThanksEnabledNow = Setting::featureEnabled('feature_thanks');
        if ($isAwardsEnabledNow && (! $wasAwardsEnabled || (! $wasThanksEnabled && $isThanksEnabledNow))) {
            $awardService = new \App\Awards\AwardService;
            $awardService->seedDefaultAwardsOnce();
            $awardService->recalculateAll(false, ! $wasAwardsEnabled ? null : 'thanks');
        }

        $migratedAvatars = 0;
        if ($boardUrlUpdated) {
            $migratedAvatars = User::normalizeLocalAvatarUrls();
            if ($normalizedBoardUrl !== '' && ! app()->runningUnitTests()) {
                $this->syncAppUrlInEnv($normalizedBoardUrl);
            }
            Cache::forget('obb.settings');
        }

        $status = 'Einstellungen wurden gespeichert.';
        if ($boardUrlUpdated && $migratedAvatars > 0) {
            $status .= ' '.$migratedAvatars.' gespeicherte Avatar-Pfade wurden automatisch auf die neue Domain umgestellt.';
        }

        AuditLog::record('admin', 'settings.update', 'ACP-Einstellungen im Bereich „'.($sections[$section ?? 'general']['title'] ?? ($section ?? 'Allgemein')).'“ gespeichert.');
        \App\Permissions\PermissionResolver::flushCache();

        return back()->with('status', $status);
    }

    protected function syncAppUrlInEnv(string $url): void
    {
        $envPath = base_path('.env');
        if (! is_file($envPath) || ! is_writable($envPath)) {
            return;
        }

        $content = @file_get_contents($envPath);
        if ($content === false) {
            return;
        }

        $isHttps = str_starts_with(strtolower($url), 'https://');
        $escapedUrl = preg_match('/[\s#"\'\\\\$]/', $url)
            ? '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $url).'"'
            : $url;

        if (preg_match('/^APP_URL=.*$/m', $content)) {
            $content = (string) preg_replace('/^APP_URL=.*$/m', 'APP_URL='.$escapedUrl, $content, 1);
        } else {
            $content = rtrim($content, "\r\n")."\nAPP_URL=".$escapedUrl."\n";
        }

        if (preg_match('/^SESSION_SECURE_COOKIE=.*$/m', $content)) {
            $content = (string) preg_replace(
                '/^SESSION_SECURE_COOKIE=.*$/m',
                'SESSION_SECURE_COOKIE='.($isHttps ? 'true' : 'false'),
                $content,
                1
            );
        }

        @file_put_contents($envPath, $content);
    }

    public function reports(): View
    {
        $reports = PostReport::query()
            ->with(['post.thread.board', 'post.user', 'reporter', 'resolvedBy'])
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(20);

        return view('acp.reports', compact('reports'));
    }

    public function resolveReport(PostReport $report): RedirectResponse
    {
        $report->update([
            'status' => 'resolved',
            'resolved_by_user_id' => Auth::id(),
            'resolved_at' => now(),
        ]);

        AuditLog::record('moderation', 'report.resolve', 'Beitrags-Meldung #'.$report->id.' als erledigt markiert.', $report);

        return back()->with('status', 'Meldung #'.$report->id.' wurde als erledigt markiert.');
    }

    public function maintenance(): View
    {
        return view('acp.maintenance');
    }

    public function recalculateCounters(): RedirectResponse
    {
        \App\Support\ForumCounterService::recalculateAll();
        Cache::flush();
        AuditLog::record('admin', 'maintenance.recalculate', 'Alle Foren-, Themen- und Benutzer-Zähler neu berechnet.');

        return back()->with('status', 'Alle Foren-, Themen- und Benutzer-Zähler wurden neu berechnet und der Cache geleert.');
    }

    public function clearCache(): RedirectResponse
    {
        Cache::flush();
        \App\Permissions\PermissionResolver::flushCache();
        AuditLog::record('admin', 'maintenance.cache', 'Anwendungs-Cache geleert.');

        return back()->with('status', 'Anwendungs-Cache wurde vollständig geleert.');
    }
}
