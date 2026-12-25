@extends('layouts.astra')

@section('title', 'Forensuche – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        title="Erweiterte Forensuche"
        subtitle="Durchsuche Beiträge, Themen, Autoren und Foren gezielt mit Filtern."
    />

    <div class="space-y-5">
        <form method="GET" action="{{ route('search.index') }}" class="rounded-[6px] bg-white border border-[#e5edf5] p-5 sm:p-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="search-q" class="block text-[13px] font-medium text-[#061b31] mb-1.5">Suchbegriff</label>
                    <input id="search-q" type="text" name="q" value="{{ $q }}" placeholder="Stichwort oder Phrase…" class="w-full h-[38px] px-3.5 rounded-[5px] border border-[#7d8ca3] bg-white text-[14px] text-[#061b31] focus:outline-none focus:border-[#00a6f4]">
                </div>
                <div>
                    <label for="search-author" class="block text-[13px] font-medium text-[#061b31] mb-1.5">Autor (Benutzername)</label>
                    <input id="search-author" type="text" name="author" value="{{ $author }}" placeholder="z. B. Phil" class="w-full h-[38px] px-3.5 rounded-[5px] border border-[#7d8ca3] bg-white text-[14px] text-[#061b31] focus:outline-none focus:border-[#00a6f4]">
                </div>
                <div>
                    <label for="search-board" class="block text-[13px] font-medium text-[#061b31] mb-1.5">Forum</label>
                    <select id="search-board" name="board_id" class="w-full h-[38px] px-3 rounded-[5px] border border-[#7d8ca3] bg-white text-[14px] text-[#061b31] focus:outline-none focus:border-[#00a6f4]">
                        <option value="0">Alle Foren durchsuchen</option>
                        @foreach ($boards as $b)
                            <option value="{{ $b->id }}" @selected($boardId === $b->id)>{{ $b->title }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-dashed border-[#e5edf5]">
                <div>
                    <label for="search-time" class="block text-[13px] font-medium text-[#061b31] mb-1.5">Zeitraum</label>
                    <select id="search-time" name="timeframe" class="w-full h-[38px] px-3 rounded-[5px] border border-[#d4dee9] bg-white text-[13.5px] text-[#061b31]">
                        <option value="">Beliebiger Zeitraum</option>
                        <option value="24h" @selected(($timeframe ?? '') === '24h')>Letzte 24 Stunden</option>
                        <option value="7d" @selected(($timeframe ?? '') === '7d')>Letzte 7 Tage</option>
                        <option value="30d" @selected(($timeframe ?? '') === '30d')>Letzte 30 Tage</option>
                        <option value="365d" @selected(($timeframe ?? '') === '365d')>Letztes Jahr</option>
                    </select>
                </div>
                <div>
                    <label for="search-min-replies" class="block text-[13px] font-medium text-[#061b31] mb-1.5">Mindestanzahl Antworten</label>
                    <input id="search-min-replies" type="number" min="0" name="min_replies" value="{{ $minReplies ?? 0 }}" class="w-full h-[38px] px-3 rounded-[5px] border border-[#d4dee9] bg-white text-[13.5px] text-[#061b31]">
                </div>
                <div>
                    <label for="search-sort" class="block text-[13px] font-medium text-[#061b31] mb-1.5">Sortierung</label>
                    <select id="search-sort" name="sort" class="w-full h-[38px] px-3 rounded-[5px] border border-[#d4dee9] bg-white text-[13.5px] text-[#061b31]">
                        <option value="newest" @selected(($sort ?? 'newest') === 'newest')>Neueste zuerst</option>
                        <option value="oldest" @selected(($sort ?? '') === 'oldest')>Älteste zuerst</option>
                        <option value="replies" @selected(($sort ?? '') === 'replies')>Meiste Antworten</option>
                        <option value="views" @selected(($sort ?? '') === 'views')>Meiste Aufrufe</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-4 text-[13.5px] text-[#50617a]">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="title_only" value="1" @checked($titleOnly ?? false) class="rounded border-[#d4dee9] text-[#00a6f4]">
                            <span>Nur in Thementiteln suchen</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="only_polls" value="1" @checked($onlyPolls ?? false) class="rounded border-[#d4dee9] text-[#00a6f4]">
                            <span>Nur mit Umfrage</span>
                        </label>
                    </div>
                    <p class="text-[12px] text-[#64748d]">
                        Im Titelmodus filtern <em>Autor</em> und <em>Zeitraum</em> nach Themenstarter und Erstellungsdatum des Themas.
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    @if (isset($faqResults) && $faqResults->isNotEmpty())
            <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden mb-4">
                <div class="px-5 py-3 border-b border-[#e5edf5] bg-[#f8fafd] flex items-center justify-between gap-2">
                    <span class="text-[13.5px] font-semibold text-[#061b31]">Häufig gestellte Fragen ({{ $faqResults->count() }})</span>
                </div>
                <div class="divide-y divide-[#edf2f7]">
                    @foreach ($faqResults as $faqHit)
                        <a href="{{ $faqHit['item']->publicUrl() }}" class="block px-5 py-3.5 hover:bg-[#f8fafd] transition-colors">
                            <div class="text-[14px] font-semibold text-[#061b31]">{{ $faqHit['item']->question }}</div>
                            <div class="text-[12.5px] text-[#50617a] mt-0.5">{{ $faqHit['category']->title }} · {{ \Illuminate\Support\Str::limit(strip_tags((string) $faqHit['item']->answer_html), 140) }}</div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if (isset($cmsPageResults) && $cmsPageResults->isNotEmpty())
            <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden mb-4">
                <div class="px-5 py-3 border-b border-[#e5edf5] bg-[#f8fafd] flex items-center justify-between gap-2">
                    <span class="text-[13.5px] font-semibold text-[#061b31]">Seiten ({{ $cmsPageResults->count() }})</span>
                </div>
                <div class="divide-y divide-[#edf2f7]">
                    @foreach ($cmsPageResults as $cmsPage)
                        <a href="{{ $cmsPage->publicUrl() }}" class="block px-5 py-3.5 hover:bg-[#f8fafd] transition-colors">
                            <div class="text-[14px] font-semibold text-[#061b31]">{{ $cmsPage->title }}</div>
                            @if ($cmsPage->subtitle)
                                <div class="text-[12.5px] text-[#50617a] mt-0.5">{{ $cmsPage->subtitle }}</div>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($results !== null)
                        <a href="{{ route('search.index') }}" class="ov1-btn-secondary ov1-btn-md">Zurücksetzen</a>
                    @endif
                    <button type="submit" class="ov1-btn-primary ov1-btn-md">Suche starten</button>
                </div>
            </div>
        </form>

        @if (isset($faqResults) && $faqResults->isNotEmpty())
            <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden mb-4">
                <div class="px-5 py-3 border-b border-[#e5edf5] bg-[#f8fafd] flex items-center justify-between gap-2">
                    <span class="text-[13.5px] font-semibold text-[#061b31]">Häufig gestellte Fragen ({{ $faqResults->count() }})</span>
                </div>
                <div class="divide-y divide-[#edf2f7]">
                    @foreach ($faqResults as $faqHit)
                        <a href="{{ $faqHit['item']->publicUrl() }}" class="block px-5 py-3.5 hover:bg-[#f8fafd] transition-colors">
                            <div class="text-[14px] font-semibold text-[#061b31]">{{ $faqHit['item']->question }}</div>
                            <div class="text-[12.5px] text-[#50617a] mt-0.5">{{ $faqHit['category']->title }} · {{ \Illuminate\Support\Str::limit(strip_tags((string) $faqHit['item']->answer_html), 140) }}</div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if (isset($cmsPageResults) && $cmsPageResults->isNotEmpty())
            <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden mb-4">
                <div class="px-5 py-3 border-b border-[#e5edf5] bg-[#f8fafd] flex items-center justify-between gap-2">
                    <span class="text-[13.5px] font-semibold text-[#061b31]">Seiten ({{ $cmsPageResults->count() }})</span>
                </div>
                <div class="divide-y divide-[#edf2f7]">
                    @foreach ($cmsPageResults as $cmsPage)
                        <a href="{{ $cmsPage->publicUrl() }}" class="block px-5 py-3.5 hover:bg-[#f8fafd] transition-colors">
                            <div class="text-[14px] font-semibold text-[#061b31]">{{ $cmsPage->title }}</div>
                            @if ($cmsPage->subtitle)
                                <div class="text-[12.5px] text-[#50617a] mt-0.5">{{ $cmsPage->subtitle }}</div>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($results !== null)
            @php $isThreadMode = ($searchMode ?? 'posts') === 'threads'; @endphp
            <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                <div class="px-5 py-3.5 border-b border-[#e5edf5] bg-[#f8fafd] flex flex-wrap items-center justify-between gap-2">
                    <span class="text-[13.5px] font-semibold text-[#061b31]">
                        @if ($isThreadMode)
                            {{ number_format($results->total(), 0, ',', '.') }} {{ $results->total() === 1 ? 'Thema' : 'Themen' }} gefunden
                        @else
                            {{ number_format($results->total(), 0, ',', '.') }} {{ $results->total() === 1 ? 'Treffer' : 'Treffer' }} gefunden
                        @endif
                    </span>
                    <span class="ov1-mono text-[11px] text-[#64748d]">
                        {{ $isThreadMode ? 'Themenansicht (Titelsuche)' : 'Volltextsuche (Themen & Beiträge)' }}
                    </span>
                </div>

                <div class="divide-y divide-[#edf2f7]">
                    @if ($isThreadMode)
                        @forelse ($results as $thread)
                            <article class="px-5 py-4 hover:bg-[#f8fafd] transition-colors">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-[4px] bg-[#f0f9ff] border border-[#dff2fe] ov1-mono text-[10px] font-semibold uppercase tracking-[0.04em] text-[#00a6f4]">Thema</span>
                                        @if ($thread->poll)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-[4px] bg-[#fdf2f8] border border-[#fbcfe8] ov1-mono text-[10px] font-semibold uppercase tracking-[0.04em] text-[#be185d]">Umfrage</span>
                                        @endif
                                        <a href="{{ route('forum.thread', $thread) }}" class="text-[16px] font-semibold text-[#061b31] hover:text-[#00a6f4] break-words">
                                            {{ $thread->title }}
                                        </a>
                                    </div>
                                    <span class="text-[12.5px] text-[#64748d] shrink-0">{!! \App\Support\HumanDate::html($thread->created_at) !!}</span>
                                </div>

                                @if ($thread->firstPost)
                                    <p class="text-[14px] text-[#50617a] mt-1.5 line-clamp-2 leading-relaxed">
                                        {{ \App\Support\BbCode::plainExcerpt($thread->firstPost->body, 220) }}
                                    </p>
                                @endif

                                <div class="mt-2 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[12.5px] text-[#64748d]">
                                    <span>Gestartet von
                                        @if ($thread->user)
                                            <a href="{{ route('members.show', $thread->user) }}" class="obb-role-text font-medium hover:underline" style="{{ $thread->user->group?->roleCssVars() ?? '' }}">{{ $thread->user->name }}</a>
                                        @else
                                            <span>Gast</span>
                                        @endif
                                    </span>
                                    @if ($thread->board)
                                        <span>·</span>
                                        <a href="{{ route('forum.board', $thread->board) }}" class="text-[#50617a] hover:text-[#00a6f4]">{{ $thread->board->title }}</a>
                                    @endif
                                    <span>·</span>
                                    <span class="ov1-num">{{ number_format($thread->replies_count, 0, ',', '.') }} {{ $thread->replies_count === 1 ? 'Antwort' : 'Antworten' }}</span>
                                    <span>·</span>
                                    <span class="ov1-num">{{ number_format($thread->views_count, 0, ',', '.') }} Aufrufe</span>
                                    @if ($thread->lastPost)
                                        <span>·</span>
                                        <a href="{{ $thread->lastPostUrl() }}" class="text-[#00a6f4] font-medium hover:underline">Zum letzten Beitrag</a>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <div class="px-5 py-10 text-center text-[14px] text-[#64748d]">
                                Keine passenden Themen gefunden. Probiere andere Suchbegriffe oder weniger Filter.
                            </div>
                        @endforelse
                    @else
                        @forelse ($results as $post)
                            @php
                                $isPureTitleHit = $q !== ''
                                    && mb_stripos((string) $post->body, $q) === false;
                                $hitUrl = ($isPureTitleHit && $post->thread) ? route('forum.thread', $post->thread) : $post->permalinkUrl();
                            @endphp
                            <article class="px-5 py-4 hover:bg-[#f8fafd] transition-colors">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                                        @if ($isPureTitleHit)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-[4px] bg-[#f0f9ff] border border-[#dff2fe] ov1-mono text-[10px] font-semibold uppercase tracking-[0.04em] text-[#00a6f4]">Thema</span>
                                        @else
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-[4px] bg-[#f8fafd] border border-[#e5edf5] ov1-mono text-[10px] font-semibold uppercase tracking-[0.04em] text-[#50617a]">Beitrag</span>
                                        @endif
                                        <a href="{{ $hitUrl }}" class="text-[16px] font-semibold text-[#061b31] hover:text-[#00a6f4] break-words">
                                            {{ $post->thread?->title ?? 'Beitrag #'.$post->id }}
                                        </a>
                                    </div>
                                    <span class="text-[12.5px] text-[#64748d] shrink-0">{!! \App\Support\HumanDate::html($post->created_at) !!}</span>
                                </div>
                                <p class="text-[14px] text-[#50617a] mt-1.5 line-clamp-2 leading-relaxed">
                                    {{ \App\Support\BbCode::plainExcerpt($post->body, 240) }}
                                </p>
                                <div class="mt-2 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[12.5px] text-[#64748d]">
                                    @if ($post->user)
                                        <a href="{{ route('members.show', $post->user) }}" class="obb-role-text font-medium hover:underline" style="{{ $post->user->group?->roleCssVars() ?? '' }}">{{ $post->user->name }}</a>
                                    @else
                                        <span>Gast</span>
                                    @endif
                                    @if ($post->thread?->board)
                                        <span>·</span>
                                        <a href="{{ route('forum.board', $post->thread->board) }}" class="text-[#50617a] hover:text-[#00a6f4]">{{ $post->thread->board->title }}</a>
                                    @endif
                                    <span>·</span>
                                    @if ($isPureTitleHit && $post->thread?->lastPost)
                                        <a href="{{ $post->thread->lastPostUrl() }}" class="text-[#00a6f4] font-medium hover:underline">Zum letzten Beitrag</a>
                                    @else
                                        <a href="{{ $post->permalinkUrl() }}" class="text-[#00a6f4] font-medium hover:underline">Direkt zum Beitrag</a>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <div class="px-5 py-10 text-center text-[14px] text-[#64748d]">
                                Keine passenden Beiträge gefunden. Probiere andere Suchbegriffe oder weniger Filter.
                            </div>
                        @endforelse
                    @endif
                </div>

                @if ($results->hasPages())
                    <div class="px-5 py-4 border-t border-[#e5edf5]">
                        {{ $results->links('partials.origin-pagination') }}
                    </div>
                @endif
            </div>
        @endif
    </div>
@endsection

@section('content')
    <div class="space-y-4">
        <h1 class="text-[22px] font-semibold">Erweiterte Forensuche</h1>
        <form method="GET" action="{{ route('search.index') }}" class="rounded-[6px] bg-white border border-[#e5edf5] p-4 grid grid-cols-1 md:grid-cols-4 gap-3">
            <input type="text" name="q" value="{{ $q }}" placeholder="Suchbegriff…" class="obb-input">
            <input type="text" name="author" value="{{ $author }}" placeholder="Autor…" class="obb-input">
            <select name="board_id" class="obb-input">
                <option value="0">Alle Foren</option>
                @foreach ($boards as $b)
                    <option value="{{ $b->id }}" @selected($boardId === $b->id)>{{ $b->title }}</option>
                @endforeach
            </select>
            <button type="submit" class="obb-btn">Suchen</button>
        </form>
        @if (isset($faqResults) && $faqResults->isNotEmpty())
            <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden mb-4">
                <div class="px-5 py-3 border-b border-[#e5edf5] bg-[#f8fafd] flex items-center justify-between gap-2">
                    <span class="text-[13.5px] font-semibold text-[#061b31]">Häufig gestellte Fragen ({{ $faqResults->count() }})</span>
                </div>
                <div class="divide-y divide-[#edf2f7]">
                    @foreach ($faqResults as $faqHit)
                        <a href="{{ $faqHit['item']->publicUrl() }}" class="block px-5 py-3.5 hover:bg-[#f8fafd] transition-colors">
                            <div class="text-[14px] font-semibold text-[#061b31]">{{ $faqHit['item']->question }}</div>
                            <div class="text-[12.5px] text-[#50617a] mt-0.5">{{ $faqHit['category']->title }} · {{ \Illuminate\Support\Str::limit(strip_tags((string) $faqHit['item']->answer_html), 140) }}</div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if (isset($cmsPageResults) && $cmsPageResults->isNotEmpty())
            <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden mb-4">
                <div class="px-5 py-3 border-b border-[#e5edf5] bg-[#f8fafd] flex items-center justify-between gap-2">
                    <span class="text-[13.5px] font-semibold text-[#061b31]">Seiten ({{ $cmsPageResults->count() }})</span>
                </div>
                <div class="divide-y divide-[#edf2f7]">
                    @foreach ($cmsPageResults as $cmsPage)
                        <a href="{{ $cmsPage->publicUrl() }}" class="block px-5 py-3.5 hover:bg-[#f8fafd] transition-colors">
                            <div class="text-[14px] font-semibold text-[#061b31]">{{ $cmsPage->title }}</div>
                            @if ($cmsPage->subtitle)
                                <div class="text-[12.5px] text-[#50617a] mt-0.5">{{ $cmsPage->subtitle }}</div>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($results !== null)
            @php $isThreadMode = ($searchMode ?? 'posts') === 'threads'; @endphp
            <div class="space-y-2">
                @foreach ($results as $item)
                    @if ($isThreadMode)
                        <div class="p-3 bg-white border border-[#e5edf5] rounded-[6px]">
                            <a href="{{ route('forum.thread', $item) }}" class="font-semibold text-[#00a6f4]">{{ $item->title }}</a>
                            <div class="text-[12px] text-[#64748d]">von {{ $item->user?->name ?? 'Gast' }} · {!! \App\Support\HumanDate::html($item->created_at) !!} · {{ $item->replies_count }} Antworten</div>
                        </div>
                    @else
                        <div class="p-3 bg-white border border-[#e5edf5] rounded-[6px]">
                            <a href="{{ $item->permalinkUrl() }}" class="font-semibold text-[#00a6f4]">{{ $item->thread?->title }}</a>
                            <div class="text-[12px] text-[#64748d]">von {{ $item->user?->name ?? 'Gast' }} · {!! \App\Support\HumanDate::html($item->created_at) !!}</div>
                        </div>
                    @endif
                @endforeach
            </div>
            <div>{{ $results->links('partials.origin-pagination') }}</div>
        @endif
    </div>
@endsection
