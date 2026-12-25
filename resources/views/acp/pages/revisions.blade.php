@extends('layouts.acp')

@section('title', 'Versionsverlauf – '.$page->title)

@section('content')
    <div class="space-y-4">
        <div class="rounded-[6px] bg-white border border-[#e5edf5] p-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-[15px] font-semibold text-[#061b31]">Versionsverlauf: {{ $page->title }}</h2>
                <p class="text-[12.5px] text-[#64748d] mt-0.5">{{ $revisions->count() }} gespeicherte Revisionen (Aufbewahrung: max. {{ \App\Models\CustomPage::MAX_REVISIONS }} Revisionen).</p>
            </div>
            <a href="{{ route('acp.pages.edit', $page) }}" class="obb-btn">‹ Zurück zur Bearbeitung</a>
        </div>

        @if ($revisions->count() >= 2)
            <form method="GET" action="{{ route('acp.pages.revisions', $page) }}" class="rounded-[6px] bg-white border border-[#e5edf5] p-4 flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Ältere Revision (Links)</label>
                    <select name="left" class="obb-input">
                        @foreach ($revisions as $rev)
                            <option value="{{ $rev->id }}" @selected($leftRev && $leftRev->id === $rev->id)>#{{ $rev->revision_number }} · {{ $rev->created_at?->format('d.m.Y H:i') }} ({{ $rev->author?->name ?? 'System' }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#50617a] mb-1">Neuere Revision (Rechts)</label>
                    <select name="right" class="obb-input">
                        @foreach ($revisions as $rev)
                            <option value="{{ $rev->id }}" @selected($rightRev && $rightRev->id === $rev->id)>#{{ $rev->revision_number }} · {{ $rev->created_at?->format('d.m.Y H:i') }} ({{ $rev->author?->name ?? 'System' }})</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="acp-btn-primary">Revisionen vergleichen</button>
            </form>

            @if ($leftRev && $rightRev)
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                        <div class="px-4 py-2.5 bg-[#f8fafd] border-b border-[#e5edf5] text-[12.5px] font-semibold text-[#061b31]">
                            Revision #{{ $leftRev->revision_number }} · {{ $leftRev->created_at?->format('d.m.Y H:i') }}
                        </div>
                        <div class="p-4 text-[13px] space-y-2">
                            <div class="font-semibold">{{ $leftRev->title }}</div>
                            <pre class="whitespace-pre-wrap text-[12px] bg-[#f8fafd] p-3 rounded border border-[#e5edf5] max-h-[380px] overflow-y-auto">{{ \App\Support\CmsContentConverter::plainTextForSearch($leftRev->content, $leftRev->content_format) }}</pre>
                        </div>
                    </div>
                    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
                        <div class="px-4 py-2.5 bg-[#f8fafd] border-b border-[#e5edf5] text-[12.5px] font-semibold text-[#061b31]">
                            Revision #{{ $rightRev->revision_number }} · {{ $rightRev->created_at?->format('d.m.Y H:i') }}
                        </div>
                        <div class="p-4 text-[13px] space-y-2">
                            <div class="font-semibold">{{ $rightRev->title }}</div>
                            <pre class="whitespace-pre-wrap text-[12px] bg-[#f8fafd] p-3 rounded border border-[#e5edf5] max-h-[380px] overflow-y-auto">{{ \App\Support\CmsContentConverter::plainTextForSearch($rightRev->content, $rightRev->content_format) }}</pre>
                        </div>
                    </div>
                </div>
            @endif
        @endif

        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#f8fafd] border-b border-[#e5edf5] text-[12px] font-semibold text-[#50617a]">
                        <th class="px-4 py-3">Revision</th>
                        <th class="px-4 py-3">Titel &amp; Hinweis</th>
                        <th class="px-4 py-3">Bearbeiter</th>
                        <th class="px-4 py-3">Zeitpunkt</th>
                        <th class="px-4 py-3 text-right">Aktion</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf2f7]">
                    @forelse ($revisions as $rev)
                        <tr class="hover:bg-[#f8fafd]">
                            <td class="px-4 py-3 font-semibold text-[#061b31]">#{{ $rev->revision_number }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-[#061b31]">{{ $rev->title }}</div>
                                @if ($rev->change_summary)
                                    <div class="text-[12px] text-[#64748d]">{{ $rev->change_summary }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-[12.5px] text-[#50617a]">{{ $rev->author?->name ?? 'System' }}</td>
                            <td class="px-4 py-3 text-[12.5px] text-[#50617a]">{{ $rev->created_at?->format('d.m.Y H:i:s') }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('acp.pages.revisions.restore', [$page, $rev]) }}" onsubmit="return confirm('Revision #{{ $rev->revision_number }} wirklich wiederherstellen? Dies erzeugt eine neue Revision.')">
                                    @csrf
                                    <button type="submit" class="obb-btn">Wiederherstellen</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-[13px] text-[#64748d]">Noch keine Revisionen vorhanden.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
