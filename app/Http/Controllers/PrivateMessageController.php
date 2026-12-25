<?php

namespace App\Http\Controllers;

use App\Models\PrivateMessage;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PrivateMessageController extends Controller
{
    protected function ensurePmEnabled(): void
    {
        if (! Setting::featureEnabled('feature_pm')) {
            abort(404);
        }
    }

    public function index(Request $request): View
    {
        $this->ensurePmEnabled();
        $user = Auth::user();
        if (! $user->canPermission('can_use_pm')) {
            abort(403, 'Du hast keine Berechtigung für Private Nachrichten.');
        }

        $folder = $request->string('folder', 'inbox')->toString() === 'sent' ? 'sent' : 'inbox';

        $messages = $folder === 'sent'
            ? PrivateMessage::query()
                ->where('sender_id', $user->id)
                ->where('sender_deleted', false)
                ->with('recipient.group')
                ->latest()
                ->paginate(20)
            : PrivateMessage::query()
                ->where('recipient_id', $user->id)
                ->where('recipient_deleted', false)
                ->with('sender.group')
                ->latest()
                ->paginate(20);

        $inboxCount = PrivateMessage::query()->where('recipient_id', $user->id)->where('recipient_deleted', false)->count();
        $sentCount = PrivateMessage::query()->where('sender_id', $user->id)->where('sender_deleted', false)->count();

        return view('pm.index', compact('messages', 'folder', 'inboxCount', 'sentCount'));
    }

    public function create(Request $request): View
    {
        $this->ensurePmEnabled();
        $user = Auth::user();
        if (! $user->canPermission('can_use_pm')) {
            abort(403);
        }

        $to = $request->string('to')->toString();
        $subject = $request->string('subject')->toString();
        $body = '';

        if ($request->filled('reply_to')) {
            $orig = PrivateMessage::query()->with('sender')->find($request->integer('reply_to'));
            if ($orig !== null && ! $orig->is_system && ($orig->recipient_id === $user->id || $orig->sender_id === $user->id)) {
                $to = $orig->sender->name;
                $subject = str_starts_with($orig->subject, 'RE:') ? $orig->subject : 'RE: '.$orig->subject;
                $body = '[quote='.$orig->sender->name.']'.$orig->body."[/quote]\n\n";
            }
        }

        return view('pm.create', compact('to', 'subject', 'body'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensurePmEnabled();
        $user = Auth::user();
        if (! $user->canPermission('can_use_pm')) {
            abort(403);
        }

        $validated = $request->validate([
            'recipient' => ['required', 'string', 'exists:users,name'],
            'subject' => ['required', 'string', 'min:2', 'max:180'],
            'body' => ['required', 'string', 'min:2'],
        ]);

        $recipient = User::query()->where('name', $validated['recipient'])->firstOrFail();

        $pm = PrivateMessage::create([
            'sender_id' => $user->id,
            'recipient_id' => $recipient->id,
            'subject' => $validated['subject'],
            'body' => $validated['body'],
            'is_read' => false,
        ]);

        UserNotification::notifyUser(
            $recipient,
            'pm',
            'Neue PN von '.$user->name,
            $validated['subject'],
            route('pm.show', $pm, false),
            $user
        );

        return redirect()->route('pm.index', ['folder' => 'sent'])->with('status', 'Private Nachricht wurde an '.$recipient->name.' gesendet.');
    }

    public function show(PrivateMessage $privateMessage): View
    {
        $this->ensurePmEnabled();
        $user = Auth::user();
        if ($privateMessage->recipient_id !== $user->id && $privateMessage->sender_id !== $user->id) {
            abort(403);
        }

        if ($privateMessage->recipient_id === $user->id && ! $privateMessage->is_read) {
            $privateMessage->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        $privateMessage->load(['sender.group', 'recipient.group']);

        return view('pm.show', compact('privateMessage'));
    }

    public function destroy(PrivateMessage $privateMessage): RedirectResponse
    {
        $this->ensurePmEnabled();
        $user = Auth::user();
        if ($privateMessage->recipient_id !== $user->id && $privateMessage->sender_id !== $user->id) {
            abort(403);
        }

        if ($privateMessage->recipient_id === $user->id) {
            $privateMessage->update(['recipient_deleted' => true]);
        }
        if ($privateMessage->sender_id === $user->id) {
            $privateMessage->update(['sender_deleted' => true]);
        }

        if ($privateMessage->recipient_deleted && $privateMessage->sender_deleted) {
            $privateMessage->delete();
        }

        return redirect()->route('pm.index')->with('status', 'Nachricht wurde gelöscht.');
    }
}
