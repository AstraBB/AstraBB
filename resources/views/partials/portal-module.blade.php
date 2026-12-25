@php
    $iconMap = [
        'navigation' => 'user-plus',
        'poll' => 'sparkles',
        'stats' => 'star',
        'news' => 'megaphone',
        'recent_threads' => 'messages-square',
        'online' => 'globe',
        'top_posters' => 'flame',
        'birthdays' => 'coffee',
    ];
    $modIcon = $iconMap[$mod->key] ?? 'folder';
    $modTitle = ($mod->key === 'navigation' && $mod->title === 'Navigation')
        ? (auth()->check() ? 'Persönliche Übersicht' : 'Willkommen')
        : $mod->title;
@endphp

@if ($mod->key === 'news')
    <div class="space-y-4">
        @forelse ($newsThreads as $news)
            @php
                $firstPost = $news->posts->first();
                $newsAvatar = $news->user?->resolvedAvatarUrl();
            @endphp
            <article class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                <div class="px-5 py-3 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="text-[#00a6f4]">{!! \App\Support\BoardIcons::svg('megaphone', 'w-4 h-4') !!}</span>
                        <span class="ov1-mono text-[11px] font-semibold uppercase tracking-[0.06em] text-[#00a6f4]">
                            {{ $news->board?->title ?? 'News' }}
                        </span>
                    </div>
                    <span class="text-[12px] text-[#64748d] shrink-0">{!! \App\Support\HumanDate::html($news->created_at) !!}</span>
                </div>

                <div class="p-5 space-y-3">
                    <h2 class="text-[20px] sm:text-[22px] font-semibold tracking-[-0.02em] text-[#061b31] leading-snug">
                        <a href="{{ route('forum.thread', $news) }}" class="text-[#061b31] hover:text-[#00a6f4]">{{ $news->title }}</a>
                    </h2>

                    <div class="flex items-center gap-2.5 text-[13px] text-[#64748d]">
                        <a href="{{ route('members.show', $news->user) }}" class="shrink-0">
                            @if ($newsAvatar)
                                <img src="{{ $newsAvatar }}" alt="{{ $news->user->name }}" class="w-7 h-7 rounded-full object-cover border border-[#e5edf5]">
                            @else
                                <span class="w-7 h-7 rounded-full bg-[#00a6f4] text-white text-[11px] font-semibold flex items-center justify-center">{{ strtoupper(mb_substr($news->user->name, 0, 1)) }}</span>
                            @endif
                        </a>
                        <span>von <a href="{{ route('members.show', $news->user) }}" class="obb-role-text font-medium hover:underline" style="{{ $news->user->group?->roleCssVars() }}">{{ $news->user->name }}</a></span>
                        <span>·</span>
                        <span>{{ number_format($news->replies_count, 0, ',', '.') }} {{ $news->replies_count === 1 ? 'Kommentar' : 'Kommentare' }}</span>
                    </div>

                    @if ($firstPost)
                        @php
                            $newsExcerpt = \App\Support\BbCode::renderExcerpt(
                                $firstPost->body,
                                520,
                                (bool) $firstPost->parse_bbcode,
                                (bool) $firstPost->parse_smilies,
                                $firstPost->attachments,
                                false
                            );
                        @endphp
                        <div class="ov1-post-body text-[14.5px] text-[#273951] leading-[1.62] pt-1">
                            {!! $newsExcerpt['html'] !!}
                            @if ($newsExcerpt['truncated'])
                                <p class="mt-2.5 text-[12.5px] text-[#64748d] italic">Vorschau gekürzt – vollständigen Beitrag über „Weiterlesen“ öffnen.</p>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="px-5 py-3 bg-[#fcfdff] border-t border-dashed border-[#e5edf5] flex items-center justify-between text-[13px]">
                    <span class="text-[#64748d]">{{ number_format($news->views_count, 0, ',', '.') }} Aufrufe</span>
                    <a href="{{ route('forum.thread', $news) }}" class="font-semibold text-[#00a6f4] hover:text-[#0084d1]">Weiterlesen &amp; diskutieren ›</a>
                </div>
            </article>
        @empty
            <div class="rounded-[6px] bg-white border border-[#e5edf5] p-8 text-center text-[14px] text-[#64748d]">
                Aktuell gibt es noch keine Portal-News.
            </div>
        @endforelse
    </div>
@else
    <section class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
        <div class="px-4 py-3 bg-[#f8fafd] border-b border-[#e5edf5] flex items-center gap-2">
            <span class="text-[#00a6f4] shrink-0">{!! \App\Support\BoardIcons::svg($modIcon, 'w-4 h-4') !!}</span>
            <h3 class="text-[14px] font-semibold text-[#061b31] truncate">{{ $modTitle }}</h3>
        </div>

        <div class="p-4">
            @if ($mod->key === 'navigation')
                @auth
                    @php
                        $me = auth()->user();
                        $meAvatar = $me->resolvedAvatarUrl();
                        $pp = $portalPersonal ?? [
                            'unread_threads' => 0,
                            'unread_notifications' => 0,
                            'unread_pms' => 0,
                            'subscriptions' => 0,
                            'bookmarks' => 0,
                            'posts_count' => (int) $me->posts_count,
                        ];
                    @endphp
                    <div class="space-y-3">
                        <div class="flex items-center gap-3 pb-3 border-b border-dashed border-[#e5edf5]">
                            <a href="{{ route('members.show', $me) }}" class="shrink-0">
                                @if ($meAvatar)
                                    <img src="{{ $meAvatar }}" alt="{{ $me->name }}" class="w-10 h-10 rounded-full object-cover border border-[#e5edf5]">
                                @else
                                    <span class="w-10 h-10 rounded-full bg-[#00a6f4] text-white text-[14px] font-semibold flex items-center justify-center">{{ strtoupper(mb_substr($me->name, 0, 1)) }}</span>
                                @endif
                            </a>
                            <div class="min-w-0 flex-1">
                                <div class="text-[14px] font-semibold text-[#061b31] truncate">Hallo, {{ $me->name }}!</div>
                                @if ($me->group)
                                    <div class="text-[12px] text-[#64748d] truncate">{{ $me->group->resolvedSingularTitle() }}</div>
                                @endif
                            </div>
                        </div>

                        <ul class="space-y-1 text-[13px]">
                            <li>
                                <a href="{{ route('search.new') }}" class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-[4px] hover:bg-[#f8fafd] text-[#061b31] hover:text-[#00a6f4] font-medium transition-colors">
                                    <span>Ungelesene Themen</span>
                                    <span class="ov1-mono text-[11px] px-1.5 py-0.5 rounded-full {{ $pp['unread_threads'] > 0 ? 'bg-[#00a6f4] text-white' : 'bg-[#f1f5f9] text-[#64748d]' }}">{{ $pp['unread_threads'] }}</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('notifications.index') }}" class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-[4px] hover:bg-[#f8fafd] text-[#061b31] hover:text-[#00a6f4] font-medium transition-colors">
                                    <span>Benachrichtigungen</span>
                                    <span class="ov1-mono text-[11px] px-1.5 py-0.5 rounded-full {{ $pp['unread_notifications'] > 0 ? 'bg-[#ea2261] text-white' : 'bg-[#f1f5f9] text-[#64748d]' }}">{{ $pp['unread_notifications'] }}</span>
                                </a>
                            </li>
                            @if ($obbFeatures['pm'])
                                <li>
                                    <a href="{{ route('pm.index') }}" class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-[4px] hover:bg-[#f8fafd] text-[#061b31] hover:text-[#00a6f4] font-medium transition-colors">
                                        <span>Private Nachrichten</span>
                                        <span class="ov1-mono text-[11px] px-1.5 py-0.5 rounded-full {{ $pp['unread_pms'] > 0 ? 'bg-[#00a6f4] text-white' : 'bg-[#f1f5f9] text-[#64748d]' }}">{{ $pp['unread_pms'] }}</span>
                                    </a>
                                </li>
                            @endif
                            <li>
                                <a href="{{ route('ucp.index') }}" class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-[4px] hover:bg-[#f8fafd] text-[#061b31] hover:text-[#00a6f4] font-medium transition-colors">
                                    <span>Abonnierte Themen</span>
                                    <span class="ov1-mono text-[11px] px-1.5 py-0.5 rounded-full bg-[#f1f5f9] text-[#64748d]">{{ $pp['subscriptions'] }}</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('bookmarks.index') }}" class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-[4px] hover:bg-[#f8fafd] text-[#061b31] hover:text-[#00a6f4] font-medium transition-colors">
                                    <span>Lesezeichen</span>
                                    <span class="ov1-mono text-[11px] px-1.5 py-0.5 rounded-full bg-[#f1f5f9] text-[#64748d]">{{ $pp['bookmarks'] }}</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('search.index', ['author' => $me->name]) }}" class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-[4px] hover:bg-[#f8fafd] text-[#061b31] hover:text-[#00a6f4] font-medium transition-colors">
                                    <span>Eigene Beiträge</span>
                                    <span class="ov1-mono text-[11px] px-1.5 py-0.5 rounded-full bg-[#f1f5f9] text-[#64748d]">{{ number_format($pp['posts_count'], 0, ',', '.') }}</span>
                                </a>
                            </li>
                            <li id="obb-portal-drafts-row" class="hidden">
                                <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-[4px] bg-[#f8fafd] text-[#50617a] text-[12.5px]">
                                    <span>Gespeicherte Entwürfe</span>
                                    <span id="obb-portal-drafts-count" class="ov1-mono text-[11px] px-1.5 py-0.5 rounded-full bg-[#f0f9ff] text-[#00a6f4] font-semibold">0</span>
                                </div>
                            </li>
                        </ul>

                        <script>
                            (function () {
                                try {
                                    let drafts = 0;
                                    for (let i = 0; i < localStorage.length; i++) {
                                        const k = localStorage.key(i);
                                        if (k && k.startsWith('obb_draft_') && (localStorage.getItem(k) || '').trim() !== '') {
                                            drafts++;
                                        }
                                    }
                                    if (drafts > 0) {
                                        const row = document.getElementById('obb-portal-drafts-row');
                                        const cnt = document.getElementById('obb-portal-drafts-count');
                                        if (row && cnt) {
                                            cnt.textContent = String(drafts);
                                            row.classList.remove('hidden');
                                        }
                                    }
                                } catch (e) {}
                            })();
                        </script>
                    </div>
                @else
                    <div class="space-y-3">
                        <p class="text-[13px] text-[#50617a] leading-relaxed">
                            Willkommen in der Community! Melde dich an, um mitzudiskutieren, Themen zu abonnieren und private Nachrichten zu schreiben.
                        </p>
                        <div class="flex flex-col gap-2">
                            <a href="{{ route('login', ['redirect' => '/portal']) }}" class="ov1-btn-primary ov1-btn-sm w-full justify-center">Anmelden</a>
                            <a href="{{ route('register') }}" class="ov1-btn-secondary ov1-btn-sm w-full justify-center">Kostenlos registrieren</a>
                        </div>
                    </div>
                @endauth
            @elseif ($mod->key === 'poll')
                @if ($obbFeatures['polls'] && $activePoll)
                    @php $totalVotes = $activePoll->totalVotes(); @endphp
                    <div class="space-y-3">
                        <a href="{{ route('forum.thread', $activePoll->thread) }}" class="block text-[14px] font-semibold text-[#061b31] hover:text-[#00a6f4] leading-snug">
                            {{ $activePoll->question }}
                        </a>
                        <div class="space-y-2.5">
                            @foreach ($activePoll->options as $opt)
                                @php $pct = $totalVotes > 0 ? round(($opt->votes_count / $totalVotes) * 100, 1) : 0; @endphp
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between text-[12.5px]">
                                        <span class="text-[#273951] truncate pr-2">{{ $opt->label }}</span>
                                        <span class="ov1-mono text-[11.5px] text-[#64748d] shrink-0">{{ $pct }}%</span>
                                    </div>
                                    <div class="ov1-poll-track h-2 w-full rounded-full bg-[#edf2f7] overflow-hidden">
                                        <div class="h-full rounded-full ov1-gradient-bar" style="width: {{ $pct }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="pt-2 border-t border-dashed border-[#e5edf5] flex items-center justify-between text-[12px] text-[#64748d]">
                            <span>{{ $totalVotes }} Stimmen</span>
                            <a href="{{ route('forum.thread', $activePoll->thread) }}" class="text-[#00a6f4] font-medium hover:underline">Zur Umfrage ›</a>
                        </div>
                    </div>
                @else
                    <p class="text-[13px] text-[#64748d]">Derzeit ist keine Umfrage aktiv.</p>
                @endif
            @elseif ($mod->key === 'stats')
                <dl class="space-y-2 text-[13px]">
                    <div class="flex justify-between"><dt class="text-[#64748d]">Mitglieder</dt><dd class="ov1-mono font-semibold text-[#061b31]">{{ number_format($stats['users'], 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-[#64748d]">Themen</dt><dd class="ov1-mono font-semibold text-[#061b31]">{{ number_format($stats['threads'], 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-[#64748d]">Beiträge</dt><dd class="ov1-mono font-semibold text-[#061b31]">{{ number_format($stats['posts'], 0, ',', '.') }}</dd></div>
                    @if ($stats['newest_user'])
                        <div class="pt-2 border-t border-dashed border-[#e5edf5] flex justify-between gap-2">
                            <dt class="text-[#64748d]">Neuestes Mitglied</dt>
                            <dd><a href="{{ route('members.show', $stats['newest_user']) }}" class="font-medium text-[#00a6f4] hover:underline">{{ $stats['newest_user']->name }}</a></dd>
                        </div>
                    @endif
                </dl>
            @elseif ($mod->key === 'recent_threads')
                <div class="divide-y divide-[#edf2f7] -mx-4 -my-4">
                    @foreach ($latestThreads->take(8) as $lt)
                        <div class="px-4 py-3 hover:bg-[#f8fafd] transition-colors flex items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <a href="{{ $lt->lastPostUrl() }}" class="block text-[14px] font-medium text-[#061b31] hover:text-[#00a6f4] line-clamp-2 leading-snug">{{ $lt->title }}</a>
                                <div class="text-[12px] text-[#64748d] mt-0.5">
                                    {{ $lt->board?->title }} · von <strong class="font-medium text-[#50617a]">{{ $lt->lastPost?->user?->name ?? $lt->user->name }}</strong>
                                </div>
                            </div>
                            <span class="text-[12px] text-[#64748d] shrink-0">{!! \App\Support\HumanDate::html($lt->last_post_at ?? $lt->created_at) !!}</span>
                        </div>
                    @endforeach
                </div>
            @elseif ($mod->key === 'online')
                @php
                    $onlinePreviewLimit = 15;
                    $onlineOverflow = max(0, $onlineUsers->count() - $onlinePreviewLimit);
                @endphp
                <div class="space-y-2.5">
                    <div class="text-[13px] text-[#50617a]">
                        Aktuell sind <strong class="text-[#061b31]">{{ $onlineUsers->count() }}</strong> Mitglieder online:
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($onlineUsers->take($onlinePreviewLimit) as $ou)
                            <a href="{{ route('members.show', $ou) }}" class="obb-role-text inline-flex items-center gap-1.5 px-2 py-1 rounded-full bg-[#f8fafd] hover:bg-[#f0f9ff] border border-[#e5edf5] text-[12px] font-medium" style="{{ $ou->group?->roleCssVars() }}">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#00b261]"></span>
                                <span>{{ $ou->name }}</span>
                            </a>
                        @endforeach
                        @if ($onlineOverflow > 0)
                            <a href="{{ route('online') }}" class="inline-flex items-center px-2.5 py-1 rounded-full bg-[#f0f9ff] hover:bg-[#00a6f4] border border-[#dff2fe] text-[12px] font-medium text-[#00a6f4] hover:text-white transition-colors">
                                +{{ $onlineOverflow }} weitere
                            </a>
                        @endif
                    </div>
                </div>
            @elseif ($mod->key === 'top_posters')
                <div class="space-y-2.5">
                    @foreach ($topPosters as $idx => $tp)
                        @php $tpAv = $tp->resolvedAvatarUrl(); @endphp
                        <div class="flex items-center justify-between gap-2.5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-5 text-center ov1-mono text-[11px] font-semibold {{ $idx === 0 ? 'text-[#e8a30b]' : 'text-[#7d8ba4]' }}">#{{ $idx + 1 }}</span>
                                @if ($tpAv)
                                    <img src="{{ $tpAv }}" alt="{{ $tp->name }}" class="w-7 h-7 rounded-full object-cover border border-[#e5edf5] shrink-0">
                                @else
                                    <span class="w-7 h-7 rounded-full bg-[#00a6f4] text-white text-[10.5px] font-semibold flex items-center justify-center shrink-0">{{ strtoupper(mb_substr($tp->name, 0, 1)) }}</span>
                                @endif
                                <a href="{{ route('members.show', $tp) }}" class="obb-role-text text-[13.5px] font-medium hover:underline truncate" style="{{ $tp->group?->roleCssVars() }}">{{ $tp->name }}</a>
                            </div>
                            <span class="ov1-mono text-[12px] text-[#50617a] shrink-0">{{ number_format($tp->posts_count, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            @elseif ($mod->key === 'birthdays')
                @if (($todayBirthdays ?? collect())->isNotEmpty())
                    <ul class="space-y-2 text-[13px]">
                        @foreach ($todayBirthdays as $bdUser)
                            <li class="flex items-center justify-between gap-2">
                                <a href="{{ route('members.show', $bdUser) }}" class="font-medium text-[#061b31] hover:text-[#00a6f4]">🎂 {{ $bdUser->name }}</a>
                                <span class="ov1-mono text-[12px] text-[#64748d]">{{ $bdUser->birthday->age }} Jahre</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-[13px] text-[#64748d]">Heute hat kein Mitglied Geburtstag.</p>
                @endif
            @elseif ($mod->type === 'html')
                <div class="text-[13.5px] text-[#273951] leading-relaxed">{!! $mod->content !!}</div>
            @else
                <div class="text-[13.5px] text-[#273951] leading-relaxed">{!! \App\Support\BbCode::render((string) $mod->content) !!}</div>
            @endif
        </div>
    </section>
@endif
