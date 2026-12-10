@props([
    'intro' => null,
    'steps' => [],
])
@php
    use App\Domains\Content\Domain\OrderingProcessContent;

    $steps = collect($steps)->values();
@endphp
<div class="flex-1 lg:pl-12">
  <h1 class="text-[30px] lg:text-[36px] font-arima font-medium text-primary mb-4 lg:mb-10 mt-[-6px]">Quy trình đặt hàng</h1>

  @if (filled($intro))
    <p class="text-base leading-[28px] text-primary font-archivo mb-8">{{ $intro }}</p>
  @endif

  <ol class="flex flex-col items-center py-2 lg:py-4 font-archivo text-primary" aria-label="Các bước đặt hàng">
    @foreach ($steps as $index => $step)
      @php($branches = collect(data_get($step, 'branches', []))->values())
      <li class="w-full flex flex-col items-center" data-order-step>
        @if (filled(data_get($step, 'title')))
          <h2 class="relative inline-block max-w-full px-6 lg:px-10 py-2.5 text-center text-[15px] lg:text-[17px] font-semibold leading-snug border border-primary shadow-[3px_3px_0_0_#2E2F2A] bg-background-secondary">
            {{ data_get($step, 'title') }}
          </h2>
        @endif

        @if (filled(data_get($step, 'description')))
          <p class="mt-4 max-w-[560px] text-center text-[14px] lg:text-[15px] leading-[24px] text-primary/80">{{ data_get($step, 'description') }}</p>
        @endif

        @if ($branches->isNotEmpty())
          <div class="hidden md:flex w-full max-w-[560px] justify-around mt-3 text-primary" aria-hidden="true">
            @foreach ($branches as $branchIndex => $branch)
              @php($tilt = $branches->count() === 1 ? 0 : ($branchIndex === 0 ? 45 : ($branchIndex === $branches->count() - 1 ? -45 : 0)))
              <svg class="w-7 h-7" style="transform: rotate({{ $tilt }}deg)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M12 3v17M5 13l7 7 7-7"/></svg>
            @endforeach
          </div>

          <div class="grid grid-cols-1 md:grid-cols-{{ min($branches->count(), 3) }} gap-10 md:gap-12 w-full mt-6 md:mt-4">
            @foreach ($branches as $branch)
              <div class="flex flex-col" data-order-branch>
                @if (filled(data_get($branch, 'title')))
                  <h3 class="text-center text-[15px] lg:text-[16px] font-bold uppercase tracking-wide mb-4">{{ data_get($branch, 'title') }}</h3>
                @endif
                @php($stages = OrderingProcessContent::flowStages((string) data_get($branch, 'flow', '')))
                @if ($stages !== [])
                  <p class="flex flex-wrap items-center justify-center gap-x-2 gap-y-1 font-charm font-bold text-[17px] lg:text-[19px] mb-4">
                    @foreach ($stages as $stageIndex => $stage)
                      @if ($stageIndex > 0)
                        <svg class="w-4 h-4 shrink-0 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M3 12h16M14 7l5 5-5 5"/></svg>
                      @endif
                      <span>{{ $stage }}</span>
                    @endforeach
                  </p>
                @endif
                @if (filled(data_get($branch, 'description')))
                  <p class="text-[14px] lg:text-[15px] leading-[26px] text-primary/80 text-justify">{{ data_get($branch, 'description') }}</p>
                @endif
              </div>
            @endforeach
          </div>
        @endif

        @unless ($loop->last)
          <svg class="w-7 h-7 my-5 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M12 3v17M5 13l7 7 7-7"/></svg>
        @endunless
      </li>
    @endforeach
  </ol>
</div>
