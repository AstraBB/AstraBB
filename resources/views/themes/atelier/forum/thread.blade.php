@extends('layouts.astra')

@section('title', $thread->title.' – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    @php
        $postOffset = ($posts->currentPage() - 1) * $posts->perPage();
        $breadcrumbs = [];
        if ($thread->board->parent) {
            $breadcrumbs[] = [
                'label' => $thread->board->parent->title,
                'url' => $thread->board->parent->is_category ? null : route('forum.board', $thread->board->parent),
            ];
        }
        $breadcrumbs[] = ['label' => $thread->board->title, 'url' => route('forum.board', $thread->board)];
        $breadcrumbs[] = ['label' => \Illuminate\Support\Str::limit($thread->title, 54)];
    @endphp


    {{-- 1. Editorial Thread Masthead --}}
    <section class="px-1 pt-1 pb-2 space-y-3.5 ov1-page-header">
        <div class="flex flex-wrap items-center justify-between gap-2 text-[12.5px] text-[var(--at-muted)]">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 min-w-0">
                <a href="{{ route('forum.index') }}" class="hover:text-[var(--at-accent)] font-medium">Forenübersicht</a>
                @foreach ($breadcrumbs as $crumb)
                    <span class="opacity-45" aria-hidden="true">/</span>
                    @if (!empty($crumb['url']))
                        <a href="{{ $crumb['url'] }}" class="hover:text-[var(--at-accent)] font-medium">{{ $crumb['label'] }}</a>
                    @else
                        <span class="text-[var(--at-ink)] font-medium truncate">{{ $crumb['label'] }}</span>
                    @endif
                @endforeach
            </nav>

            <div class="flex flex-wrap items-center gap-3 text-[12.5px]">
                @if ($thread->last_post_id)
                    <a href="{{ $thread->lastPostUrl() }}" class="hover:text-[var(--at-accent)] font-medium">Letzter Beitrag</a>
                @endif
                <a href="{{ route('forum.thread.print', $thread) }}" target="_blank" class="hover:text-[var(--at-accent)]">Druckvorschau</a>
                @auth
                    <form method="POST" action="{{ route('forum.thread.subscribe', $thread) }}" class="inline">
                        @csrf
                        <button type="submit" class="text-[var(--at-accent)] hover:underline font-semibold bg-transparent border-0 p-0 cursor-pointer">
                            {{ $isSubscribed ? '★ Abonniert' : '☆ Abonnieren' }}
                        </button>
                    </form>
                @endauth
            </div>
        </div>

        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="min-w-0 space-y-1.5">
                @if (($obbFeatures['thread_prefixes'] && $thread->prefix) || $thread->is_closed)
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($obbFeatures['thread_prefixes'] && $thread->prefix)
                            <span class="obb-prefix-badge px-2 py-0.5 rounded-[4px] text-[11px] font-semibold">{{ $thread->prefix }}</span>
                        @endif
                        @if ($thread->is_closed)
                            <span class="px-2 py-0.5 rounded-[4px] at-mono text-[10px] font-semibold uppercase" style="background: var(--at-danger-soft); border: 1px solid var(--at-danger-border); color: var(--at-danger);">Geschlossen</span>
                        @endif
                    </div>
                @endif

                <h1 class="at-serif text-[26px] leading-[32px] sm:text-[34px] sm:leading-[40px] font-semibold tracking-[-0.025em] text-[var(--at-ink)]">
                    {{ $thread->title }}
                </h1>

                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[13px] text-[var(--at-muted)]">
                    <span>Von <a href="{{ route('members.show', $thread->user) }}" class="font-semibold text-[var(--at-ink)] hover:text-[var(--at-accent)]">{{ $thread->user->name }}</a></span>
                    <span>·</span>
                    <span>{!! \App\Support\HumanDate::html($thread->created_at) !!}</span>
                    <span>·</span>
                    <span class="at-mono text-[12px]">{{ number_format($thread->replies_count, 0, ',', '.') }} Antworten</span>
                    <span>·</span>
                    <span class="at-mono text-[12px]">{{ number_format($thread->views_count, 0, ',', '.') }} Aufrufe</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @auth
                    @if (auth()->user()->canModerate())
                        <details class="relative inline-block">
                            <summary class="ov1-btn-secondary ov1-btn-md list-none select-none">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                                <span>Moderieren</span>
                            </summary>
                            <div class="absolute right-0 mt-2 z-30 w-72 at-card p-4 space-y-3 text-[12.5px]" style="box-shadow: var(--at-shadow-md);">
                                <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-dashed border-[var(--at-rule)]">
                                    <span class="font-semibold text-[var(--at-ink)]">Themen-Moderation</span>
                                    <form method="POST" action="{{ route('mod.thread.close', $thread) }}">
                                        @csrf
                                        <button type="submit" class="ov1-btn-secondary ov1-btn-sm">{{ $thread->is_closed ? 'Öffnen' : 'Schließen' }}</button>
                                    </form>
                                </div>
                                @if ($allBoards->count() > 1)
                                    <form method="POST" action="{{ route('mod.thread.move', $thread) }}" class="space-y-1.5">
                                        @csrf
                                        <label class="block text-[11.5px] font-medium text-[var(--at-muted)]">In anderes Forum verschieben:</label>
                                        <div class="flex items-center gap-1.5">
                                            <select name="target_board_id" class="obb-input flex-1 min-w-0 !min-h-[32px] !h-[32px] !py-1 !text-[12px]">
                                                @foreach ($allBoards as $b)
                                                    <option value="{{ $b->id }}" @selected($b->id === $thread->board_id)>{{ $b->title }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="ov1-btn-primary ov1-btn-sm">OK</button>
                                        </div>
                                    </form>
                                @endif
                                <div class="pt-2 border-t border-dashed border-[var(--at-rule)] flex items-center justify-between gap-2">
                                    <span class="text-[11.5px] text-[var(--at-muted)]">In Papierkorb</span>
                                    <form method="POST" action="{{ route('mod.thread.destroy', $thread) }}" onsubmit="return confirm('Komplettes Thema in den Papierkorb verschieben?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="ov1-btn-danger-quiet ov1-btn-sm">Löschen</button>
                                    </form>
                                </div>
                            </div>
                        </details>
                    @endif

                    @if (! $thread->board->is_closed && auth()->user()->canPermission('can_start_thread'))
                        <a href="{{ route('forum.thread.create', $thread->board) }}" class="ov1-btn-secondary ov1-btn-md">Neues Thema</a>
                    @endif
                @endauth

                @if ((! $thread->is_closed && ! $thread->board->is_closed) || auth()->user()?->canModerate())
                    @auth
                        <a href="#quick-reply" class="ov1-btn-primary ov1-btn-md">Antworten</a>
                    @else
                        <a href="{{ route('login', ['redirect' => request()->fullUrl().'#quick-reply']) }}" class="ov1-btn-primary ov1-btn-md">Anmelden zum Antworten</a>
                    @endauth
                @endif
            </div>
        </div>
    </section>

    {{-- 2. Poll Card (if present) --}}
    @if ($obbFeatures['polls'] && $thread->poll)
        @php
            $poll = $thread->poll;
            $totalVotes = $poll->totalVotes();
            $canVote = auth()->check() && auth()->user()->canPermission('can_vote_polls') && ! $userHasVoted && ! $poll->isClosed();
        @endphp
        <section class="at-card overflow-hidden">
            <div class="px-5 py-3.5 bg-[var(--at-surface-alt)] border-b border-[var(--at-rule)] flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="at-mono text-[10px] font-semibold uppercase tracking-[0.1em] px-2 py-0.5 rounded-[4px]" style="background: var(--at-ochre-soft); color: var(--at-ochre);">Umfrage</span>
                    <h2 class="at-serif text-[17px] font-semibold text-[var(--at-ink)] truncate">{{ $poll->question }}</h2>
                </div>
                <span class="at-mono text-[12px] text-[var(--at-muted)] shrink-0">{{ $totalVotes }} {{ $totalVotes === 1 ? 'Stimme' : 'Stimmen' }}</span>
            </div>
            <div class="p-5">
                @if ($canVote)
                    <form method="POST" action="{{ route('forum.poll.vote', $poll) }}" class="space-y-2.5">
                        @csrf
                        @foreach ($poll->options as $opt)
                            <label class="flex items-center gap-2.5 p-3 rounded-[8px] border border-[var(--at-rule)] hover:border-[var(--at-accent)] cursor-pointer transition-colors">
                                <input type="{{ $poll->is_multiple ? 'checkbox' : 'radio' }}" name="{{ $poll->is_multiple ? 'option_ids[]' : 'option_id' }}" value="{{ $opt->id }}">
                                <span class="text-[14px] text-[var(--at-ink)]">{{ $opt->label }}</span>
                            </label>
                        @endforeach
                        <button type="submit" class="ov1-btn-primary ov1-btn-sm mt-2">Abstimmen</button>
                    </form>
                @else
                    <div class="space-y-3">
                        @foreach ($poll->options as $opt)
                            @php $pct = $totalVotes > 0 ? round(($opt->votes_count / $totalVotes) * 100) : 0; @endphp
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-[13.5px]">
                                    <span class="font-medium text-[var(--at-ink)]">{{ $opt->label }}</span>
                                    <span class="at-mono text-[12px] text-[var(--at-muted)]">{{ $opt->votes_count }} ({{ $pct }} %)</span>
                                </div>
                                <div class="ov1-poll-track h-2 rounded-full bg-[var(--at-surface-alt)] overflow-hidden">
                                    <div class="ov1-gradient-bar h-full rounded-full" style="width: {{ max($pct, $opt->votes_count > 0 ? 2 : 0) }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    @if ($posts->hasPages())
        <div>{{ $posts->links('partials.origin-pagination') }}</div>
    @endif

    {{-- 3. Editorial Article Post Stream --}}
    <div class="space-y-5">
        @foreach ($posts as $idx => $post)
            @php
                $postNumber = $postOffset + $idx + 1;
                $author = $post->user;
                $avatarUrl = $author?->resolvedAvatarUrl();
                $rank = $author?->resolvedRank();
                $isTeamRole = $author?->group && ($author->is_admin || $author->group->is_team || $author->group->can_access_acp || $author->group->can_moderate);
                $isIgnoredAuthor = isset($ignoredUserIds[$post->user_id]);
                $canEdit = auth()->check() && (auth()->user()->canModerate() || (auth()->id() === $post->user_id && auth()->user()->canPermission('can_edit_own_posts')));
                $userThanked = auth()->check() && $post->thanks->contains('user_id', auth()->id());
            @endphp

            <article id="post-{{ $post->id }}" class="at-card overflow-hidden">
                {{-- Post Top Bar --}}
                <header class="px-5 py-2.5 bg-[var(--at-surface-alt)] border-b border-[var(--at-rule)] flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 text-[12.5px] text-[var(--at-muted)]">
                        <a href="{{ $post->permalinkUrl() }}" class="at-mono text-[11.5px] font-semibold px-2 py-0.5 rounded-[5px] bg-[var(--at-surface)] border border-[var(--at-rule)] text-[var(--at-accent)]">
                            #{{ $postNumber }}
                        </a>
                        <span>{!! \App\Support\HumanDate::html($post->created_at) !!}</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        @auth
                            <form method="POST" action="{{ route('forum.post.bookmark', $post) }}" class="inline">
                                @csrf
                                <button type="submit" class="ov1-btn-secondary ov1-btn-sm !px-2.5" title="Beitrag als Lesezeichen speichern" aria-label="Lesezeichen für Beitrag #{{ $postNumber }}">
                                    {{ in_array($post->id, $bookmarkedPostIds ?? [], true) ? '★' : '☆' }}
                                </button>
                            </form>
                            @if ((! $thread->is_closed && ! $thread->board->is_closed) || auth()->user()->canModerate())
                                <button
                                    type="button"
                                    onclick="window.ov1QuoteSingle(@js($author->name), @js($post->body), {{ $postNumber }})"
                                    class="ov1-btn-secondary ov1-btn-sm"
                                >Zitat</button>
                            @endif
                            @if ($canEdit)
                                <a href="{{ route('forum.post.edit', $post) }}" class="ov1-btn-secondary ov1-btn-sm">Bearbeiten</a>
                            @endif
                        @else
                            @if (! $thread->is_closed && ! $thread->board->is_closed)
                                @php
                                    $guestReplyRedirect = route('forum.thread', array_filter(['thread' => $thread, 'page' => $posts->currentPage() > 1 ? $posts->currentPage() : null]), false).'#quick-reply';
                                    $guestQuoteRedirect = route('forum.thread', array_filter(['thread' => $thread, 'page' => $posts->currentPage() > 1 ? $posts->currentPage() : null, 'quote_post' => $post->id]), false).'#quick-reply';
                                @endphp
                                <a href="{{ route('login', ['redirect' => $guestReplyRedirect]) }}" class="ov1-btn-secondary ov1-btn-sm">Zum Antworten anmelden</a>
                                <a href="{{ route('login', ['redirect' => $guestQuoteRedirect]) }}" class="ov1-btn-secondary ov1-btn-sm">Zum Zitieren anmelden</a>
                            @endif
                        @endauth
                    </div>
                </header>

                {{-- Post Main Split: Author Sidebar + Editorial Prose --}}
                <div class="grid grid-cols-1 md:grid-cols-[224px_minmax(0,1fr)]">
                    {{-- Left Author Column --}}
                    <aside class="p-5 bg-[var(--at-surface-alt)]/55 border-b md:border-b-0 md:border-r border-[var(--at-rule)] flex md:flex-col items-center md:items-center gap-4 md:gap-2.5 md:text-center">
                        <a href="{{ route('members.show', $author) }}" class="shrink-0">
                            @if ($avatarUrl)
                                <img src="{{ $avatarUrl }}" alt="{{ $author->name }}" class="w-16 h-16 md:w-[104px] md:h-[104px] rounded-[14px] object-cover border border-[var(--at-rule-strong)]">
                            @else
                                <span class="w-16 h-16 md:w-[104px] md:h-[104px] rounded-[14px] bg-[var(--at-colophon-bg)] text-[#FCFBF8] text-[26px] at-serif font-semibold flex items-center justify-center">
                                    {{ strtoupper(mb_substr($author->name, 0, 1)) }}
                                </span>
                            @endif
                        </a>

                        <div class="min-w-0 md:w-full space-y-1">
                            <div class="flex items-center md:justify-center gap-1.5">
                                @if ($obbFeatures['online_list'] && $author->isOnline())
                                    <span class="w-2 h-2 rounded-full shrink-0" style="background: var(--at-pine);" title="Online"></span>
                                @endif
                                <a href="{{ route('members.show', $author) }}" class="obb-role-text text-[15.5px] font-bold truncate hover:underline" style="{{ $author->group?->roleCssVars() ?? '' }}">
                                    {{ $author->name }}
                                </a>
                            </div>

                            @if ($isTeamRole)
                                <div>
                                    <span class="obb-role-badge inline-block px-2 py-0.5 rounded-[5px] at-mono text-[10px] font-semibold" style="{{ $author->group->roleCssVars() }}">
                                        {{ $author->group->resolvedSingularTitle() }}
                                    </span>
                                </div>
                            @elseif ($rank)
                                <div class="text-[12px] text-[var(--at-muted)] inline-flex items-center gap-1.5">
                                    <span>{{ $author->custom_title ?: $rank['title'] }}</span>
                                    <span style="color: var(--at-ochre);">@for ($s = 0; $s < $rank['stars']; $s++)&#9733;@endfor</span>
                                </div>
                            @endif

                            <dl class="hidden md:block pt-3 mt-2 border-t border-dashed border-[var(--at-rule)] space-y-1 text-[12px] text-left">
                                <div class="flex justify-between gap-2">
                                    <dt class="text-[var(--at-muted)]">Dabei seit</dt>
                                    <dd class="at-mono text-[var(--at-ink-soft)]">{{ $author->created_at->format('d.m.Y') }}</dd>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <dt class="text-[var(--at-muted)]">Beiträge</dt>
                                    <dd class="at-mono font-semibold text-[var(--at-ink)]">{{ number_format($author->posts_count, 0, ',', '.') }}</dd>
                                </div>
                                @if ($author->location)
                                    <div class="flex justify-between gap-2">
                                        <dt class="text-[var(--at-muted)]">Herkunft</dt>
                                        <dd class="text-[var(--at-ink-soft)] truncate">{{ $author->location }}</dd>
                                    </div>
                                @endif
                            </dl>
                        </div>
                    </aside>

                    {{-- Right Prose Body + Signature + Bedankomat --}}
                    <div class="p-5 sm:p-7 flex flex-col justify-between min-w-0">
                        <div class="space-y-4">
                            @if ($isIgnoredAuthor)
                                <details class="rounded-[8px] border border-[var(--at-rule)] bg-[var(--at-surface-alt)] p-3 text-[13px] text-[var(--at-muted)]">
                                    <summary class="cursor-pointer font-medium">Beitrag von {{ $author->name }} (ignoriert) — trotzdem anzeigen</summary>
                                    <div class="ov1-post-body mt-3 text-[15.5px] leading-[1.75] text-[var(--at-ink)]">
                                        {!! \App\Support\BbCode::render($post->body, (bool) $post->parse_bbcode, (bool) $post->parse_smilies) !!}
                                    </div>
                                </details>
                            @else
                                <div class="ov1-post-body text-[15.5px] leading-[1.75] text-[var(--at-ink)]">
                                    {!! \App\Support\BbCode::render($post->body, (bool) $post->parse_bbcode, (bool) $post->parse_smilies) !!}
                                </div>
                            @endif

                            @if ($post->attachments->isNotEmpty())
                                <div class="pt-3 border-t border-dashed border-[var(--at-rule)] flex flex-wrap gap-3">
                                    @foreach ($post->attachments as $att)
                                        @if ($att->isImage())
                                            <a href="{{ route('attachments.download', $att) }}" target="_blank" class="block rounded-[8px] overflow-hidden border border-[var(--at-rule)] hover:border-[var(--at-accent)]">
                                                <img src="{{ $att->previewUrl() }}" alt="{{ $att->original_name }}" class="max-h-48 object-cover">
                                            </a>
                                        @else
                                            <a href="{{ route('attachments.download', $att) }}" class="px-3 py-2 rounded-[7px] border border-[var(--at-rule)] bg-[var(--at-surface-alt)] text-[12.5px] font-medium hover:border-[var(--at-accent)]">
                                                📎 {{ $att->original_name }} ({{ $att->humanSize() }})
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            @endif

                            @if ($post->edited_at)
                                <div class="text-[12px] italic text-[var(--at-faint)]">
                                    Zuletzt bearbeitet {!! \App\Support\HumanDate::html($post->edited_at) !!}@if ($post->edit_reason) — {{ $post->edit_reason }}@endif
                                </div>
                            @endif
                        </div>

                        {{-- Bottom Stack: Signature + Bedankomat --}}
                        @php
                            $hasSignature = $post->show_signature && $author->signature;
                            $hasThanks = $obbFeatures['thanks'] && $post->thanks->isNotEmpty();
                        @endphp
                        @if ($hasSignature || $hasThanks)
                            <div class="mt-6 space-y-3">
                                @if ($hasSignature)
                                    <div class="pt-3 border-t border-dashed border-[var(--at-rule)] text-[12.5px] text-[var(--at-muted)]">
                                        {!! \App\Support\BbCode::render($author->signature) !!}
                                    </div>
                                @endif
                                @if ($hasThanks)
                                    @php $thanksCount = $post->thanks->count(); @endphp
                                    <div class="pt-2.5 border-t border-dashed border-[var(--at-rule)]">
                                        <button
                                            type="button"
                                            onclick="document.getElementById('thanks-list-{{ $post->id }}').classList.toggle('hidden')"
                                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-[var(--at-surface-alt)] hover:bg-[var(--at-accent-soft)] border border-[var(--at-rule)] hover:border-[var(--at-accent-border)] text-[12.5px] text-[var(--at-muted)] cursor-pointer transition-colors"
                                        >
                                            <span>👍 <strong class="font-semibold text-[var(--at-ink)]">{{ $thanksCount }} {{ $thanksCount === 1 ? 'Mitglied bedankt' : 'Mitglieder bedanken' }}</strong> sich bei {{ $author->name }}</span>
                                        </button>
                                        <div id="thanks-list-{{ $post->id }}" class="hidden mt-2 px-3.5 py-2 rounded-[7px] bg-[var(--at-surface-alt)] border border-[var(--at-rule)] text-[12.5px]">
                                            @foreach ($post->thanks as $th)
                                                <a href="{{ route('members.show', $th->user) }}" class="obb-role-text font-medium hover:underline" style="{{ $th->user?->group?->roleCssVars() ?? '' }}">{{ $th->user->name }}</a>@if (! $loop->last), @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Post Footer --}}
                <footer class="px-5 py-2.5 bg-[var(--at-surface-alt)]/75 border-t border-[var(--at-rule)] flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <a href="{{ route('members.show', $author) }}" class="ov1-btn-secondary ov1-btn-sm !min-h-[28px] !py-0.5 !px-2.5 !text-[12px]">Profil</a>
                        @auth
                            @if ($obbFeatures['pm'])
                                <a href="{{ route('pm.create', ['to' => $author->name]) }}" class="ov1-btn-secondary ov1-btn-sm !min-h-[28px] !py-0.5 !px-2.5 !text-[12px]">PN</a>
                            @endif
                        @endauth
                        <a href="{{ route('search.index', ['author' => $author->name]) }}" class="ov1-btn-secondary ov1-btn-sm !min-h-[28px] !py-0.5 !px-2.5 !text-[12px]">Beiträge</a>
                    </div>

                    <div class="flex items-center gap-1.5">
                        @if ($obbFeatures['thanks'] && auth()->check() && $post->user_id !== auth()->id())
                            <form method="POST" action="{{ route('forum.post.thanks', $post) }}" class="inline">
                                @csrf
                                <button type="submit" class="ov1-btn-secondary ov1-btn-sm !min-h-[28px] !py-0.5 !px-2.5 !text-[12px]">
                                    👍 {{ $userThanked ? 'Bedankt' : 'Bedanken' }}@if ($post->thanks->isNotEmpty()) ({{ $post->thanks->count() }})@endif
                                </button>
                            </form>
                        @endif
                        <button type="button" onclick="window.scrollTo({ top: 0, behavior: 'smooth' })" class="ov1-btn-secondary ov1-btn-sm !min-h-[28px] !w-7 !p-0" title="Nach oben" aria-label="Nach oben">↑</button>
                    </div>
                </footer>
            </article>
        @endforeach
    </div>

    @if ($posts->hasPages())
        <div>{{ $posts->links('partials.origin-pagination') }}</div>
    @endif

    {{-- 4. Studio Quick Reply Composer --}}
    @if ((! $thread->is_closed && ! $thread->board->is_closed) || auth()->user()?->canModerate())
        <section id="quick-reply" class="at-card overflow-hidden">
            @auth
                <div class="px-5 py-3.5 bg-[var(--at-surface-alt)] border-b border-[var(--at-rule)]">
                    <h2 class="at-serif text-[18px] font-semibold text-[var(--at-ink)]">Schnellantwort</h2>
                </div>
                <form method="POST" action="{{ route('forum.post.store', $thread) }}" enctype="multipart/form-data" class="p-5 space-y-4">
                    @csrf
                    <div id="ov1-quote-status" class="hidden px-3.5 py-2 rounded-[7px] bg-[var(--at-accent-soft)] border border-[var(--at-accent-border)] text-[12.5px] text-[var(--at-accent)] flex items-center justify-between gap-2">
                        <span id="ov1-quote-status-text"></span>
                        <button type="button" onclick="document.getElementById('ov1-quote-status').classList.add('hidden')" class="bg-transparent border-0 p-0 cursor-pointer text-[12px]">✕</button>
                    </div>

                    <div>
                        @include('partials.bbcode-toolbar', ['textareaId' => 'reply-body'])
                        <textarea id="reply-body" name="body" rows="6" required placeholder="Schreibe deine Antwort…" class="obb-input w-full text-[15px] leading-relaxed">{{ old('body') }}</textarea>
                        @include('partials.editor-enhancements', [
                            'textareaId' => 'reply-body',
                            'draftKey' => 'obb_draft_thread_'.$thread->id,
                        ])
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="ov1-btn-primary ov1-btn-md">Antwort absenden</button>
                    </div>
                </form>
            @else
                <div class="p-6 text-center flex flex-col sm:flex-row items-center justify-center gap-3 text-[14px] text-[var(--at-muted)]">
                    <span>Du möchtest mitdiskutieren?</span>
                    <a href="{{ route('login', ['redirect' => request()->fullUrl().'#quick-reply']) }}" class="ov1-btn-primary ov1-btn-sm">Anmelden zum Antworten</a>
                </div>
            @endauth
        </section>
    @endif

    <script>
        window.ov1QuoteSingle = function(author, body, postNumber) {
            var ta = document.getElementById('reply-body');
            if (!ta) return;
            var quoteText = '[quote=' + author + ']' + body + '[/quote]\n';
            ta.value = ta.value.trim() !== '' ? ta.value.replace(/\s+$/, '') + '\n\n' + quoteText : quoteText;
            ta.dispatchEvent(new Event('input'));
            ta.focus();
            ta.scrollIntoView({ behavior: 'smooth', block: 'center' });
            var box = document.getElementById('ov1-quote-status');
            var txt = document.getElementById('ov1-quote-status-text');
            if (box && txt) {
                txt.textContent = 'Zitat aus Beitrag #' + postNumber + ' (' + author + ') eingefügt.';
                box.classList.remove('hidden');
            }
        };
    </script>
@endsection
