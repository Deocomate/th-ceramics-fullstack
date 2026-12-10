@props(['showroomImages' => null])

@php
  $slides = collect($showroomImages ?? [])->values();
  if ($slides->isEmpty()) {
      $slides = collect(['assets/images/showroom-01.webp', 'assets/images/showroom-02.webp']);
  }
@endphp

<!-- Room Display Content (Symmetrical) -->
<section
  class="w-full max-w-[1920px] px-6 lg:px-[8%] 2xl:pr-[12.5%] mx-auto pb-16 lg:pb-32 lg:pt-8 grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-10 xl:gap-20 items-center overflow-hidden text-white"
>
  <!-- Left: Slider Image -->
  <div
    class="lg:col-span-7 relative h-auto pr-0 xl:pr-10 order-2 lg:order-1 z-20 mx-0 overflow-hidden md:overflow-visible"
    data-aos="fade-right"
  >
    <div
      class="swiper showroomSwiper2 h-[400px] md:h-[500px] lg:h-[600px] relative w-full overflow-visible md:[clip-path:inset(-100px_-20px_-100px_-100vw)] lg:[clip-path:inset(-50px_-40px_-50px_-100vw)] xl:[clip-path:inset(-50px_-60px_-50px_-100vw)]"
    >
      <div class="swiper-wrapper flex flex-row">
        @foreach ($slides->reverse()->values() as $index => $slide)
        <div class="swiper-slide w-[85%] sm:w-[75%] h-full {{ $index === 0 ? 'ml-auto' : '' }}">
          <img
            src="{{ \App\Support\AssetPath::url($slide, 'assets/images/showroom-01.webp') }}"
            alt="Phòng trưng bày {{ $index + 1 }}"
            class="w-full h-full object-cover shadow-2xl"
          />
        </div>
        @endforeach
      </div>
    </div>
  </div>

  <!-- Right: Text Info -->
  <div
    class="lg:col-span-5 flex flex-col gap-6 relative z-10 order-1 lg:order-2 justify-self-end text-white"
    data-aos="fade-left"
  >
    <h2 class="font-arima text-3xl md:text-4xl lg:text-[48px] font-medium leading-[1.2] text-white">Phòng trưng bày</h2>

    <div class="h-[1px] w-[100%] lg:mr-[20%] lg:w-[160%] lg:-ml-[80%] bg-white/20 mb-8 lg:mb-16 relative z-[-1]"></div>

    <div class="w-[85%] md:w-full mx-auto md:mx-0 flex flex-col gap-5 text-xs mb-8 text-white">
      <div class="grid grid-cols-[100px_1fr] md:grid-cols-[100px_1fr] gap-4 items-start">
        <span class="font-medium tracking-[0.1em] uppercase text-xs mt-[3px] text-white">ĐỊA CHỈ</span>
        <span class="font-semibold text-sm leading-snug w-full max-w-[320px] text-white">18 Giang Cao, Bát Tràng, Gia Lâm, Hà Nội</span>
      </div>
      <div class="grid grid-cols-[100px_1fr] md:grid-cols-[100px_1fr] gap-4 items-center mt-2">
        <span class="font-medium tracking-[0.1em] uppercase text-xs text-white">ĐIỆN THOẠI</span>
        <span class="font-semibold text-sm text-white">0966 55 8808</span>
      </div>
    </div>

    <div class="flex flex-col gap-5 w-full mx-auto md:mx-0 max-w-[335px] md:max-w-[360px]">
      <a
        href="tel:0966558808"
        class="bg-gradient-to-r from-[#C76E00] via-[#DF8828] to-[#E79735] hover:from-secondary hover:to-[#DF8828] text-white flex flex-col items-center justify-center py-4 px-8 min-w-[180px] w-full transition-colors shadow-lg"
      >
        <img
          src="{{ asset('assets/images/phone.svg') }}"
          alt=""
          class="mb-1.5 shrink-0 brightness-0 invert"
        />
        <span class="font-extrabold text-[13px]">Liên hệ ngay</span>
      </a>
      <a
        href="{{ $globalContact?->zalo_link ?: 'https://zalo.me/0966558808' }}"
        target="_blank"
        rel="noopener noreferrer"
        class="bg-[#0068FF] hover:bg-[#0057d6] text-white flex flex-col items-center justify-center py-4 px-8 min-w-[180px] w-full transition-colors shadow-lg"
      >
        <img
          src="{{ asset('assets/images/zalo-icon.svg') }}"
          alt=""
          class="mb-1.5 shrink-0 w-6 h-6 rounded-md ring-1 ring-white"
        />
        <span class="font-extrabold text-[13px]">Chat Zalo</span>
      </a>
      <a
        href="https://maps.google.com/?q=18+Giang+Cao,+Bat+Trang,+Gia+Lam,+Ha+Noi"
        target="_blank"
        class="bg-primary hover:bg-[#3d3f38] text-white flex flex-col items-center justify-center py-4 px-8 min-w-[180px] w-full transition-colors border-2 border-[#DF8828]"
      >
        <img
          src="{{ asset('assets/images/direction.svg') }}"
          alt=""
          class="mb-1.5 shrink-0"
        />
        <span class="font-extrabold text-[13px]">Đường đi</span>
      </a>
    </div>
  </div>
</section>
