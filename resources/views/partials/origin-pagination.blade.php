@if ($paginator->hasPages())
    <div class="flex flex-wrap items-center justify-between gap-3 py-1 text-[13px] text-[#50617a]">
        <div>
            Seite <strong class="font-semibold text-[#061b31]">{{ $paginator->currentPage() }}</strong>
            von <strong class="font-semibold text-[#061b31]">{{ $paginator->lastPage() }}</strong>
            <span class="text-[#64748d]">({{ number_format($paginator->total(), 0, ',', '.') }} Einträge)</span>
        </div>
        <nav aria-label="Seitennavigation" class="flex flex-wrap items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center justify-center min-w-[36px] h-[36px] px-2.5 rounded-[5px] border border-[#e5edf5] bg-[#f8fafd] text-[#95a4ba] cursor-not-allowed" aria-disabled="true">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center justify-center min-w-[36px] h-[36px] px-2.5 rounded-[5px] border border-[#d4dee9] bg-white text-[#061b31] hover:border-[#00a6f4] hover:text-[#00a6f4] hover:bg-[#f0f9ff] transition-colors" aria-label="Vorherige Seite">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="inline-flex items-center justify-center min-w-[32px] h-[36px] text-[#7d8ba4]">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="ov1-page-active inline-flex items-center justify-center min-w-[36px] h-[36px] px-3 rounded-[5px] bg-sky-400 border border-sky-400 text-[#061B31] font-bold text-[13.5px] ov1-num" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="inline-flex items-center justify-center min-w-[36px] h-[36px] px-3 rounded-[5px] border border-[#d4dee9] bg-white text-[#061b31] hover:border-[#00a6f4] hover:text-[#00a6f4] hover:bg-[#f0f9ff] font-medium text-[13.5px] ov1-num transition-colors">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center justify-center min-w-[36px] h-[36px] px-2.5 rounded-[5px] border border-[#d4dee9] bg-white text-[#061b31] hover:border-[#00a6f4] hover:text-[#00a6f4] hover:bg-[#f0f9ff] transition-colors" aria-label="Nächste Seite">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            @else
                <span class="inline-flex items-center justify-center min-w-[36px] h-[36px] px-2.5 rounded-[5px] border border-[#e5edf5] bg-[#f8fafd] text-[#95a4ba] cursor-not-allowed" aria-disabled="true">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                </span>
            @endif
        </nav>
    </div>
@endif
