<?php

use App\Http\Controllers\Acp\AcpAuditLogController;
use App\Http\Controllers\Acp\AcpAwardController;
use App\Http\Controllers\Acp\AcpBoardController;
use App\Http\Controllers\Acp\AcpDashboardController;
use App\Http\Controllers\Acp\AcpDesignController;
use App\Http\Controllers\Acp\AcpFaqController;
use App\Http\Controllers\Acp\AcpGroupController;
use App\Http\Controllers\Acp\AcpMassPmController;
use App\Http\Controllers\Acp\AcpMediaController;
use App\Http\Controllers\Acp\AcpNavigationController;
use App\Http\Controllers\Acp\AcpPageController;
use App\Http\Controllers\Acp\AcpPortalController;
use App\Http\Controllers\Acp\AcpProfileFieldController;
use App\Http\Controllers\Acp\AcpTrashController;
use App\Http\Controllers\Acp\AcpUpdateController;
use App\Http\Controllers\Acp\AcpUserController;
use App\Http\Controllers\Acp\AcpWarningController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CmsMediaController;
use App\Http\Controllers\CommandPaletteController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ModerationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PrivateMessageController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\UserCpController;
use Illuminate\Support\Facades\Route;

// One-Time Web Installer (automatically returns 404 once storage/app/installed.lock exists)
Route::get('/install', [InstallController::class, 'index'])->name('install.index');
Route::post('/install/test-db', [InstallController::class, 'testDatabase'])->middleware('throttle:20,1')->name('install.test-db');
Route::post('/install', [InstallController::class, 'store'])->middleware('throttle:10,1')->name('install.store');

// Public Forum Routes
Route::get('/', [ForumController::class, 'index'])->name('forum.index');
Route::get('/portal', [CommunityController::class, 'portal'])->name('portal');
Route::get('/categories/{slug}', [ForumController::class, 'category'])->where('slug', '[a-z0-9\-]+')->name('forum.category');
Route::get('/board/{board}', [ForumController::class, 'board'])->name('forum.board');
Route::get('/thread/{thread}', [ForumController::class, 'thread'])->name('forum.thread');
Route::get('/thread/{thread}/unread', [ForumController::class, 'goToFirstUnread'])->name('forum.thread.unread');
Route::get('/thread/{thread}/last', [ForumController::class, 'goToLastPost'])->name('forum.thread.last');
Route::get('/post/{post}', [ForumController::class, 'goToPost'])->name('forum.post.show');
Route::get('/thread/{thread}/print', [ForumController::class, 'printThread'])->name('forum.thread.print');
Route::get('/attachments/{attachment}', [ForumController::class, 'downloadAttachment'])->name('attachments.download');
Route::get('/attachments/{attachment}/preview', [ForumController::class, 'previewAttachment'])->name('attachments.preview');
Route::get('/avatars/{filename}', [ForumController::class, 'showAvatar'])->name('avatars.show');
Route::get('/logos/{filename}', [ForumController::class, 'showLogo'])->name('logos.show');
Route::get('/uploads/inline/{filename}', [ForumController::class, 'showInlineImage'])->name('uploads.inline-image.show');
Route::post('/style/switch', [ForumController::class, 'switchStyle'])->name('style.switch');

// Community & Info Pages
Route::get('/calendar', [CommunityController::class, 'calendar'])->name('calendar.index');
Route::get('/awards', [CommunityController::class, 'awards'])->name('awards.index');
Route::get('/stats', [CommunityController::class, 'stats'])->name('stats');
Route::get('/members', [MemberController::class, 'index'])->name('members.index');
Route::get('/members/{user}', [MemberController::class, 'show'])->name('members.show');
Route::get('/members/{user}/awards', [MemberController::class, 'awards'])->name('members.awards');
Route::get('/team', [MemberController::class, 'team'])->name('team');
Route::get('/online', [MemberController::class, 'online'])->name('online');
Route::get('/faq', [FaqController::class, 'index'])->name('faq');
Route::get('/email/verify/{user}/{token}', [SecurityController::class, 'verifyEmail'])->name('verification.verify');
Route::get('/rules', [MemberController::class, 'rules'])->name('rules');
Route::get('/page/{slug}', [MemberController::class, 'showPage'])->where('slug', '[a-z0-9\-]+')->name('pages.show');
Route::get('/media/{uuid}', [CmsMediaController::class, 'show'])->where('uuid', '[0-9a-f\-]{36}')->name('cms.media.show');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.xml');
Route::get('/api/command-palette', [CommandPaletteController::class, 'search'])->middleware('throttle:60,1')->name('command-palette.search');
Route::get('/search', [SearchController::class, 'index'])->name('search.index');
Route::get('/search/new', [SearchController::class, 'newPosts'])->name('search.new');
Route::get('/search/polls', [SearchController::class, 'polls'])->name('search.polls');

// Auth Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::get('/register/check-username', [AuthController::class, 'checkUsername'])->middleware('throttle:30,1')->name('register.check-username');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,5')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/mark-all-read', [ForumController::class, 'markAllRead'])->name('forum.mark-all-read');
    Route::post('/categories/{slug}/mark-read', [ForumController::class, 'markCategoryRead'])->where('slug', '[a-z0-9\-]+')->name('forum.category.mark-read');
    Route::post('/bbcode/preview', [CommunityController::class, 'previewBbCode'])->middleware('throttle:40,1')->name('bbcode.preview');
    Route::post('/editor/convert-mode', [CommunityController::class, 'convertEditorMode'])->middleware('throttle:40,1')->name('editor.convert-mode');

    // Calendar & Shoutbox
    Route::post('/calendar', [CommunityController::class, 'storeCalendarEvent'])->name('calendar.store');
    Route::put('/calendar/{event}', [CommunityController::class, 'updateCalendarEvent'])->name('calendar.update');
    Route::post('/calendar/{event}/rsvp', [CommunityController::class, 'rsvpCalendarEvent'])->name('calendar.rsvp');
    Route::delete('/calendar/{event}', [CommunityController::class, 'destroyCalendarEvent'])->name('calendar.destroy');
    Route::post('/ucp/awards/{award}/pin', [CommunityController::class, 'togglePinAward'])->name('ucp.awards.pin');
    Route::post('/ucp/security/sessions/revoke-others', [SecurityController::class, 'revokeOtherSessions'])->name('ucp.security.sessions.revoke-others');
    Route::post('/email/verification-resend', [SecurityController::class, 'resendVerification'])->middleware('throttle:3,5')->name('verification.resend');
    Route::post('/shoutbox', [CommunityController::class, 'storeShoutbox'])->middleware('throttle:20,1')->name('shoutbox.store');
    Route::delete('/shoutbox/{message}', [CommunityController::class, 'destroyShoutbox'])->name('shoutbox.destroy');

    // Posting, Polls, Ratings, Thanks, Subscriptions, Reports
    Route::get('/board/{board}/new-thread', [ForumController::class, 'createThread'])->name('forum.thread.create');
    Route::post('/board/{board}/threads', [ForumController::class, 'storeThread'])->name('forum.thread.store');
    Route::post('/thread/{thread}/posts', [ForumController::class, 'storePost'])->name('forum.post.store');
    Route::get('/post/{post}/edit', [ForumController::class, 'editPost'])->name('forum.post.edit');
    Route::get('/post/{post}/revisions', [ForumController::class, 'postRevisions'])->name('forum.post.revisions');
    Route::put('/post/{post}', [ForumController::class, 'updatePost'])->name('forum.post.update');
    Route::delete('/post/{post}', [ForumController::class, 'deletePost'])->name('forum.post.destroy');
    Route::post('/thread/{thread}/best-answer/{post}', [ForumController::class, 'markBestAnswer'])->name('forum.thread.best-answer');
    Route::delete('/thread/{thread}/best-answer', [ForumController::class, 'clearBestAnswer'])->name('forum.thread.best-answer.clear');
    Route::delete('/attachments/{attachment}', [ForumController::class, 'destroyAttachment'])->name('attachments.destroy');
    Route::post('/post/{post}/report', [ForumController::class, 'reportPost'])->name('forum.post.report');
    Route::post('/post/{post}/thanks', [ForumController::class, 'toggleThanks'])->name('forum.post.thanks');
    Route::post('/poll/{poll}/vote', [ForumController::class, 'votePoll'])->name('forum.poll.vote');
    Route::post('/thread/{thread}/subscribe', [ForumController::class, 'toggleSubscription'])->name('forum.thread.subscribe');
    Route::post('/thread/{thread}/rate', [ForumController::class, 'rateThread'])->name('forum.thread.rate');
    Route::post('/post/{post}/bookmark', [ForumController::class, 'toggleBookmark'])->name('forum.post.bookmark');
    Route::get('/bookmarks', [ForumController::class, 'bookmarks'])->name('bookmarks.index');
    Route::post('/uploads/inline-image', [ForumController::class, 'uploadInlineImage'])->middleware('throttle:30,1')->name('uploads.inline-image');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{notification}/visit', [NotificationController::class, 'visit'])->name('notifications.visit');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Moderation
    Route::post('/mod/board/{board}/bulk', [ModerationController::class, 'bulkBoardAction'])->name('mod.board.bulk');
    Route::post('/mod/thread/{thread}/pin', [ModerationController::class, 'togglePin'])->name('mod.thread.pin');
    Route::post('/mod/thread/{thread}/close', [ModerationController::class, 'toggleClose'])->name('mod.thread.close');
    Route::post('/mod/thread/{thread}/announcement', [ModerationController::class, 'toggleAnnouncement'])->name('mod.thread.announcement');
    Route::post('/mod/thread/{thread}/move', [ModerationController::class, 'moveThread'])->name('mod.thread.move');
    Route::post('/mod/thread/{thread}/merge', [ModerationController::class, 'mergeThread'])->name('mod.thread.merge');
    Route::post('/mod/post/{post}/split', [ModerationController::class, 'splitPost'])->name('mod.post.split');
    Route::post('/mod/post/{post}/warn', [ModerationController::class, 'warnPost'])->name('mod.post.warn');
    Route::delete('/mod/thread/{thread}', [ModerationController::class, 'deleteThread'])->name('mod.thread.destroy');

    // User CP (Profil)
    Route::get('/ucp', [UserCpController::class, 'index'])->name('ucp.index');
    Route::put('/ucp/profile', [UserCpController::class, 'updateProfile'])->name('ucp.profile.update');
    Route::post('/ucp/avatar', [UserCpController::class, 'updateAvatar'])->name('ucp.avatar.update');
    Route::put('/ucp/account', [UserCpController::class, 'updateAccount'])->name('ucp.account.update');
    Route::post('/ucp/relations', [UserCpController::class, 'addRelation'])->name('ucp.relations.store');
    Route::delete('/ucp/relations/{relation}', [UserCpController::class, 'removeRelation'])->name('ucp.relations.destroy');

    // Profile Guestbook & Quick Ignore
    Route::post('/members/{user}/guestbook', [MemberController::class, 'storeGuestbookEntry'])->middleware('throttle:15,1')->name('members.guestbook.store');
    Route::delete('/guestbook/{entry}', [MemberController::class, 'destroyGuestbookEntry'])->name('members.guestbook.destroy');
    Route::post('/members/{user}/ignore', [MemberController::class, 'toggleIgnore'])->name('members.ignore');

    // PN-Box (Private Messages)
    Route::get('/pm', [PrivateMessageController::class, 'index'])->name('pm.index');
    Route::get('/pm/new', [PrivateMessageController::class, 'create'])->name('pm.create');
    Route::post('/pm', [PrivateMessageController::class, 'store'])->name('pm.store');
    Route::get('/pm/{privateMessage}', [PrivateMessageController::class, 'show'])->name('pm.show');
    Route::delete('/pm/{privateMessage}', [PrivateMessageController::class, 'destroy'])->name('pm.destroy');
});

// Admin Control Panel (ACP)
Route::prefix('acp')->name('acp.')->middleware(['auth', 'acp'])->group(function (): void {
    Route::get('/', [AcpDashboardController::class, 'index'])->name('dashboard');
    Route::get('/settings/{section?}', [AcpDashboardController::class, 'settings'])->name('settings');
    Route::put('/settings/{section?}', [AcpDashboardController::class, 'updateSettings'])->name('settings.update');
    Route::put('/settings-mail', [SecurityController::class, 'updateMailSettings'])->name('settings.mail.update');
    Route::post('/settings/mail-test', [SecurityController::class, 'sendTestMail'])->name('settings.mail-test');
    Route::get('/reports', [AcpDashboardController::class, 'reports'])->name('reports');
    Route::post('/reports/{report}/resolve', [AcpDashboardController::class, 'resolveReport'])->name('reports.resolve');
    Route::get('/maintenance', [AcpDashboardController::class, 'maintenance'])->name('maintenance');
    Route::post('/maintenance/recalculate', [AcpDashboardController::class, 'recalculateCounters'])->name('maintenance.recalculate');
    Route::post('/maintenance/cache', [AcpDashboardController::class, 'clearCache'])->name('maintenance.cache');

    // Boards
    Route::get('/boards', [AcpBoardController::class, 'index'])->name('boards.index');
    Route::post('/boards', [AcpBoardController::class, 'store'])->name('boards.store');
    Route::post('/boards/reorder', [AcpBoardController::class, 'reorder'])->name('boards.reorder');
    Route::get('/boards/{board}/edit', [AcpBoardController::class, 'edit'])->name('boards.edit');
    Route::put('/boards/{board}', [AcpBoardController::class, 'update'])->name('boards.update');
    Route::post('/boards/{board}/toggle-closed', [AcpBoardController::class, 'toggleClosed'])->name('boards.toggle-closed');
    Route::post('/boards/{board}/duplicate', [AcpBoardController::class, 'duplicate'])->name('boards.duplicate');
    Route::post('/boards/{board}/copy-permissions', [AcpBoardController::class, 'copyPermissions'])->name('boards.copy-permissions');
    Route::delete('/boards/{board}', [AcpBoardController::class, 'destroy'])->name('boards.destroy');

    // Inhalte & Navigation: Seiten-CMS (granular permissions)
    Route::get('/pages', [AcpPageController::class, 'index'])->middleware('acp.perm:admin.pages.view')->name('pages.index');
    Route::get('/pages/create', [AcpPageController::class, 'create'])->middleware('acp.perm:admin.pages.create')->name('pages.create');
    Route::post('/pages', [AcpPageController::class, 'store'])->middleware('acp.perm:admin.pages.create')->name('pages.store');
    Route::post('/pages/convert-mode', [AcpPageController::class, 'convertMode'])->middleware('acp.perm:admin.pages.edit')->name('pages.convert-mode');
    Route::get('/pages/{page}/edit', [AcpPageController::class, 'edit'])->middleware('acp.perm:admin.pages.edit')->name('pages.edit');
    Route::put('/pages/{page}', [AcpPageController::class, 'update'])->middleware('acp.perm:admin.pages.edit')->name('pages.update');
    Route::post('/pages/{page}/autosave', [AcpPageController::class, 'autosave'])->middleware('acp.perm:admin.pages.edit')->name('pages.autosave');
    Route::get('/pages/{page}/preview', [AcpPageController::class, 'preview'])->middleware('acp.perm:admin.pages.view')->name('pages.preview');
    Route::post('/pages/{page}/publish', [AcpPageController::class, 'publish'])->middleware('acp.perm:admin.pages.publish')->name('pages.publish');
    Route::post('/pages/{page}/unpublish', [AcpPageController::class, 'unpublish'])->middleware('acp.perm:admin.pages.publish')->name('pages.unpublish');
    Route::post('/pages/{page}/duplicate', [AcpPageController::class, 'duplicate'])->middleware('acp.perm:admin.pages.create')->name('pages.duplicate');
    Route::delete('/pages/{page}', [AcpPageController::class, 'destroy'])->middleware('acp.perm:admin.pages.delete')->name('pages.destroy');
    Route::post('/pages/{pageId}/restore', [AcpPageController::class, 'restore'])->whereNumber('pageId')->middleware('acp.perm:admin.pages.restore')->name('pages.restore');
    Route::delete('/pages/{pageId}/force', [AcpPageController::class, 'forceDestroy'])->whereNumber('pageId')->middleware('acp.perm:admin.pages.delete')->name('pages.force-destroy');
    Route::get('/pages/{page}/revisions', [AcpPageController::class, 'revisions'])->middleware('acp.perm:admin.pages.revisions')->name('pages.revisions');
    Route::post('/pages/{page}/revisions/{revision}/restore', [AcpPageController::class, 'restoreRevision'])->middleware('acp.perm:admin.pages.revisions')->name('pages.revisions.restore');

    // Inhalte & Navigation: Zentrale Navigationsverwaltung
    Route::middleware('acp.perm:admin.navigation.manage')->group(function (): void {
        Route::get('/navigation', [AcpNavigationController::class, 'index'])->name('navigation.index');
        Route::get('/navigation/preview', [AcpNavigationController::class, 'preview'])->name('navigation.preview');
        Route::post('/navigation', [AcpNavigationController::class, 'store'])->name('navigation.store');
        Route::put('/navigation/{item}', [AcpNavigationController::class, 'update'])->name('navigation.update');
        Route::post('/navigation/reorder', [AcpNavigationController::class, 'reorder'])->name('navigation.reorder');
        Route::post('/navigation/{item}/toggle', [AcpNavigationController::class, 'toggle'])->name('navigation.toggle');
        Route::delete('/navigation/{item}', [AcpNavigationController::class, 'destroy'])->name('navigation.destroy');
        Route::post('/navigation/reset', [AcpNavigationController::class, 'reset'])->name('navigation.reset');
    });

    // Inhalte & Navigation: Zentrale Medienbibliothek
    Route::get('/media', [AcpMediaController::class, 'index'])->middleware('acp.perm:admin.media.view')->name('media.index');
    Route::get('/media/json', [AcpMediaController::class, 'listJson'])->middleware('acp.perm:admin.media.view')->name('media.json');
    Route::get('/media/{media}/usages', [AcpMediaController::class, 'usages'])->middleware('acp.perm:admin.media.view')->name('media.usages');
    Route::post('/media/upload', [AcpMediaController::class, 'upload'])->middleware('acp.perm:admin.media.upload')->name('media.upload');
    Route::post('/media/{media}/replace', [AcpMediaController::class, 'replace'])->middleware('acp.perm:admin.media.upload')->name('media.replace');
    Route::put('/media/{media}', [AcpMediaController::class, 'update'])->middleware('acp.perm:admin.media.upload')->name('media.update');
    Route::delete('/media/{media}', [AcpMediaController::class, 'destroy'])->middleware('acp.perm:admin.media.delete')->name('media.destroy');

    // Inhalte & Navigation: Eigenständiges FAQ-Modul (granular permissions)
    Route::get('/faq', [AcpFaqController::class, 'index'])->middleware('acp.perm:admin.faq.view')->name('faq.index');
    Route::get('/faq/create', [AcpFaqController::class, 'create'])->middleware('acp.perm:admin.faq.edit')->name('faq.create');
    Route::post('/faq', [AcpFaqController::class, 'store'])->middleware('acp.perm:admin.faq.edit')->name('faq.store');
    Route::post('/faq/reorder', [AcpFaqController::class, 'reorder'])->middleware('acp.perm:admin.faq.edit')->name('faq.reorder');
    Route::post('/faq/bulk', [AcpFaqController::class, 'bulk'])->middleware('acp.perm:admin.faq.view')->name('faq.bulk');
    Route::post('/faq/import-legacy', [AcpFaqController::class, 'importLegacy'])->middleware('acp.perm:admin.faq.edit')->name('faq.import-legacy');
    Route::post('/faq/dismiss-legacy', [AcpFaqController::class, 'dismissLegacyImport'])->middleware('acp.perm:admin.faq.settings')->name('faq.dismiss-legacy');
    Route::post('/faq/seed-defaults', [AcpFaqController::class, 'seedDefaults'])->middleware('acp.perm:admin.faq.edit')->name('faq.seed-defaults');
    Route::get('/faq/categories', [AcpFaqController::class, 'categories'])->middleware('acp.perm:admin.faq.categories')->name('faq.categories');
    Route::get('/faq/categories/create', [AcpFaqController::class, 'createCategory'])->middleware('acp.perm:admin.faq.categories')->name('faq.categories.create');
    Route::post('/faq/categories', [AcpFaqController::class, 'storeCategory'])->middleware('acp.perm:admin.faq.categories')->name('faq.categories.store');
    Route::get('/faq/categories/{category}/edit', [AcpFaqController::class, 'editCategory'])->middleware('acp.perm:admin.faq.categories')->name('faq.categories.edit');
    Route::put('/faq/categories/{category}', [AcpFaqController::class, 'updateCategory'])->middleware('acp.perm:admin.faq.categories')->name('faq.categories.update');
    Route::post('/faq/categories/{category}/toggle', [AcpFaqController::class, 'toggleCategory'])->middleware('acp.perm:admin.faq.categories')->name('faq.categories.toggle');
    Route::post('/faq/categories/reorder', [AcpFaqController::class, 'reorderCategories'])->middleware('acp.perm:admin.faq.categories')->name('faq.categories.reorder');
    Route::delete('/faq/categories/{category}', [AcpFaqController::class, 'destroyCategory'])->middleware('acp.perm:admin.faq.categories')->name('faq.categories.destroy');
    Route::get('/faq/settings', [AcpFaqController::class, 'settings'])->middleware('acp.perm:admin.faq.settings')->name('faq.settings');
    Route::put('/faq/settings', [AcpFaqController::class, 'updateSettings'])->middleware('acp.perm:admin.faq.settings')->name('faq.settings.update');
    Route::get('/faq/{item}/edit', [AcpFaqController::class, 'edit'])->middleware('acp.perm:admin.faq.edit')->name('faq.edit');
    Route::put('/faq/{item}', [AcpFaqController::class, 'update'])->middleware('acp.perm:admin.faq.edit')->name('faq.update');
    Route::post('/faq/{item}/toggle', [AcpFaqController::class, 'toggle'])->middleware('acp.perm:admin.faq.publish')->name('faq.toggle');
    Route::post('/faq/{item}/duplicate', [AcpFaqController::class, 'duplicate'])->middleware('acp.perm:admin.faq.edit')->name('faq.duplicate');
    Route::delete('/faq/{item}', [AcpFaqController::class, 'destroy'])->middleware('acp.perm:admin.faq.delete')->name('faq.destroy');

    // Modular Portal Editor
    Route::get('/portal', [AcpPortalController::class, 'index'])->name('portal.index');
    Route::post('/portal', [AcpPortalController::class, 'store'])->name('portal.store');
    Route::put('/portal/{module}', [AcpPortalController::class, 'update'])->name('portal.update');
    Route::delete('/portal/{module}', [AcpPortalController::class, 'destroy'])->name('portal.destroy');

    // Warnings (Module)
    Route::get('/warnings', [AcpWarningController::class, 'index'])->name('warnings.index');
    Route::put('/warnings/settings', [AcpWarningController::class, 'updateSettings'])->name('warnings.settings');
    Route::post('/warnings', [AcpWarningController::class, 'store'])->name('warnings.store');
    Route::post('/warnings/{warning}/revoke', [AcpWarningController::class, 'revoke'])->name('warnings.revoke');
    Route::delete('/warnings/user/{user}', [AcpWarningController::class, 'destroyUserWarnings'])->name('warnings.clear-user');

    // Awards (Optional Module)
    Route::get('/awards', [AcpAwardController::class, 'index'])->name('awards.index');
    Route::get('/awards/create', [AcpAwardController::class, 'create'])->name('awards.create');
    Route::post('/awards', [AcpAwardController::class, 'store'])->name('awards.store');
    Route::post('/awards/recalculate', [AcpAwardController::class, 'recalculate'])->name('awards.recalculate');
    Route::get('/awards/{award}/edit', [AcpAwardController::class, 'edit'])->name('awards.edit');
    Route::put('/awards/{award}', [AcpAwardController::class, 'update'])->name('awards.update');
    Route::post('/awards/{award}/toggle-status', [AcpAwardController::class, 'toggleStatus'])->name('awards.toggle-status');
    Route::delete('/awards/{award}', [AcpAwardController::class, 'destroy'])->name('awards.destroy');
    Route::get('/awards/{award}/recipients', [AcpAwardController::class, 'recipients'])->name('awards.recipients');
    Route::post('/awards/{award}/recipients', [AcpAwardController::class, 'grantManual'])->name('awards.recipients.grant');
    Route::post('/awards/{award}/recipients/{user}/revoke', [AcpAwardController::class, 'revokeManual'])->name('awards.recipients.revoke');
    Route::post('/awards/{award}/recipients/{user}/unblock', [AcpAwardController::class, 'unblockAutoGrant'])->name('awards.recipients.unblock');

    // Mass PM & Newsletter
    Route::get('/mass-pm', [AcpMassPmController::class, 'index'])->name('mass-pm.index');
    Route::post('/mass-pm', [AcpMassPmController::class, 'send'])->name('mass-pm.send');

    // Audit Log
    Route::get('/audit-log', [AcpAuditLogController::class, 'index'])->middleware('acp.perm:admin.logs')->name('audit-log');

    // Recoverable Trash Bin (Papierkorb)
    Route::get('/trash', [AcpTrashController::class, 'index'])->name('trash.index');
    Route::post('/trash/threads/{threadId}/restore', [AcpTrashController::class, 'restoreThread'])->name('trash.threads.restore');
    Route::delete('/trash/threads/{threadId}', [AcpTrashController::class, 'forceDeleteThread'])->name('trash.threads.force-delete');
    Route::post('/trash/posts/{postId}/restore', [AcpTrashController::class, 'restorePost'])->name('trash.posts.restore');
    Route::delete('/trash/posts/{postId}', [AcpTrashController::class, 'forceDeletePost'])->name('trash.posts.force-delete');

    // Custom Profile Fields
    Route::get('/profile-fields', [AcpProfileFieldController::class, 'index'])->name('profile-fields.index');
    Route::get('/profile-fields/create', [AcpProfileFieldController::class, 'create'])->name('profile-fields.create');
    Route::post('/profile-fields', [AcpProfileFieldController::class, 'store'])->name('profile-fields.store');
    Route::get('/profile-fields/{field}/edit', [AcpProfileFieldController::class, 'edit'])->name('profile-fields.edit');
    Route::put('/profile-fields/{field}', [AcpProfileFieldController::class, 'update'])->name('profile-fields.update');
    Route::post('/profile-fields/{field}/toggle', [AcpProfileFieldController::class, 'toggle'])->name('profile-fields.toggle');
    Route::delete('/profile-fields/{field}', [AcpProfileFieldController::class, 'destroy'])->name('profile-fields.destroy');

    // Users
    Route::middleware('acp.perm:admin.users')->group(function () {
        Route::get('/users', [AcpUserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [AcpUserController::class, 'create'])->name('users.create');
        Route::post('/users', [AcpUserController::class, 'store'])->name('users.store');
        Route::post('/users/bulk', [AcpUserController::class, 'bulkAction'])->name('users.bulk');
        Route::get('/users/{user}/edit', [AcpUserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [AcpUserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/approve', [AcpUserController::class, 'approve'])->name('users.approve');
        Route::delete('/users/{user}/sessions/{sessionId}', [AcpUserController::class, 'revokeSession'])->name('users.sessions.revoke');
        Route::post('/users/{user}/sessions/revoke-all', [AcpUserController::class, 'revokeAllSessions'])->name('users.sessions.revoke-all');
        Route::delete('/users/{user}', [AcpUserController::class, 'destroy'])->name('users.destroy');
    });

    // Groups & Granular Permissions
    Route::middleware('acp.perm:admin.groups')->group(function () {
        Route::get('/groups', [AcpGroupController::class, 'index'])->name('groups.index');
        Route::get('/groups/compare', [AcpGroupController::class, 'compare'])->name('groups.compare');
        Route::post('/groups', [AcpGroupController::class, 'store'])->name('groups.store');
        Route::post('/groups/{group}/duplicate', [AcpGroupController::class, 'duplicate'])->name('groups.duplicate');
        Route::get('/groups/{group}/edit', [AcpGroupController::class, 'edit'])->name('groups.edit');
        Route::put('/groups/{group}', [AcpGroupController::class, 'update'])->name('groups.update');
        Route::delete('/groups/{group}', [AcpGroupController::class, 'destroy'])->name('groups.destroy');
    });

    Route::middleware('acp.perm:admin.permissions')->group(function () {
        Route::get('/boards/{board}/permissions', [AcpGroupController::class, 'boardPermissions'])->name('boards.permissions');
        Route::put('/boards/{board}/permissions', [AcpGroupController::class, 'updateBoardPermissions'])->name('boards.permissions.update');
        Route::post('/boards/{board}/permissions/reset', [AcpGroupController::class, 'resetBoardPermissions'])->name('boards.permissions.reset');
        Route::get('/permissions/effective', [AcpGroupController::class, 'effectivePermissions'])->name('permissions.effective');
    });

    // Design: Ranks, Smilies, Styles
    Route::get('/ranks', [AcpDesignController::class, 'ranks'])->name('ranks.index');
    Route::get('/ranks/create', [AcpDesignController::class, 'createRank'])->name('ranks.create');
    Route::post('/ranks', [AcpDesignController::class, 'storeRank'])->name('ranks.store');
    Route::get('/ranks/{rank}/edit', [AcpDesignController::class, 'editRank'])->name('ranks.edit');
    Route::put('/ranks/{rank}', [AcpDesignController::class, 'updateRank'])->name('ranks.update');
    Route::post('/ranks/{rank}/duplicate', [AcpDesignController::class, 'duplicateRank'])->name('ranks.duplicate');
    Route::delete('/ranks/{rank}', [AcpDesignController::class, 'destroyRank'])->name('ranks.destroy');

    Route::middleware('acp.perm:admin.smilies')->group(function () {
        Route::get('/smilies', [AcpDesignController::class, 'smilies'])->name('smilies.index');
        Route::get('/smilies/create', [AcpDesignController::class, 'createSmiley'])->name('smilies.create');
        Route::post('/smilies', [AcpDesignController::class, 'storeSmiley'])->name('smilies.store');
        Route::get('/smilies/{smiley}/edit', [AcpDesignController::class, 'editSmiley'])->name('smilies.edit');
        Route::put('/smilies/{smiley}', [AcpDesignController::class, 'updateSmiley'])->name('smilies.update');
        Route::delete('/smilies/{smiley}', [AcpDesignController::class, 'destroySmiley'])->name('smilies.destroy');
    });

    Route::middleware('acp.perm:admin.styles')->group(function () {
        Route::get('/styles', [AcpDesignController::class, 'styles'])->name('styles.index');
        Route::get('/styles/create', [AcpDesignController::class, 'createStyle'])->name('styles.create');
        Route::post('/styles', [AcpDesignController::class, 'storeStyle'])->name('styles.store');
        Route::post('/styles/import', [AcpDesignController::class, 'importStyle'])->name('styles.import');
        Route::get('/styles/{style}/edit', [AcpDesignController::class, 'editStyle'])->name('styles.edit');
        Route::get('/styles/{style}/export', [AcpDesignController::class, 'exportStyle'])->name('styles.export');
        Route::put('/styles/{style}', [AcpDesignController::class, 'updateStyle'])->name('styles.update');
        Route::post('/styles/{style}/default', [AcpDesignController::class, 'setDefaultStyle'])->name('styles.default');
        Route::delete('/styles/{style}', [AcpDesignController::class, 'destroyStyle'])->name('styles.destroy');
    });

    // Software Updates (TUF-verified 10-phase one-click updater)
    Route::middleware('acp.perm:admin.updates')->group(function () {
        Route::get('/updates', [AcpUpdateController::class, 'index'])->name('updates.index');
        Route::get('/updates/diagnostics', [AcpUpdateController::class, 'diagnostics'])->name('updates.diagnostics');
        Route::post('/updates/check', [AcpUpdateController::class, 'check'])->name('updates.check');
        Route::post('/updates/start', [AcpUpdateController::class, 'start'])->name('updates.start');
        Route::post('/updates/runs/{run}/step', [AcpUpdateController::class, 'step'])->name('updates.step');
        Route::post('/updates/runs/{run}/resume', [AcpUpdateController::class, 'resume'])->name('updates.resume');
        Route::post('/updates/runs/{run}/rollback', [AcpUpdateController::class, 'rollback'])->name('updates.rollback');
        Route::post('/updates/backups/prune', [AcpUpdateController::class, 'pruneBackups'])->name('updates.backups.prune');
        Route::delete('/updates/backups/{name}', [AcpUpdateController::class, 'deleteBackup'])->name('updates.backups.delete');
    });
});

// Internal Development UI Pattern Library (local & testing environments only)
if (app()->environment(['local', 'testing'])) {
    Route::get('/dev/ui-styleguide', fn () => view('dev.ui-styleguide'))->name('dev.ui-styleguide');
}
