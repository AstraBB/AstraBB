@extends('layouts.acp')

@section('title', 'Medienbibliothek')

@section('content')
    <div class="space-y-4">
        {{-- Drag-and-Drop Multi-Upload Zone --}}
        @if (auth()->user()?->canPermission('admin.media.upload'))
            <div id="media-dropzone" class="rounded-[6px] bg-white border-2 border-dashed border-[#cbd5e1] hover:border-[#00a6f4] p-5 text-center transition-colors">
                <form id="media-upload-form" method="POST" action="{{ route('acp.media.upload') }}" enctype="multipart/form-data" class="space-y-2.5">
                    @csrf
                    <div class="text-[14px] font-semibold text-[#061b31]">Dateien hierher ziehen oder auswählen</div>
                    <div class="text-[12px] text-[#64748d]">Erlaubt: JPG, PNG, GIF, WebP, sicheres SVG, PDF, TXT, ZIP (max. 10 MB pro Datei · Mehrfachupload unterstützt)</div>
                    <div class="pt-1 flex flex-wrap items-center justify-center gap-2">
                        <x-file-input id="media-file-input" name="files[]" :multiple="true" button-label="Dateien auswählen" empty-label="Keine Dateien ausgewählt" />
                        <button type="submit" class="acp-btn-primary">Hochladen</button>
                    </div>
                    <div id="media-upload-progress" class="hidden max-w-md mx-auto pt-2">
                        <div class="h-2 rounded-full bg-[#e5edf5] overflow-hidden">
                            <div id="media-upload-bar" class="h-full bg-[#00a6f4] transition-all" style="width: 0%"></div>
                        </div>
                        <div id="media-upload-label" class="text-[11.5px] text-[#50617a] mt-1">Wird hochgeladen …</div>
                    </div>
                </form>
            </div>
        @endif

        {{-- Filter, Search, Sort & View Switch --}}
        <form method="GET" action="{{ route('acp.media.index') }}" class="rounded-[6px] bg-white border border-[#e5edf5] p-3.5 flex flex-wrap items-center gap-2.5">
            <input type="text" name="q" value="{{ $search }}" placeholder="Dateiname oder Alt-Text suchen …" class="obb-input flex-1 min-w-[200px]">
            <select name="type" class="obb-input w-auto" onchange="this.form.submit()">
                <option value="all" @selected($type === 'all')>Alle Dateitypen</option>
                <option value="image" @selected($type === 'image')>Nur Bilder</option>
                <option value="document" @selected($type === 'document')>Dokumente &amp; Archive</option>
            </select>
            @if (isset($collections) && $collections->isNotEmpty())
                <select name="collection" class="obb-input w-auto" onchange="this.form.submit()">
                    <option value="">Alle Sammlungen</option>
                    @foreach ($collections as $col)
                        <option value="{{ $col }}" @selected(($collection ?? '') === $col)>{{ $col }}</option>
                    @endforeach
                </select>
            @endif
            <select name="sort" class="obb-input w-auto" onchange="this.form.submit()">
                <option value="newest" @selected($sort === 'newest')>Neueste zuerst</option>
                <option value="oldest" @selected($sort === 'oldest')>Älteste zuerst</option>
                <option value="name" @selected($sort === 'name')>Name (A–Z)</option>
                <option value="size" @selected($sort === 'size')>Dateigröße</option>
            </select>
            <input type="hidden" name="view" value="{{ $viewMode }}">
            <button type="submit" class="obb-btn">Filtern</button>
            <div class="ml-auto inline-flex rounded-[5px] border border-[#d4dee9] overflow-hidden text-[12px]">
                <a href="{{ route('acp.media.index', array_merge(request()->query(), ['view' => 'grid'])) }}" class="px-2.5 py-1.5 {{ $viewMode === 'grid' ? 'bg-[#f0f9ff] text-[#0069a8] font-semibold' : 'bg-white text-[#50617a]' }}">Raster</a>
                <a href="{{ route('acp.media.index', array_merge(request()->query(), ['view' => 'list'])) }}" class="px-2.5 py-1.5 border-l border-[#d4dee9] {{ $viewMode === 'list' ? 'bg-[#f0f9ff] text-[#0069a8] font-semibold' : 'bg-white text-[#50617a]' }}">Liste</a>
            </div>
        </form>

        {{-- Media Grid or List --}}
        @if ($viewMode === 'grid')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @forelse ($media as $item)
                    <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden flex flex-col">
                        <div class="h-36 bg-[#f8fafd] border-b border-[#edf2f7] flex items-center justify-center overflow-hidden">
                            @if ($item->isImage())
                                <img src="{{ $item->url() }}" alt="{{ $item->alt_text ?: $item->display_name }}" loading="lazy" class="w-full h-full object-cover">
                            @else
                                <span class="px-2.5 py-1 rounded bg-white border border-[#e5edf5] text-[12px] font-semibold text-[#50617a]">{{ strtoupper(pathinfo($item->original_name, PATHINFO_EXTENSION) ?: 'DATEI') }}</span>
                            @endif
                        </div>
                        <div class="p-3 space-y-2 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="font-semibold text-[13px] text-[#061b31] truncate" title="{{ $item->display_name }}">{{ $item->display_name }}</div>
                                <div class="text-[11.5px] text-[#64748d] mt-0.5">
                                    {{ $item->humanSize() }}@if ($item->width && $item->height) · {{ $item->width }}×{{ $item->height }} px @endif
                                </div>
                                <div class="text-[11px] text-[#7d8ba4]">{{ $item->created_at?->format('d.m.Y') }} · {{ $item->uploader?->name ?? 'System' }}</div>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-[#edf2f7]">
                                <button type="button" class="obb-btn text-[11.5px] px-2 py-1" onclick="navigator.clipboard?.writeText('{{ $item->absoluteUrl() }}'); this.textContent='Kopiert!';">URL kopieren</button>
                                <button type="button" class="obb-btn text-[11.5px] px-2 py-1" onclick="checkMediaUsages('{{ route('acp.media.usages', $item) }}')">Verwendung</button>
                                @if (auth()->user()?->canPermission('admin.media.delete'))
                                    <form method="POST" action="{{ route('acp.media.destroy', $item) }}" class="inline" onsubmit="return confirm('Medium „{{ addslashes($item->display_name) }}“ wirklich löschen?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="obb-btn-danger text-[11.5px] px-2 py-1">Löschen</button>
                                    </form>
                                @endif
                            </div>

                            @if (auth()->user()?->canPermission('admin.media.upload'))
                                <details class="text-[12px]">
                                    <summary class="text-[#0069a8] cursor-pointer font-medium">Details &amp; Datei ersetzen</summary>
                                    <form method="POST" action="{{ route('acp.media.update', $item) }}" class="mt-2 space-y-2">
                                        @csrf @method('PUT')
                                        <input type="text" name="display_name" value="{{ $item->display_name }}" required class="obb-input w-full text-[12px]" placeholder="Anzeigename">
                                        <input type="text" name="alt_text" value="{{ $item->alt_text }}" class="obb-input w-full text-[12px]" placeholder="Alternativtext (Alt)">
                                        <input type="text" name="caption" value="{{ $item->caption }}" class="obb-input w-full text-[12px]" placeholder="Bildunterschrift">
                                        <button type="submit" class="acp-btn-primary w-full text-[12px]">Metadaten speichern</button>
                                    </form>
                                    <form method="POST" action="{{ route('acp.media.replace', $item) }}" enctype="multipart/form-data" class="mt-2.5 pt-2.5 border-t border-dashed border-[#e5edf5] space-y-2">
                                        @csrf
                                        <div class="text-[11.5px] font-medium text-[#50617a]">Datei ersetzen (URL &amp; Referenzen bleiben erhalten)</div>
                                        <input type="file" name="file" required class="text-[11.5px] w-full">
                                        <button type="submit" class="obb-btn w-full text-[12px]">Neue Datei hochladen</button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="col-span-full rounded-[6px] bg-white border border-[#e5edf5] p-10 text-center text-[13px] text-[#64748d]">
                        Noch keine Medien vorhanden.
                    </div>
                @endforelse
            </div>
        @else
            <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f8fafd] border-b border-[#e5edf5] text-[12px] font-semibold text-[#50617a]">
                            <th class="px-4 py-3">Datei</th>
                            <th class="px-3 py-3">Typ</th>
                            <th class="px-3 py-3">Größe &amp; Maße</th>
                            <th class="px-3 py-3">Hochgeladen</th>
                            <th class="px-4 py-3 text-right">Aktionen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf2f7]">
                        @forelse ($media as $item)
                            <tr class="hover:bg-[#f8fafd]">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-[13px] text-[#061b31]">{{ $item->display_name }}</div>
                                    <div class="text-[11.5px] text-[#64748d]">{{ $item->original_name }}</div>
                                </td>
                                <td class="px-3 py-3 text-[12px] text-[#50617a]">{{ $item->mime_type }}</td>
                                <td class="px-3 py-3 text-[12px] text-[#50617a]">{{ $item->humanSize() }} @if ($item->width && $item->height) · {{ $item->width }}×{{ $item->height }} @endif</td>
                                <td class="px-3 py-3 text-[12px] text-[#50617a]">{{ $item->created_at?->format('d.m.Y H:i') }} ({{ $item->uploader?->name ?? 'System' }})</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <button type="button" class="obb-btn" onclick="navigator.clipboard?.writeText('{{ $item->absoluteUrl() }}')">URL kopieren</button>
                                    <button type="button" class="obb-btn" onclick="checkMediaUsages('{{ route('acp.media.usages', $item) }}')">Verwendung</button>
                                    @if (auth()->user()?->canPermission('admin.media.delete'))
                                        <form method="POST" action="{{ route('acp.media.destroy', $item) }}" class="inline" onsubmit="return confirm('Medium wirklich löschen?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="obb-btn-danger">Löschen</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-[13px] text-[#64748d]">Noch keine Medien vorhanden.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        @if ($media->hasPages())
            <div>{{ $media->links() }}</div>
        @endif
    </div>

    <script>
        async function checkMediaUsages(url) {
            const resp = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await resp.json();
            if (!data.usages || !data.usages.length) {
                alert('Diese Datei wird aktuell in keiner CMS-Seite oder Revision verwendet und kann sicher gelöscht werden.');
                return;
            }
            const lines = data.usages.map(u => `• ${u.title} [${u.status}]`);
            alert('Aktuelle Verwendungen (' + data.usages.length + '):\n\n' + lines.join('\n'));
        }

        document.addEventListener('DOMContentLoaded', function () {
            const dropzone = document.getElementById('media-dropzone');
            const input = document.getElementById('media-file-input');
            const form = document.getElementById('media-upload-form');
            const prog = document.getElementById('media-upload-progress');
            const bar = document.getElementById('media-upload-bar');
            const label = document.getElementById('media-upload-label');

            if (!dropzone || !form) return;

            ['dragenter', 'dragover'].forEach(ev => dropzone.addEventListener(ev, (e) => {
                e.preventDefault();
                dropzone.classList.add('border-[#00a6f4]', 'bg-[#f0f9ff]');
            }));
            ['dragleave', 'drop'].forEach(ev => dropzone.addEventListener(ev, (e) => {
                e.preventDefault();
                dropzone.classList.remove('border-[#00a6f4]', 'bg-[#f0f9ff]');
            }));
            dropzone.addEventListener('drop', (e) => {
                if (e.dataTransfer?.files?.length) {
                    uploadFilesAjax(e.dataTransfer.files);
                }
            });

            function uploadFilesAjax(files) {
                const fd = new FormData();
                Array.from(files).forEach(f => fd.append('files[]', f));
                prog.classList.remove('hidden');
                const xhr = new XMLHttpRequest();
                xhr.open('POST', form.action);
                xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.upload.onprogress = (ev) => {
                    if (ev.lengthComputable) {
                        const pct = Math.round((ev.loaded / ev.total) * 100);
                        bar.style.width = pct + '%';
                        label.textContent = 'Upload läuft … ' + pct + '%';
                    }
                };
                xhr.onload = () => {
                    if (xhr.status >= 200 && xhr.status < 300) {
                        location.reload();
                    } else {
                        let msg = 'Upload fehlgeschlagen.';
                        try { msg = JSON.parse(xhr.responseText).message || msg; } catch (e) {}
                        alert(msg);
                        prog.classList.add('hidden');
                    }
                };
                xhr.send(fd);
            }
        });
    </script>
@endsection
