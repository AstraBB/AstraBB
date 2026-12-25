<?php

namespace App\Providers;

use App\Models\CustomPage;
use App\Models\Setting;
use App\Models\Smiley;
use App\Models\Style;
use App\Models\UserNotification;
use App\Support\InstallerState;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        try {
            if ((app()->runningUnitTests() || InstallerState::isInstalled()) && Schema::hasTable('settings')) {
                $configuredUrl = trim((string) Setting::getValue('board_url', ''));
                if ($configuredUrl !== '' && preg_match('#^https?://#i', $configuredUrl)) {
                    $normalizedUrl = rtrim($configuredUrl, '/');
                    config(['app.url' => $normalizedUrl]);
                    URL::forceRootUrl($normalizedUrl);
                    if (str_starts_with(strtolower($normalizedUrl), 'https://')) {
                        URL::forceScheme('https');
                    }
                }
            }
        } catch (\Throwable) {
            // Ignore when DB/settings table is not yet available (e.g. during installation or CLI boot)
        }

        View::composer('*', function ($view): void {
            if (str_starts_with((string) $view->getName(), 'install.') || (! app()->runningUnitTests() && ! InstallerState::isInstalled())) {
                return;
            }

            try {
                $settings = Setting::allCached();
                $availableStyles = collect();
                $activeStyle = null;
                $smilies = collect();

                if (Schema::hasTable('styles')) {
                    $availableStyles = Style::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get();
                    $sessionStyleId = session('obb_style_id');
                    $userStyleId = Auth::user()?->style_id;
                    $desiredId = $sessionStyleId ?? $userStyleId;

                    if ($desiredId) {
                        $activeStyle = $availableStyles->firstWhere('id', (int) $desiredId);
                    }
                    if ($activeStyle === null) {
                        $activeStyle = $availableStyles->firstWhere('is_default', true) ?? $availableStyles->first();
                    }
                }

                $smilies = Smiley::allCached();

                $unreadPmCount = Auth::check() && Schema::hasTable('private_messages') && Setting::featureEnabled('feature_pm')
                    ? Auth::user()->unreadPmCount()
                    : 0;

                $unreadNotificationsCount = 0;
                $recentNotifications = collect();
                if (Auth::check() && Schema::hasTable('user_notifications')) {
                    $unreadNotificationsCount = Auth::user()->unreadNotificationsCount();
                    $recentNotifications = UserNotification::query()
                        ->with('actor')
                        ->where('user_id', Auth::id())
                        ->latest('id')
                        ->limit(10)
                        ->get();
                }

                $publishedPages = CustomPage::publishedCached();
                $obbNavPages = $publishedPages->where('show_in_nav', true)->values();
                $obbFooterPages = $publishedPages->where('show_in_footer', true)->values();

                $obbFeatures = [
                    'portal' => Setting::featureEnabled('feature_portal'),
                    'shoutbox' => Setting::featureEnabled('shoutbox_enabled'),
                    'calendar' => Setting::featureEnabled('feature_calendar'),
                    'birthdays' => Setting::featureEnabled('feature_birthdays'),
                    'stats' => Setting::featureEnabled('feature_stats'),
                    'thanks' => Setting::featureEnabled('feature_thanks'),
                    'awards' => Setting::featureEnabled('feature_awards'),
                    'thread_ratings' => Setting::featureEnabled('feature_thread_ratings'),
                    'thread_prefixes' => Setting::featureEnabled('feature_thread_prefixes'),
                    'warnings' => Setting::featureEnabled('feature_warnings'),
                    'polls' => Setting::featureEnabled('feature_polls'),
                    'pm' => Setting::featureEnabled('feature_pm'),
                    'members_list' => Setting::featureEnabled('feature_members_list'),
                    'team_page' => Setting::featureEnabled('feature_team_page'),
                    'online_list' => Setting::featureEnabled('feature_online_list'),
                ];

                $view->with([
                    'obbSettings' => $settings,
                    'obbFeatures' => $obbFeatures,
                    'availableStyles' => $availableStyles,
                    'activeStyle' => $activeStyle,
                    'styleVars' => $activeStyle ? $activeStyle->resolvedVars() : (new Style)->resolvedVars(),
                    'obbSmilies' => $smilies,
                    'unreadPmCount' => $unreadPmCount,
                    'unreadNotificationsCount' => $unreadNotificationsCount,
                    'recentNotifications' => $recentNotifications,
                    'obbNavPages' => $obbNavPages,
                    'obbFooterPages' => $obbFooterPages,
                ]);
            } catch (\Throwable) {
                $view->with([
                    'obbSettings' => [],
                    'obbFeatures' => [],
                    'availableStyles' => collect(),
                    'activeStyle' => null,
                    'styleVars' => (new Style)->resolvedVars(),
                    'obbSmilies' => collect(),
                    'unreadPmCount' => 0,
                    'unreadNotificationsCount' => 0,
                    'recentNotifications' => collect(),
                    'obbNavPages' => collect(),
                    'obbFooterPages' => collect(),
                ]);
            }
        });
    }
}
