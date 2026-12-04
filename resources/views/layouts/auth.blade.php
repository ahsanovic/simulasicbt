<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title ?? 'Masuk - Simulasi CBT'])
    <style>
        @keyframes auth-drift-a { 0%, 100% { transform: translate3d(0, 0, 0) scale(1); } 50% { transform: translate3d(6vw, 5vh, 0) scale(1.12); } }
        @keyframes auth-drift-b { 0%, 100% { transform: translate3d(0, 0, 0) scale(1); } 50% { transform: translate3d(-7vw, -4vh, 0) scale(1.08); } }
        @keyframes auth-rise { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: translateY(0); } }
        .auth-blob-a { animation: auth-drift-a 22s ease-in-out infinite; }
        .auth-blob-b { animation: auth-drift-b 26s ease-in-out infinite; }
        .auth-rise { animation: auth-rise 0.7s cubic-bezier(0.16, 1, 0.3, 1) both; }
        .auth-rise-2 { animation-delay: 0.08s; }
        .auth-rise-3 { animation-delay: 0.16s; }
        /* Phones: while a testimonial card slides across the swipeable strip its text drifts a little inside it. */
        @keyframes wall-shift { from { transform: translateX(10px); } to { transform: translateX(-10px); } }
        @supports (animation-timeline: view()) {
            @media (max-width: 1023.98px) {
                .wall-card-inner { animation: wall-shift linear both; animation-timeline: view(inline); animation-range: cover; }
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .auth-blob-a, .auth-blob-b, .auth-rise, .wall-card-inner { animation: none; }
        }
    </style>
</head>
<body x-data="loginParallax" class="relative min-h-screen overflow-x-hidden bg-[#f5f4fa] antialiased">
    {{-- Soft aurora background --}}
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
        {{-- Farthest layer: moves with the pointer, opposite to the cards (see resources/js/login-parallax.js). --}}
        <div data-depth="-2.4" class="absolute inset-0">
            <div class="auth-blob-a absolute -left-[10%] -top-[15%] h-[55vmax] w-[55vmax] rounded-full bg-[radial-gradient(circle,rgba(129,140,248,0.55),transparent_65%)] blur-3xl"></div>
            <div class="auth-blob-b absolute -bottom-[20%] -right-[10%] h-[50vmax] w-[50vmax] rounded-full bg-[radial-gradient(circle,rgba(244,172,214,0.5),transparent_65%)] blur-3xl"></div>
            <div class="auth-blob-a absolute left-[40%] top-[45%] h-[30vmax] w-[30vmax] rounded-full bg-[radial-gradient(circle,rgba(253,214,170,0.45),transparent_65%)] blur-3xl"></div>
        </div>
        <div class="absolute inset-0 opacity-[0.35] mix-blend-multiply" style="background-image:url('data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22160%22 height=%22160%22%3E%3Cfilter id=%22n%22%3E%3CfeTurbulence type=%22fractalNoise%22 baseFrequency=%220.8%22 numOctaves=%222%22 stitchTiles=%22stitch%22/%3E%3CfeColorMatrix values=%220 0 0 0 0.4 0 0 0 0 0.4 0 0 0 0 0.45 0 0 0 0.18 0%22/%3E%3C/filter%3E%3Crect width=%22100%25%22 height=%22100%25%22 filter=%22url(%23n)%22/%3E%3C/svg%3E')"></div>
    </div>

    {{-- Mode Sedang Ujian: the testimonial panel gives way to the closure notice. --}}
    @php
        $locked = \App\Support\ExamLockdown::active();
        $wall = $locked ? [] : app(\App\Services\TestimonialService::class)->featuredForLogin();
        $reopensAt = $locked ? \App\Support\ExamLockdown::reopensAt() : null;
        $hasAside = $locked || $wall !== [];
    @endphp

    <main @class([
        'mx-auto grid min-h-screen w-full items-center gap-12 px-5 py-10',
        'max-w-[26rem]' => ! $hasAside,
        'max-w-6xl lg:grid-cols-[minmax(0,1fr)_26rem] lg:gap-20' => $hasAside,
    ])>
        <div class="w-full lg:order-2">
            <header class="auth-rise">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/jatimlogo.png') }}" alt="Pemerintah Provinsi Jawa Timur" class="h-9 w-auto object-contain">
                    <img src="{{ asset('images/bkdlogo.png') }}" alt="BKD Provinsi Jawa Timur" class="h-9 w-auto object-contain">
                </div>
                @if ($locked)
                    <p class="mt-9 text-sm font-medium text-slate-500">{{ \App\Support\ExamLockdown::BRAND }}</p>
                    <h1 class="mt-2 text-balance text-[1.9rem] font-extrabold leading-[1.08] tracking-[-0.03em] text-slate-900 sm:text-[2.25rem]">Masuk Ujian</h1>
                    <p class="mt-3 text-sm text-slate-500">Khusus peserta ujian dan admin.</p>
                @else
                    <p class="mt-9 text-sm font-medium text-slate-500">Dari BKD Provinsi Jawa Timur</p>
                    <h1 class="mt-2 text-balance text-[1.9rem] font-extrabold leading-[1.08] tracking-[-0.03em] text-slate-900 sm:text-[2.25rem]">
                        Platform Latihan Soal CASN Gratis
                        <span class="text-slate-400">dari Pemprov Jatim untuk Semua.</span>
                    </h1>
                    <p class="mt-3 text-sm text-slate-500">Simulasi SKD, drill soal, dan rapor kesiapan berbasis AI. Tanpa biaya, tanpa syarat berbelit.</p>
                @endif
            </header>

            <div class="auth-rise auth-rise-2 mt-8 rounded-[28px] border border-white/70 bg-white/65 p-6 shadow-[0_1px_0_rgba(255,255,255,0.8)_inset,0_24px_60px_-24px_rgba(79,70,229,0.25)] backdrop-blur-xl sm:p-7">
                {{ $slot }}
            </div>

            <footer class="mt-8 text-center text-[11px] leading-relaxed text-slate-400 lg:text-left">
                @unless ($locked)
                    Kunci jawaban &amp; pembahasan · Waktu ujian real-time · Rapor berbasis AI<br>
                @endunless
                © {{ date('Y') }} BKD Provinsi Jawa Timur
            </footer>
        </div>

        @if ($locked)
            <section aria-label="Pemberitahuan ujian" class="auth-rise auth-rise-3 min-w-0 lg:order-1 lg:py-6">
                <p class="inline-flex items-center gap-2 rounded-full bg-amber-500/10 px-3 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-600/15">
                    <span class="relative flex h-2 w-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-400 opacity-75"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-amber-500"></span>
                    </span>
                    Sedang Berlangsung Ujian
                </p>
                <h2 class="mt-5 max-w-xl text-balance text-3xl font-extrabold leading-[1.05] tracking-[-0.03em] text-slate-900 sm:text-4xl">
                    Latihan ditutup sementara <span class="text-slate-400">karena ada ujian.</span>
                </h2>
                <p class="mt-4 max-w-md text-sm leading-relaxed text-slate-600">
                    Layanan sedang dipakai untuk pelaksanaan <span class="font-semibold text-slate-900">{{ \App\Support\ExamLockdown::BRAND }}</span>, jadi simulasi dan drill soal belum bisa dibuka.
                </p>

                <div class="mt-6 max-w-md rounded-3xl border border-white/70 bg-white/70 p-6 shadow-[0_18px_40px_-24px_rgba(79,70,229,0.3)] backdrop-blur-xl">
                    <p class="text-xs font-semibold text-slate-500">Dibuka kembali</p>
                    @if ($reopensAt)
                        <p class="mt-1.5 text-2xl font-extrabold leading-tight tracking-[-0.02em] text-slate-900">
                            {{ $reopensAt->locale('id')->translatedFormat('l, j F Y') }}
                        </p>
                        <p class="mt-0.5 text-2xl font-extrabold leading-tight tracking-[-0.02em] text-indigo-600">
                            pukul {{ $reopensAt->format('H:i') }} WIB
                        </p>
                        @if ($reopensAt->isFuture())
                            <p class="mt-3 text-xs text-slate-500">Sekitar {{ $reopensAt->locale('id')->diffForHumans(['parts' => 2, 'short' => false, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) }} lagi</p>
                        @endif
                    @else
                        <p class="mt-1.5 text-2xl font-extrabold leading-tight tracking-[-0.02em] text-slate-900">Akan diumumkan kemudian</p>
                    @endif
                </div>

                @if ($message = \App\Support\ExamLockdown::message())
                    <p class="mt-4 max-w-md whitespace-pre-line rounded-2xl bg-white/60 px-4 py-3 text-sm text-slate-700 ring-1 ring-white/70">{{ $message }}</p>
                @endif
            </section>
        @elseif ($wall !== [])
            <section aria-label="Cerita peserta" class="auth-rise auth-rise-3 min-w-0 lg:order-1 lg:py-6">
                <h2 data-depth="0.3" class="max-w-xl text-balance text-3xl font-extrabold leading-[1.05] tracking-[-0.03em] text-slate-900 sm:text-4xl">
                    Kata Mereka <span class="text-slate-400">dari Pejuang CASN</span>
                </h2>

                {{-- Mobile: swipeable strip. Desktop: two staggered columns. --}}
                <ul class="-mx-5 mt-6 flex snap-x snap-mandatory gap-3 overflow-x-auto px-5 pb-3 [scrollbar-width:none] lg:mx-0 lg:grid lg:grid-cols-2 lg:items-start lg:gap-4 lg:overflow-visible lg:px-0 lg:pb-0 [&::-webkit-scrollbar]:hidden">
                    {{-- Desktop pointer depth per card: nearer cards (bigger number) travel farther. --}}
                    @php $depths = [0.7, 1.1, 0.9, 1.4, 0.6, 1.2]; @endphp
                    @foreach ($wall as $i => $item)
                        <li data-depth="{{ $depths[$i % count($depths)] }}" @class([
                            'w-[82%] shrink-0 snap-center rounded-3xl border border-white/70 bg-white/70 p-5 shadow-[0_18px_40px_-24px_rgba(79,70,229,0.3)] backdrop-blur-xl sm:w-[60%] lg:w-auto lg:shrink',
                            'lg:mt-8' => $i % 2 === 1,
                        ])>
                            <div class="wall-card-inner">
                                @if ($item['rating'])
                                    <x-star-rating :rating="$item['rating']" size="sm" />
                                @endif
                                <p class="mt-3 text-sm leading-relaxed text-slate-700">“{{ $item['story'] }}”</p>
                                <div class="mt-4 flex items-center gap-3">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-900 text-[11px] font-bold text-white">{{ $item['initials'] }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-semibold text-slate-900">{{ $item['name'] }}</p>
                                        <p class="truncate text-[11px] text-slate-400">{{ $item['subtitle'] }}</p>
                                    </div>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </main>
    @livewireScripts
</body>
</html>
