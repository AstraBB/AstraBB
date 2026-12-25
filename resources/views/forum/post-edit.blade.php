@extends('layouts.astra')

@section('title', 'Beitrag bearbeiten – '.($obbSettings['board_title'] ?? 'AstraBB 1.0.0'))

@section('content')
    <div class="text-[11px]">
        <a href="{{ route('forum.index') }}" class="font-bold">{{ $obbSettings['board_title'] ?? 'AstraBB' }}</a>
        &raquo; <a href="{{ route('forum.board', $post->thread->board) }}">{{ $post->thread->board->title }}</a>
        &raquo; <a href="{{ route('forum.thread', $post->thread) }}">{{ $post->thread->title }}</a>
        &raquo; <strong>Beitrag bearbeiten</strong>
    </div>

    <form method="POST" action="{{ route('forum.post.update', $post) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <table class="obb-table obb-form-table">
            <thead>
                <tr class="obb-tabletitle">
                    <th colspan="2" class="px-2 py-1 text-left">Beitrag bearbeiten</th>
                </tr>
            </thead>
            <tbody>
                @if ($isFirstPost && auth()->user()->canModerate())
                    @php
                        $currentType = $post->thread->is_announcement ? 'announcement' : ($post->thread->is_pinned ? 'pinned' : 'normal');
                    @endphp
                    <tr class="obb-tablea">
                        <td class="px-2 py-1.5 w-44 font-bold">Themen-Typ (Mod/Admin):</td>
                        <td class="px-2 py-1.5 text-[11px]">
                            <div class="flex flex-wrap items-center gap-3">
                                <label class="inline-flex items-center gap-1 cursor-pointer">
                                    <input type="radio" name="thread_type" value="normal" @checked(old('thread_type', $currentType) === 'normal')> Normales Thema
                                </label>
                                <label class="inline-flex items-center gap-1 cursor-pointer font-bold">
                                    <input type="radio" name="thread_type" value="pinned" @checked(old('thread_type', $currentType) === 'pinned')> Wichtig
                                </label>
                                <label class="inline-flex items-center gap-1 cursor-pointer font-bold text-[#990000]">
                                    <input type="radio" name="thread_type" value="announcement" @checked(old('thread_type', $currentType) === 'announcement')> Ankündigung
                                </label>
                            </div>
                        </td>
                    </tr>
                @endif
                @php
                    $boardPrefixes = $obbFeatures['thread_prefixes'] ? $post->thread->board->availablePrefixes() : [];
                    if ($obbFeatures['thread_prefixes'] && $post->thread->prefix && ! in_array($post->thread->prefix, $boardPrefixes, true)) {
                        $boardPrefixes[] = $post->thread->prefix;
                    }
                @endphp
                @if ($isFirstPost && count($boardPrefixes) > 0)
                    <tr class="obb-tableb">
                        <td class="px-2 py-1.5 w-44 font-bold">Themen-Präfix:</td>
                        <td class="px-2 py-1.5">
                            <select name="prefix" class="obb-input">
                                <option value="">-- kein Präfix --</option>
                                @foreach ($boardPrefixes as $pref)
                                    <option value="{{ $pref }}" @selected(old('prefix', $post->thread->prefix) === $pref)>[{{ $pref }}]</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                @endif
                <tr class="obb-tablea">
                    <td class="px-2 py-1.5 w-44 font-bold">Betreff:</td>
                    <td class="px-2 py-1.5">
                        <input type="text" name="title" value="{{ old('title', $post->title) }}" class="obb-input w-full">
                    </td>
                </tr>
                <tr class="obb-tableb">
                    <td class="px-2 py-1.5 align-top font-bold">Nachricht:</td>
                    <td class="px-2 py-1.5">
                        @include('partials.bbcode-toolbar', ['textareaId' => 'edit-post-body'])
                        <textarea id="edit-post-body" name="body" rows="10" required class="obb-input w-full text-[14.5px]">{{ old('body', $post->body) }}</textarea>
                        @include('partials.editor-enhancements', [
                            'textareaId' => 'edit-post-body',
                            'draftKey' => 'obb_draft_edit_post_'.$post->id,
                        ])
                    </td>
                </tr>
                @if ($post->attachments->isNotEmpty())
                    <tr class="obb-tablea">
                        <td class="px-2 py-1.5 align-top font-bold">
                            Vorhandene Anhänge:
                            <div class="font-normal text-[10px] opacity-75 mt-0.5">Per Klick via <code>[attach]ID[/attach]</code> direkt in den Text einfügen.</div>
                        </td>
                        <td class="px-2 py-1.5 space-y-2">
                            @foreach ($post->attachments as $att)
                                <div class="flex flex-wrap items-center gap-2 p-1.5 border border-[var(--obb-border-inner)] obb-surface">
                                    @if ($att->isImage())
                                        <img src="{{ $att->previewUrl() }}" alt="{{ $att->original_name }}" class="w-12 h-12 object-cover border border-[#777]">
                                    @endif
                                    <div class="flex-1 min-w-0">
                                        <div class="font-bold text-[11px] truncate">{{ $att->original_name }}</div>
                                        <div class="text-[10px] opacity-75">{{ $att->humanSize() }} &bull; BBCode: <code>[attach]{{ $att->id }}[/attach]</code></div>
                                    </div>
                                    <button
                                        type="button"
                                        onclick="obbInsertText('edit-post-body', '\n[attach]{{ $att->id }}[/attach]\n')"
                                        class="obb-btn"
                                    >In Text einfügen</button>
                                    <button
                                        type="submit"
                                        form="delete-att-{{ $att->id }}"
                                        onclick="return confirm('Dateianhang wirklich löschen?')"
                                        class="obb-btn-danger"
                                    >Löschen</button>
                                </div>
                            @endforeach
                        </td>
                    </tr>
                @endif
                @if ($post->thread->board->allow_attachments && auth()->user()->canPermission('can_upload_attachments'))
                    <tr class="obb-tableb">
                        <td class="px-2 py-1.5 font-bold">Weitere Anhänge hochladen:</td>
                        <td class="px-2 py-1.5">
                            <input type="file" name="attachments[]" multiple class="obb-input">
                        </td>
                    </tr>
                @endif
                <tr class="obb-tablea">
                    <td class="px-2 py-1.5 font-bold">Grund für Änderung (optional):</td>
                    <td class="px-2 py-1.5">
                        <input type="text" name="edit_reason" value="{{ old('edit_reason', $post->edit_reason) }}" class="obb-input w-full">
                    </td>
                </tr>
                <tr class="obb-tableb">
                    <td class="px-2 py-1.5 font-bold">Optionen:</td>
                    <td class="px-2 py-1.5 space-y-1">
                        <div>
                            <label class="inline-flex items-center gap-1 cursor-pointer">
                                <input type="checkbox" name="show_signature" value="1" @checked($post->show_signature)>
                                <span>Signatur anzeigen</span>
                            </label>
                        </div>
                        <div>
                            <label class="inline-flex items-center gap-1 cursor-pointer">
                                <input type="checkbox" name="parse_bbcode" value="1" @checked($post->parse_bbcode)>
                                <span>BBCode aktivieren</span>
                            </label>
                        </div>
                        <div>
                            <label class="inline-flex items-center gap-1 cursor-pointer">
                                <input type="checkbox" name="parse_smilies" value="1" @checked($post->parse_smilies)>
                                <span>Smilies aktivieren</span>
                            </label>
                        </div>
                    </td>
                </tr>
                <tr class="obb-tablea">
                    <td colspan="2" class="px-2 py-2 text-center">
                        <button type="submit" class="obb-btn">Änderungen speichern</button>
                        <a href="{{ $post->permalinkUrl() }}" class="obb-btn">Abbrechen</a>
                    </td>
                </tr>
            </tbody>
        </table>
    </form>

    @foreach ($post->attachments as $att)
        <form id="delete-att-{{ $att->id }}" method="POST" action="{{ route('attachments.destroy', $att) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
@endsection
