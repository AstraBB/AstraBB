<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PrivateMessage;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserGroup;
use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class AcpMassPmController extends Controller
{
    public function index(): View
    {
        $groups = UserGroup::query()
            ->withCount(['users' => fn ($q) => $q->where('is_banned', false)->where('is_approved', true)])
            ->orderBy('sort_order')
            ->get();

        $totalActiveUsers = User::query()
            ->where('is_banned', false)
            ->where('is_approved', true)
            ->count();

        return view('acp.mass-pm', compact('groups', 'totalActiveUsers'));
    }

    public function send(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_mode' => ['required', 'in:all,groups'],
            'group_ids' => ['nullable', 'array'],
            'group_ids.*' => ['integer', 'exists:user_groups,id'],
            'sender_mode' => ['required', 'in:system,self'],
            'include_self' => ['nullable', 'boolean'],
            'channel' => ['required', 'in:pm,email,both'],
            'subject' => ['required', 'string', 'min:2', 'max:180'],
            'body' => ['required', 'string', 'min:2', 'max:10000'],
        ]);

        $sender = Auth::user();
        $includeSelf = $request->boolean('include_self');
        $isSystemSender = $validated['sender_mode'] === 'system';

        $query = User::query()
            ->where('is_banned', false)
            ->where('is_approved', true);

        if (! $includeSelf) {
            $query->where('id', '!=', $sender->id);
        }

        if ($validated['target_mode'] === 'groups') {
            $groupIds = array_map('intval', (array) ($validated['group_ids'] ?? []));
            if ($groupIds === []) {
                return back()->withErrors(['group_ids' => 'Bitte wähle mindestens eine Benutzergruppe aus.'])->withInput();
            }
            $query->whereIn('user_group_id', $groupIds);
        }

        $recipients = $query->get();
        if ($includeSelf && ! $recipients->contains('id', $sender->id)) {
            $recipients->push($sender);
        }

        if ($recipients->isEmpty()) {
            return back()->withErrors(['target_mode' => 'Keine passenden Empfänger gefunden.'])->withInput();
        }

        $channel = $validated['channel'];
        $sendPm = in_array($channel, ['pm', 'both'], true);
        $sendEmail = in_array($channel, ['email', 'both'], true);
        $boardTitle = (string) Setting::getValue('board_title', 'AstraBB 1.0.0');

        $pmCount = 0;
        $mailCount = 0;

        foreach ($recipients as $recipient) {
            if ($sendPm) {
                $pm = PrivateMessage::create([
                    'sender_id' => $sender->id,
                    'recipient_id' => $recipient->id,
                    'subject' => $validated['subject'],
                    'body' => $validated['body'],
                    'is_read' => false,
                    'is_system' => $isSystemSender,
                    'sender_deleted' => $isSystemSender,
                ]);

                UserNotification::notifyUser(
                    $recipient,
                    'pm',
                    $isSystemSender ? 'Systemnachricht: '.$boardTitle : 'Rundnachricht von '.$sender->name,
                    $validated['subject'],
                    route('pm.show', $pm, false),
                    $isSystemSender ? null : ($recipient->id === $sender->id ? null : $sender)
                );
                $pmCount++;
            }

            if ($sendEmail && filter_var($recipient->email, FILTER_VALIDATE_EMAIL)) {
                try {
                    Mail::raw(
                        "Hallo {$recipient->name},\n\n{$validated['body']}\n\n—\nGesendet über {$boardTitle}",
                        function ($message) use ($recipient, $validated, $boardTitle): void {
                            $message->to($recipient->email, $recipient->name)
                                ->subject('['.$boardTitle.'] '.$validated['subject']);
                        }
                    );
                    $mailCount++;
                } catch (\Throwable) {
                    // Continue delivering to remaining users even if mail transport fails locally
                }
            }
        }

        AuditLog::record(
            'admin',
            'mass_pm.send',
            ($isSystemSender ? 'System-Rundnachricht' : 'Massen-Nachricht').' „'.$validated['subject'].'“ versendet ('.$pmCount.' PN, '.$mailCount.' E-Mails).'
        );

        $parts = [];
        if ($sendPm) {
            $parts[] = $pmCount.' Private Nachrichten';
        }
        if ($sendEmail) {
            $parts[] = $mailCount.' E-Mails';
        }

        return redirect()->route('acp.mass-pm.index')
            ->with('status', 'Versand abgeschlossen: '.implode(' und ', $parts).' zugestellt.');
    }
}
