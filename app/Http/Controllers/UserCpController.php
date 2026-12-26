<?php

namespace App\Http\Controllers;

use App\Models\CustomProfileField;
use App\Models\Setting;
use App\Models\Style;
use App\Models\ThreadSubscription;
use App\Models\User;
use App\Models\UserRelation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class UserCpController extends Controller
{
    public function index(): View
    {
        $user = Auth::user()->load('group', 'style');
        $styles = Style::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get();
        $subscriptions = ThreadSubscription::query()
            ->where('user_id', $user->id)
            ->with(['thread.board', 'thread.lastPost.user'])
            ->latest()
            ->get();

        $buddies = UserRelation::query()
            ->where('user_id', $user->id)
            ->where('type', 'buddy')
            ->with('targetUser.group')
            ->get();

        $ignored = UserRelation::query()
            ->where('user_id', $user->id)
            ->where('type', 'ignore')
            ->with('targetUser.group')
            ->get();

        $customFields = Schema::hasTable('custom_profile_fields')
            ? CustomProfileField::query()->where('is_active', true)->orderBy('sort_order')->get()
            : collect();

        $currentSessionId = request()->session()->getId();
        $sessionDriver = (string) config('session.driver', 'file');
        $activeSessions = ($sessionDriver === 'database' && Schema::hasTable('sessions'))
            ? \Illuminate\Support\Facades\DB::table('sessions')
                ->where('user_id', $user->id)
                ->orderByDesc('last_activity')
                ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            : collect();

        $allowedTabs = ['profil', 'avatar', 'signatur', 'konto', 'kontakte', 'abonnements'];
        $requestedTab = (string) request()->query('tab', 'profil');
        $activeTab = in_array($requestedTab, $allowedTabs, true) ? $requestedTab : 'profil';

        return view('ucp.index', compact(
            'user',
            'styles',
            'subscriptions',
            'buddies',
            'ignored',
            'customFields',
            'activeSessions',
            'currentSessionId',
            'sessionDriver',
            'activeTab'
        ));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $section = (string) $request->input('ucp_section', 'all');

        // Independent partial save for Signature tab (never wipes profile fields)
        if ($section === 'signatur') {
            $validated = $request->validate([
                'signature' => ['nullable', 'string', 'max:1500'],
            ]);

            $user->update([
                'signature' => ($validated['signature'] ?? null) ?: null,
            ]);

            return redirect()->route('ucp.index', ['tab' => 'signatur'])
                ->with('status', 'Deine Signatur wurde gespeichert.');
        }

        $validated = $request->validate([
            'custom_title' => ['nullable', 'string', 'max:64'],
            'location' => ['nullable', 'string', 'max:100'],
            'homepage' => ['nullable', 'url', 'max:255'],
            'icq' => ['nullable', 'string', 'max:32'],
            'messenger' => ['nullable', 'string', 'max:100'],
            'birthday' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:m,f,d'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'signature' => ['nullable', 'string', 'max:1500'],
            'show_email' => ['nullable', 'boolean'],
            'guestbook_enabled' => ['nullable', 'boolean'],
            'style_id' => ['nullable', 'integer', 'exists:styles,id'],
            'custom_fields' => ['nullable', 'array'],
        ]);

        // Preserve existing custom_fields (including inactive / non-rendered fields)
        // and only update or explicitly clear currently active fields present in the form.
        $customValues = is_array($user->custom_fields) ? $user->custom_fields : [];
        if (Schema::hasTable('custom_profile_fields')) {
            $activeFields = CustomProfileField::query()->where('is_active', true)->get();
            if ($activeFields->isNotEmpty() && ($request->has('custom_fields') || $section === 'profil' || $section === 'all')) {
                $rawCustom = (array) $request->input('custom_fields', []);
                foreach ($activeFields as $cf) {
                    if ($section === 'profil' && ! array_key_exists($cf->slug, $rawCustom) && ! $request->has('custom_fields')) {
                        continue;
                    }
                    $val = trim((string) ($rawCustom[$cf->slug] ?? ''));
                    if ($val !== '') {
                        $customValues[$cf->slug] = mb_substr($val, 0, 500);
                    } else {
                        unset($customValues[$cf->slug]);
                    }
                }
            }
        }

        $payload = [
            'custom_title' => $request->exists('custom_title') ? (($validated['custom_title'] ?? null) ?: null) : $user->custom_title,
            'location' => $request->exists('location') ? (($validated['location'] ?? null) ?: null) : $user->location,
            'homepage' => $request->exists('homepage') ? (($validated['homepage'] ?? null) ?: null) : $user->homepage,
            // Preserve legacy contact fields unless explicitly submitted by the form
            'icq' => $request->exists('icq') ? (($validated['icq'] ?? null) ?: null) : $user->icq,
            'messenger' => $request->exists('messenger') ? (($validated['messenger'] ?? null) ?: null) : $user->messenger,
            // Preserve birthday when birthdays module is disabled or input not rendered
            'birthday' => (Setting::featureEnabled('feature_birthdays') && $request->exists('birthday'))
                ? (($validated['birthday'] ?? null) ?: null)
                : $user->birthday,
            'gender' => $request->exists('gender') ? (($validated['gender'] ?? null) ?: null) : $user->gender,
            'bio' => $request->exists('bio') ? (($validated['bio'] ?? null) ?: null) : $user->bio,
            'show_email' => $request->boolean('show_email'),
            'guestbook_enabled' => $request->boolean('guestbook_enabled'),
            'style_id' => $request->exists('style_id') ? (($validated['style_id'] ?? null) ?: null) : $user->style_id,
            'custom_fields' => $customValues,
        ];

        // Preserve signature untouched when saving the dedicated Profile tab
        if ($section !== 'profil' || $request->exists('signature')) {
            $payload['signature'] = ($validated['signature'] ?? null) ?: null;
        }

        $user->update($payload);

        if (! empty($validated['style_id'])) {
            session(['obb_style_id' => (int) $validated['style_id']]);
        } else {
            session()->forget('obb_style_id');
        }

        return redirect()->route('ucp.index', ['tab' => 'profil'])->with('status', 'Dein Profil wurde gespeichert.');
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($request->boolean('remove_avatar')) {
            $user->update(['avatar_url' => null]);

            return back()->with('status', 'Avatar wurde entfernt.');
        }

        if ($request->boolean('remove_banner')) {
            $user->update(['banner_url' => null]);

            return back()->with('status', 'Profilbanner wurde entfernt.');
        }

        $validated = $request->validate([
            'avatar_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
            'avatar_url' => ['nullable', 'url', 'max:255'],
            'banner_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
            'banner_url' => ['nullable', 'url', 'max:255'],
        ]);

        if ($request->hasFile('avatar_file')) {
            $path = $request->file('avatar_file')->store('avatars', 'public');
            $user->update(['avatar_url' => route('avatars.show', ['filename' => basename($path)], false)]);
        } elseif (! empty($validated['avatar_url'])) {
            $user->update(['avatar_url' => $validated['avatar_url']]);
        }

        if ($request->hasFile('banner_file')) {
            $path = $request->file('banner_file')->store('avatars', 'public');
            $user->update(['banner_url' => route('avatars.show', ['filename' => basename($path)], false)]);
        } elseif (! empty($validated['banner_url'])) {
            $user->update(['banner_url' => $validated['banner_url']]);
        }

        return back()->with('status', 'Avatar / Profilbanner wurde aktualisiert.');
    }

    public function updateAccount(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'current_password' => ['nullable', 'string'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $updates = ['email' => $validated['email']];

        if (! empty($validated['password'])) {
            if (! Hash::check((string) ($validated['current_password'] ?? ''), $user->password)) {
                return back()->withErrors(['current_password' => 'Aktuelles Passwort ist nicht korrekt.']);
            }
            $updates['password'] = Hash::make($validated['password']);
        }

        $user->update($updates);

        return back()->with('status', 'Kontodaten wurden aktualisiert.');
    }

    public function addRelation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'exists:users,name'],
            'type' => ['required', 'in:buddy,ignore'],
        ]);

        $target = User::query()->where('name', $validated['username'])->firstOrFail();
        if ($target->id === Auth::id()) {
            return back()->withErrors(['username' => 'Du kannst dich nicht selbst hinzufügen.']);
        }

        UserRelation::query()->firstOrCreate([
            'user_id' => Auth::id(),
            'target_user_id' => $target->id,
            'type' => $validated['type'],
        ]);

        $label = $validated['type'] === 'buddy' ? 'Buddy-Liste' : 'Ignorier-Liste';

        return back()->with('status', $target->name.' wurde zur '.$label.' hinzugefügt.');
    }

    public function removeRelation(UserRelation $relation): RedirectResponse
    {
        if ($relation->user_id !== Auth::id()) {
            abort(403);
        }

        $relation->delete();

        return back()->with('status', 'Eintrag wurde entfernt.');
    }
}
