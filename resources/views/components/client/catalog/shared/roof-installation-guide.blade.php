@props([
    'hideTitle' => false,
    // Roof types with at least one filled step: ProductInstallationSteps::filled().
    'steps' => [],
])
@php
    use App\Domains\Catalog\Domain\ProductInstallationSteps;
    use App\Support\AssetPath;

    $roofs = collect($steps)->filter()->all();
    $firstRoof = array_key_first($roofs);
@endphp

@if ($roofs !== [])
<section class="w-full {{ $hideTitle ? 'pb-4 pt-0 lg:pb-8 lg:pt-0' : 'pb-4 pt-8 lg:pb-20 lg:pt-20' }} bg-background-secondary" data-roof-installation data-aos="fade-up">
    <div class="w-[85%] max-w-[1320px] mx-auto">
        @unless ($hideTitle)
        <h2 class="text-[20px] md:text-3xl font-semibold text-center text-secondary mb-8 md:mb-12 uppercase">
            HƯỚNG DẪN LẮP ĐẶT
        </h2>
        @endunless

        <div class="flex justify-center mb-8 md:mb-16">
            <div class="flex border-b border-black/10 w-full max-w-[600px]" role="tablist" aria-label="Loại mái">
                @foreach ($roofs as $roof => $roofSteps)
                    @php($isActive = $roof === $firstRoof)
                    <button type="button" role="tab" data-roof-tab="{{ $roof }}" aria-selected="{{ $isActive ? 'true' : 'false' }}"
                        class="flex-1 pb-2 md:pb-4 text-[14px] md:text-2xl font-bold md:font-semibold uppercase border-b-2 md:border-b-4 transition-all text-center font-archivo {{ $isActive ? 'text-secondary border-secondary' : 'text-secondary/50 border-transparent hover:border-secondary/40' }}">
                        {{ mb_strtoupper(ProductInstallationSteps::ROOF_TYPES[$roof] ?? $roof, 'UTF-8') }}
                    </button>
                @endforeach
            </div>
        </div>

        @foreach ($roofs as $roof => $roofSteps)
            <div role="tabpanel" data-roof-panel="{{ $roof }}"
                class="{{ $roof !== $firstRoof ? 'hidden' : '' }} flex overflow-x-auto snap-x snap-mandatory gap-4 pb-6 md:pb-0 w-full md:overflow-visible items-stretch md:items-center [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none] md:flex-row">
                @foreach ($roofSteps as $index => $step)
                    @unless ($loop->first)
                        <div class="hidden md:flex shrink-0 items-center justify-center px-1 lg:px-2" aria-hidden="true">
                            <div class="flex items-center -space-x-1.5 lg:-space-x-2">
                                @foreach ([20, 40, 70, 100] as $opacity)
                                    <img src="{{ asset('assets/images/chevron-right.svg') }}" alt="" class="w-5 lg:w-7 h-auto opacity-{{ $opacity }}" />
                                @endforeach
                            </div>
                        </div>
                    @endunless
                    <div class="w-full shrink-0 snap-center md:flex-1 md:w-auto bg-[#f8f8f8] border border-secondary shadow-sm overflow-hidden" data-roof-step>
                        <div class="flex h-[56px] md:h-24">
                            <div class="w-[48px] md:w-16 lg:w-12 shrink-0 flex items-center justify-center bg-white text-secondary font-bold font-advent text-[36px] leading-[40px] md:text-4xl lg:text-[40px] border-b border-r border-secondary">
                                {{ $index + 1 }}
                            </div>
                            <div class="flex-1 flex items-center px-4 lg:px-8 bg-[#BF7D29] text-white text-[16px] leading-[25px] md:text-[20px] font-semibold md:leading-tight border-b border-secondary">
                                {{ $step['title'] }}
                            </div>
                        </div>
                        <div class="aspect-[6/5] w-full bg-[#f0f0f0] flex items-center justify-center overflow-hidden">
                            @if ($step['image'])
                                <img src="{{ AssetPath::url($step['image']) }}" loading="lazy"
                                    alt="Bước {{ $index + 1 }} thi công {{ ProductInstallationSteps::ROOF_TYPES[$roof] ?? '' }}: {{ $step['title'] }}"
                                    class="w-full h-full object-cover border-t border-secondary" />
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</section>
@endif
