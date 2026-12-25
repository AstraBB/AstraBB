@extends('layouts.astra')

@section('title', 'Lesezeichen – '.($obbSettings['board_title'] ?? 'AstraBB 1.0.0'))

@section('content')
    <table class="obb-table">
        <thead>
            <tr class="obb-tabletitle">
                <th class="px-2 py-1 text-left">Gespeicherte Lesezeichen</th>
                <th class="w-40 px-2 py-1 text-left">Forum</th>
                <th class="w-36 px-2 py-1 text-center">Gespeichert</th>
                <th class="w-28 px-2 py-1 text-center">Aktion</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookmarks as $bm)
                @if ($bm->post && $bm->post->thread)
                    <tr class="{{ $loop->even ? 'obb-tableb' : 'obb-tablea' }}">
                        <td class="px-2 py-1.5">
                            <a href="{{ $bm->post->permalinkUrl() }}" class="font-bold">{{ $bm->post->thread->title }}</a>
                            <div class="text-[10px] opacity-80 mt-0.5">
                                von <strong>{{ $bm->post->user?->name ?? 'Gast' }}</strong>:
                                {{ \Illuminate\Support\Str::limit(strip_tags(preg_replace('/\[[^\]]+\]/', '', $bm->post->body)), 130) }}
                            </div>
                        </td>
                        <td class="px-2 py-1.5 text-[10px]">
                            @if ($bm->post->thread->board)
                                <a href="{{ route('forum.board', $bm->post->thread->board) }}">{{ $bm->post->thread->board->title }}</a>
                            @endif
                        </td>
                        <td class="px-2 py-1.5 text-center text-[10px]">
                            {!! \App\Support\HumanDate::html($bm->created_at) !!}
                        </td>
                        <td class="px-2 py-1.5 text-center">
                            <form method="POST" action="{{ route('forum.post.bookmark', $bm->post) }}" class="inline">
                                @csrf
                                <button type="submit" class="obb-btn-danger">Entfernen</button>
                            </form>
                        </td>
                    </tr>
                @endif
            @empty
                <tr class="obb-tablea">
                    <td colspan="4" class="px-3 py-4 text-center opacity-75">Noch keine Lesezeichen gespeichert.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($bookmarks->hasPages())
        <div>{{ $bookmarks->links('partials.origin-pagination') }}</div>
    @endif
@endsection
