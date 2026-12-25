@extends('layouts.astra')

@section('title', 'Lesezeichen – '.($obbSettings['board_title'] ?? 'AstraBB Community'))

@section('ov1_fullbleed')
    <x-page-header
        title="Gespeicherte Lesezeichen"
        subtitle="Alle Beiträge, die du dir für später gemerkt hast."
    />

    <div class="rounded-[8px] border border-[#e5edf5] bg-white overflow-hidden">
    <div class="divide-y divide-[#edf2f7]">
        @forelse ($bookmarks as $bm)
            @if ($bm->post && $bm->post->thread)
                <article class="px-5 sm:px-8 py-4 hover:bg-[#f8fafd] transition-colors flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <a href="{{ $bm->post->permalinkUrl() }}" class="text-[16px] font-semibold text-[#061b31] hover:text-[#00a6f4]">
                            {{ $bm->post->thread->title }}
                        </a>
                        <p class="text-[14px] text-[#50617a] mt-1 line-clamp-2 leading-relaxed">
                            {{ \Illuminate\Support\Str::limit(strip_tags(preg_replace('/\[[^\]]+\]/', '', $bm->post->body)), 220) }}
                        </p>
                        <div class="mt-2 flex flex-wrap items-center gap-x-2.5 text-[12.5px] text-[#64748d]">
                            <span>von <strong class="text-[#061b31] font-medium">{{ $bm->post->user?->name ?? 'Gast' }}</strong></span>
                            <span>·</span>
                            <span>Gespeichert {!! \App\Support\HumanDate::html($bm->created_at) !!}</span>
                            @if ($bm->post->thread->board)
                                <span>·</span>
                                <a href="{{ route('forum.board', $bm->post->thread->board) }}" class="hover:text-[#00a6f4]">{{ $bm->post->thread->board->title }}</a>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ $bm->post->permalinkUrl() }}" class="ov1-btn-secondary ov1-btn-sm">Zum Beitrag</a>
                        <form method="POST" action="{{ route('forum.post.bookmark', $bm->post) }}">
                            @csrf
                            <button type="submit" class="px-2.5 h-[32px] rounded-[4px] bg-[#fee8eb] hover:bg-[#d8351e] border border-[#f9c2cb] text-[#d8351e] hover:text-white text-[12.5px] font-medium cursor-pointer transition-colors">Entfernen</button>
                        </form>
                    </div>
                </article>
            @endif
        @empty
            <div class="px-5 sm:px-8 py-14 text-center">
                <p class="text-[15px] font-medium text-[#061b31]">Noch keine Lesezeichen vorhanden.</p>
                <p class="text-[13.5px] text-[#64748d] mt-1">Klicke bei einem beliebigen Beitrag auf das Lesezeichen-Symbol, um ihn hier zu speichern.</p>
            </div>
        @endforelse
    </div>

    @if ($bookmarks->hasPages())
        <div class="px-5 sm:px-8 py-4 border-t border-[#e5edf5] bg-white">
            {{ $bookmarks->links('partials.origin-pagination') }}
        </div>
    @endif
    </div>
@endsection

@section('content')
    <div class="space-y-3">
        <h1 class="text-[22px] font-semibold">Gespeicherte Lesezeichen</h1>
        @forelse ($bookmarks as $bm)
            @if ($bm->post && $bm->post->thread)
                <div class="p-4 bg-white border border-[#e5edf5] rounded-[6px] flex items-center justify-between gap-3">
                    <div>
                        <a href="{{ $bm->post->permalinkUrl() }}" class="font-semibold text-[#00a6f4]">{{ $bm->post->thread->title }}</a>
                        <div class="text-[12px] text-[#64748d]">von {{ $bm->post->user?->name ?? 'Gast' }}</div>
                    </div>
                    <form method="POST" action="{{ route('forum.post.bookmark', $bm->post) }}">
                        @csrf
                        <button type="submit" class="obb-btn">Entfernen</button>
                    </form>
                </div>
            @endif
        @empty
            <p class="text-[13.5px] text-[#64748d]">Noch keine Lesezeichen vorhanden.</p>
        @endforelse
    </div>
@endsection
