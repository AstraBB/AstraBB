<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $notifications = UserNotification::query()
            ->with('actor')
            ->where('user_id', Auth::id())
            ->latest('id')
            ->paginate(25);

        return view('notifications.index', compact('notifications'));
    }

    public function visit(UserNotification $notification): RedirectResponse
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403);
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        $target = $notification->url;
        if ($target && (str_starts_with($target, '/') || str_starts_with($target, url('/')))) {
            return redirect()->to($target);
        }

        return redirect()->route('notifications.index');
    }

    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        UserNotification::query()
            ->where('user_id', Auth::id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('status', 'Alle Benachrichtigungen wurden als gelesen markiert.');
    }
}
