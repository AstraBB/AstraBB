@php
    $isUnread = isset($unreadThreadIds[$thread->id]);
    $hasAttachment = isset($threadIdsWithAttachments[$thread->id]);
    $isPoll = $obbFeatures['polls'] && $thread->poll !== null;
    $postsPerPage = max(5, (int) ($obbSettings['posts_per_page'] ?? 15));
    $totalPosts = $thread->replies_count + 1;
    $totalPages = (int) ceil($totalPosts / $postsPerPage);
@endphp
<tr class="{{ $index % 2 === 0 ? 'obb-tablea' : 'obb-tableb' }}">
    @if ($isMod)
        <td class="py-1.5 text-center">
            <input type="checkbox" name="thread_ids[]" value="{{ $thread->id }}" class="bulk-thread-cb">
        </td>
    @endif
    <td class="py-1.5 text-center">
        @if ($thread->is_closed)
            <span title="Geschlossen" class="inline-block w-4 h-4 bg-[#ccc] border border-[#666] text-[9px] leading-4 font-bold text-black">X</span>
        @elseif ($thread->is_announcement)
            <span title="Ankündigung" class="inline-block w-4 h-4 bg-[#e69d35] border border-[#555] text-[9px] leading-4 font-bold text-black">A</span>
        @elseif ($thread->is_pinned)
            <span title="Wichtig" class="inline-block w-4 h-4 bg-[#f5be66] border border-[#666] text-[9px] leading-4 font-bold text-black">!</span>
        @elseif ($isUnread)
            <span title="Ungelesene Beiträge" class="inline-block w-4 h-4 bg-[#ffe0a8] border border-[#666] text-[9px] leading-4 font-bold text-black">N</span>
        @else
            <span class="inline-block w-4 h-4 bg-[#e8e8e8] border border-[#666] text-[9px] leading-4 font-bold text-black">&bull;</span>
        @endif
    </td>
    <td class="px-2 py-1.5">
        <div>
            @if ($hasAttachment)
                <span title="Dieses Thema enthält Dateianhänge" class="mr-0.5">📎</span>
            @endif
            @if ($thread->is_announcement)
                <span class="font-bold mr-1">Ankündigung:</span>
            @elseif ($thread->is_pinned)
                <span class="font-bold mr-1">Wichtig:</span>
            @endif
            @if ($isPoll)
                <span title="Umfrage" class="mr-0.5">📊</span>
                <span class="font-bold mr-1">Umfrage:</span>
            @endif
            @if ($obbFeatures['thread_prefixes'] && $thread->prefix)
                <span class="text-[10px] font-bold px-1 border border-[var(--obb-border-inner)] obb-surface mr-1">[{{ $thread->prefix }}]</span>
            @endif
            <a href="{{ route('forum.thread', $thread) }}" class="{{ $isUnread ? 'font-bold' : 'font-normal' }}">{{ $thread->title }}</a>

            {{-- Classic Inline Multi-Page Thread Links: ( 📄 1 2 3 4 ... letzte Seite ) --}}
            @if ($totalPages > 1)
                <span class="text-[10px] ml-1 whitespace-nowrap">
                    ( 📄
                    @if ($totalPages <= 5)
                        @for ($p = 1; $p <= $totalPages; $p++)
                            <a href="{{ route('forum.thread', ['thread' => $thread, 'page' => $p]) }}">{{ $p }}</a>@if ($p < $totalPages) @endif
                        @endfor
                    @else
                        @for ($p = 1; $p <= 4; $p++)
                            <a href="{{ route('forum.thread', ['thread' => $thread, 'page' => $p]) }}">{{ $p }}</a>
                        @endfor
                        ...
                        <a href="{{ route('forum.thread', ['thread' => $thread, 'page' => $totalPages]) }}">letzte Seite</a>
                    @endif
                    )
                </span>
            @endif
        </div>
        <div class="md:hidden mt-1 text-[10px] opacity-85">
            von <strong>{{ $thread->user->name }}</strong> &bull;
            {{ number_format($thread->replies_count, 0, ',', '.') }} Antworten &bull;
            {{ number_format($thread->views_count, 0, ',', '.') }} Hits
            @if ($obbFeatures['thread_ratings'] && $thread->rating_count > 0)
                &bull; <span class="text-[#d97706]">{{ number_format((float) $thread->rating_avg, 1, ',', '.') }}/10 ★</span>
            @endif
            @if ($thread->lastPost)
                &bull; Letzter: {{ $thread->lastPost->created_at->format('d.m.Y H:i') }} ({{ $thread->lastPost->user->name }})
            @endif
        </div>
    </td>
    <td class="hidden md:table-cell px-2 py-1.5 text-center">{{ number_format($thread->replies_count, 0, ',', '.') }}</td>
    <td class="hidden md:table-cell px-2 py-1.5 text-center">
        <a href="{{ route('members.show', $thread->user) }}" style="color: {{ $thread->user->group?->badge_color ?? 'inherit' }}">{{ $thread->user->name }}</a>
    </td>
    <td class="hidden md:table-cell px-2 py-1.5 text-center">{{ number_format($thread->views_count, 0, ',', '.') }}</td>
    @if ($obbFeatures['thread_ratings'])
        <td class="hidden md:table-cell px-2 py-1.5 text-center text-[10px]">
            @if ($thread->rating_count > 0)
                @php $stars = max(1, (int) round(((float) $thread->rating_avg) / 2)); @endphp
                <span class="text-[#d97706]" title="Ø {{ number_format((float) $thread->rating_avg, 2, ',', '.') }} / 10 ({{ $thread->rating_count }} Bewertungen)">
                    @for ($r = 1; $r <= $stars; $r++)&#9733;@endfor
                </span>
                <div class="text-[9px] opacity-75">{{ number_format((float) $thread->rating_avg, 1, ',', '.') }}/10</div>
            @else
                &nbsp;
            @endif
        </td>
    @endif
    <td class="hidden md:table-cell px-2 py-1.5 text-[10px] text-right">
        @if ($thread->lastPost)
            <div>
                <a href="{{ $thread->lastPostUrl() }}">{{ \App\Support\HumanDate::html($thread->lastPost->created_at) }}</a>
            </div>
            <div>von <a href="{{ route('members.show', $thread->lastPost->user) }}" class="font-bold" style="color: {{ $thread->lastPost->user->group?->badge_color ?? 'inherit' }}">{{ $thread->lastPost->user->name }}</a></div>
        @else
            -
        @endif
    </td>
</tr>
