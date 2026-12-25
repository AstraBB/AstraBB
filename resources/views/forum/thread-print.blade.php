<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <title>Druckvorschau: {{ $thread->title }}</title>
    <style>
        body { font-family: Tahoma, Verdana, Arial, sans-serif; font-size: 12px; color: #000; background: #fff; margin: 20px; }
        .post { border: 1px solid #999; margin-bottom: 12px; padding: 10px; }
        .meta { border-bottom: 1px solid #ccc; padding-bottom: 4px; margin-bottom: 8px; font-size: 11px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 12px;">
        <button onclick="window.print()">Drucken</button>
        <a href="{{ route('forum.thread', $thread) }}">Zurück zum Thema</a>
    </div>
    <h2>{{ $thread->title }}</h2>
    <p style="font-size:11px;color:#555;">
        Forum: {{ $thread->board->title }} &bull; Gedruckt am {{ now()->format('d.m.Y H:i') }}
    </p>
    @foreach ($thread->posts as $post)
        <div class="post">
            <div class="meta">
                <strong>{{ $post->user->name }}</strong> &bull; {{ $post->created_at->format('d.m.Y H:i') }}
                @if ($post->title) &bull; {{ $post->title }} @endif
            </div>
            <div>{!! \App\Support\BbCode::render($post->body, $post->parse_bbcode, $post->parse_smilies, $post->attachments) !!}</div>
            @php
                $embeddedIds = \App\Support\BbCode::embeddedAttachmentIds($post->body);
                $printImages = $post->attachments->reject(fn ($a) => in_array($a->id, $embeddedIds, true))->filter(fn ($a) => $a->isImage());
            @endphp
            @if ($printImages->isNotEmpty())
                <div style="margin-top:8px;">
                    @foreach ($printImages as $att)
                        <img src="{{ $att->previewUrl() }}" alt="{{ $att->original_name }}" style="max-width:100%;max-height:360px;border:1px solid #999;margin:4px 0;display:block;">
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach
</body>
</html>
