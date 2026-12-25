@props([
    'eyebrow' => null,
    'title' => '',
    'subtitle' => null,
    'breadcrumbs' => [],
    'showBreadcrumb' => false,
    'meta' => null,
])

<section class="px-1 pt-2 pb-1 ov1-page-header">
    @if ($showBreadcrumb || !empty($breadcrumbs))
        <div class="mb-3">
            <x-breadcrumb :items="$breadcrumbs" />
        </div>
    @endif

    <div class="flex flex-col md:flex-row md:items-end justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-[24px] leading-[30px] sm:text-[30px] sm:leading-[36px] font-semibold tracking-[-0.025em] text-[#061b31] {{ isset($prefix) ? 'flex items-center' : '' }}">
                @if (isset($prefix))
                    {{ $prefix }}
                @endif
                <span class="min-w-0 break-words">{{ $title }}</span>
            </h1>

            @if (!empty($subtitle))
                <p class="text-[14px] leading-[22px] text-[#51627A] mt-1 max-w-2xl">
                    {{ $subtitle }}
                </p>
            @endif

            @if (!empty($meta))
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 mt-2 text-[12px] leading-[18px] text-[#51627A]">
                    {!! $meta !!}
                </div>
            @endif
        </div>

        @if (isset($actions) && trim((string) $actions) !== '')
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                {{ $actions }}
            </div>
        @endif
    </div>
</section>
