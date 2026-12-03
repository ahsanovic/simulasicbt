@php
    $firstName = \Illuminate\Support\Str::of(auth()->user()->name)->lower()->title()->words(2, '');
    $pillarTone = [
        'aman' => ['bar' => 'bg-emerald-500', 'text' => 'text-emerald-700', 'chip' => 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'cukup' => ['bar' => 'bg-amber-500', 'text' => 'text-amber-700', 'chip' => 'bg-amber-50 text-amber-800 ring-amber-200'],
        'kritis' => ['bar' => 'bg-rose-500', 'text' => 'text-rose-700', 'chip' => 'bg-rose-50 text-rose-700 ring-rose-200'],
    ];
    $otherExams = $featuredExam ? $exams->where('id', '!=', $featuredExam->id)->take(2) : collect();
    $chip = 'inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-primary-300 hover:text-primary-700';
@endphp

<div class="min-h-screen bg-slate-50">
    <main class="mx-auto max-w-screen-2xl px-4 py-6 sm:px-6 sm:py-10 lg:px-8">
        <x-ui.flash-toast />

        {{-- Greeting + status --}}
        <header class="mb-7 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-[0.12em] text-primary-600">Dashboard Peserta</p>
                <h1 class="mt-1.5 text-balance text-3xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl">
                    Halo, {{ $firstName }}. <span class="text-slate-400">Siap latihan hari ini?</span>
                </h1>
                <p class="mt-2 max-w-2xl text-sm text-slate-500 sm:text-base">
                    @if ($devotionProgress['is_max_tier'])
                        Kasta tertinggi sudah Anda capai. Terus kumpulkan XP dan jadilah inspirasi pejuang CPNS lainnya.
                    @elseif (! $hasHistory)
                        Selesaikan simulasi pertama untuk mendapat <strong class="font-bold text-slate-800">+{{ \App\Services\GamificationService::EXAM_PASS_XP_REWARD }} XP</strong> dan mulai naik pangkat.
                    @else
                        <strong class="font-bold text-slate-800">{{ number_format($devotionProgress['xp_to_next']) }} XP</strong> lagi menuju <strong class="font-bold text-slate-800">{{ $devotionProgress['next_badge']['label'] }}</strong>. Setiap simulasi selesai memberi <strong class="font-bold text-slate-800">+{{ \App\Services\GamificationService::EXAM_PASS_XP_REWARD }} XP</strong>.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="#devotion-badge-card" class="{{ $chip }}">
                    <svg class="h-4 w-4 text-amber-500" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2l2.4 7.4H22l-6.2 4.5 2.4 7.4L12 17l-6.2 4.3 2.4-7.4L2 9.4h7.6z"/></svg>
                    <span class="tabular-nums">{{ number_format($totalXp) }} XP</span>
                </a>
                <a href="{{ route('peserta.shop.index') }}" wire:navigate class="{{ $chip }}">
                    <x-ui.coin-icon class="h-4 w-4 shrink-0 text-amber-500" />
                    <span class="tabular-nums">{{ number_format($coinBalance) }} koin</span>
                </a>
                @if ($dailyStreakInfo['streak'] > 0)
                    <span class="{{ $chip }} hover:border-slate-200 hover:text-slate-700" title="Pengali XP konsistensi harian">
                        <svg class="h-4 w-4 text-orange-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/></svg>
                        {{ $dailyStreakInfo['streak'] }} hari · {{ $dailyStreakInfo['multiplier_label'] }} XP
                    </span>
                @endif
                @if ($flashcardDueCount > 0)
                    <a href="{{ route('peserta.kartu-sakti.index') }}" wire:navigate class="{{ $chip }} border-amber-200 bg-amber-50 text-amber-800">
                        <span aria-hidden="true">✨</span> {{ $flashcardDueCount }} kartu due
                    </a>
                @endif
                <a href="{{ route('peserta.rencana-belajar.index') }}" wire:navigate class="{{ $chip }}">
                    <svg class="h-4 w-4 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    @if ($plannerActiveCount > 0)
                        {{ $plannerCompletedToday }} selesai · {{ $plannerActiveCount }} rencana
                    @else
                        Rencana Belajar
                    @endif
                </a>
            </div>
        </header>

        {{-- Three main actions: simulasi, drill, ringkasan AI --}}
        <section aria-label="Mulai belajar" class="mb-10 grid gap-4 lg:grid-cols-12 lg:gap-5">

            {{-- 1. Ujian simulasi --}}
            <article class="flex flex-col rounded-3xl bg-slate-900 p-7 text-white sm:p-10 lg:col-span-7 lg:row-span-2">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-400">Ujian Simulasi</span>
                    <a href="{{ route('peserta.simulasi.index') }}" wire:navigate class="text-xs font-medium text-slate-400 transition hover:text-white">Semua simulasi →</a>
                </div>

                @if ($featuredExam)
                    <div class="my-auto py-16">
                        @if ($featuredExam->in_progress_attempt)
                            <p class="mb-3 inline-flex items-center gap-2 text-xs font-medium text-amber-300">
                                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-amber-300"></span> Sedang berjalan
                            </p>
                        @endif
                        <h2 class="text-balance text-3xl font-extrabold leading-[1.1] tracking-tight sm:text-4xl">{{ $featuredExam->title }}</h2>

                        <p class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-400">
                            <span>{{ $featuredExam->duration_minutes }} menit</span>
                            <span aria-hidden="true">·</span>
                            <span>{{ $featuredExam->questions_count }} soal</span>
                            @if ($featuredExam->best_score !== null)
                                <span aria-hidden="true">·</span>
                                <span>Terbaik <x-exam-score :value="$featuredExam->best_score" /></span>
                            @endif
                        </p>

                        <div class="mt-8 flex flex-wrap items-center gap-x-5 gap-y-3">
                            <button wire:click="startExam({{ $featuredExam->id }})"
                                    @disabled(! $featuredExam->isAvailable())
                                    class="group inline-flex items-center gap-2 rounded-xl bg-white px-6 py-3 text-base font-bold text-slate-900 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-4 focus-visible:ring-white/30 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50">
                                @if ($featuredExam->in_progress_attempt)
                                    Lanjutkan Simulasi
                                @elseif ($featuredExam->attempt_count > 0)
                                    Ulangi Simulasi
                                @else
                                    Mulai Simulasi
                                @endif
                                <span aria-hidden="true" class="transition group-hover:translate-x-0.5">→</span>
                            </button>
                            @if ($otherExams->isNotEmpty())
                                <a href="#ujian-tersedia" class="text-sm font-medium text-slate-400 transition hover:text-white">+{{ $exams->count() - 1 }} simulasi lainnya</a>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="my-auto py-16">
                        <h2 class="text-2xl font-extrabold tracking-tight">Belum ada simulasi tersedia</h2>
                        <p class="mt-2 max-w-md text-sm text-slate-400">Simulasi akan muncul di sini begitu dipublikasikan. Sambil menunggu, asah materi lewat drill soal.</p>
                    </div>
                @endif
            </article>

            {{-- 2. Drill soal --}}
            <article class="flex flex-col rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7 lg:col-span-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        </span>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.12em] text-emerald-600"><span class="mr-1 font-mono">02</span>Drill Soal</p>
                            <h2 class="text-lg font-extrabold tracking-tight text-slate-900">Asah materi yang lemah</h2>
                        </div>
                    </div>
                </div>

                <p class="mt-3 text-sm text-slate-500">
                    @if ($weakestPillar)
                        Nilai {{ strtoupper($weakestPillar) }} paling rendah. Mulai dari sana, latihan singkat tanpa menunggu simulasi penuh.
                    @else
                        Latihan singkat per materi, kapan saja, tanpa menunggu simulasi penuh.
                    @endif
                </p>

                <div class="mt-5 grid grid-cols-3 gap-2.5">
                    @foreach (['twk' => 'TWK', 'tiu' => 'TIU', 'tkp' => 'TKP'] as $code => $label)
                        @php
                            $pillar = $pillars[$code] ?? null;
                            $tone = $pillarTone[$pillar['status'] ?? ''] ?? null;
                        @endphp
                        <a href="{{ route('peserta.drill.index', ['mapel' => $code]) }}" wire:navigate
                           @class([
                               'group relative rounded-2xl border p-3.5 transition hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/20',
                               'border-rose-200 bg-rose-50/50' => $weakestPillar === $code,
                               'border-slate-200 bg-slate-50/60 hover:border-emerald-300' => $weakestPillar !== $code,
                           ])>
                            @if ($weakestPillar === $code)
                                <span class="absolute -top-2 left-3 rounded-full bg-rose-600 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-white">Prioritas</span>
                            @endif
                            <p class="text-sm font-extrabold tracking-tight text-slate-900">{{ $label }}</p>
                            <p class="mt-1 font-mono text-lg font-semibold tabular-nums {{ $tone['text'] ?? 'text-slate-400' }}">
                                {{ $pillar ? $pillar['percentage'].'%' : '—' }}
                            </p>
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-200">
                                <div class="h-full rounded-full {{ $tone['bar'] ?? 'bg-slate-300' }}" style="width: {{ $pillar['percentage'] ?? 0 }}%"></div>
                            </div>
                        </a>
                    @endforeach
                </div>

                <a href="{{ route('peserta.drill.index', $weakestPillar ? ['mapel' => $weakestPillar] : []) }}" wire:navigate
                   class="group mt-5 inline-flex items-center justify-center gap-2 rounded-2xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-md shadow-emerald-600/20 transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/30 active:scale-[0.98]">
                    {{ $weakestPillar ? 'Drill '.strtoupper($weakestPillar).' sekarang' : 'Mulai Drill Soal' }}
                    <span aria-hidden="true" class="transition group-hover:translate-x-0.5">→</span>
                </a>
            </article>

            {{-- 3. Ringkasan AI --}}
            <article class="relative isolate flex flex-col overflow-hidden rounded-3xl border border-primary-200/70 bg-gradient-to-br from-primary-50 via-white to-violet-50 p-6 shadow-sm sm:p-7 lg:col-span-5">
                <div class="pointer-events-none absolute -right-10 -top-10 -z-10 h-40 w-40 rounded-full bg-violet-300/25 blur-2xl"></div>

                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-primary-600 text-white shadow-md shadow-primary-600/30">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                        </span>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.12em] text-primary-600"><span class="mr-1 font-mono">03</span>Ringkasan AI</p>
                            <h2 class="text-lg font-extrabold tracking-tight text-slate-900">Rapor kesiapan CPNS</h2>
                        </div>
                    </div>
                    @if ($aiGeneratedAt)
                        <span class="shrink-0 text-[11px] font-medium text-slate-400">{{ $aiGeneratedAt->diffForHumans() }}</span>
                    @endif
                </div>

                @if (! $hasHistory)
                    <p class="mt-4 text-sm text-slate-600">Selesaikan satu simulasi dan AI akan membaca pola jawaban Anda: materi lemah, manajemen waktu, dan langkah belajar berikutnya.</p>
                    <a href="#ujian-tersedia" class="mt-5 inline-flex items-center justify-center gap-2 rounded-2xl border border-primary-200 bg-white px-5 py-3 text-sm font-bold text-primary-700 transition hover:bg-primary-50">
                        Kerjakan simulasi pertama ↓
                    </a>
                @else
                    @if ($pillars !== [])
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ($pillars as $code => $pillar)
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $pillarTone[$pillar['status']]['chip'] ?? 'bg-slate-50 text-slate-600 ring-slate-200' }}">
                                    {{ $pillar['label'] }}
                                    <span class="font-mono tabular-nums">{{ $pillar['percentage'] }}%</span>
                                    <span class="font-medium opacity-80">· {{ $pillar['status_label'] }}</span>
                                </span>
                            @endforeach
                        </div>
                    @endif

                    @if ($aiExcerpt)
                        <blockquote class="mt-4 rounded-2xl border border-primary-100 bg-white/80 p-4 text-sm leading-relaxed text-slate-700">
                            {{ $aiExcerpt }}
                        </blockquote>
                        <a href="{{ route('peserta.evaluasi') }}" wire:navigate
                           class="group mt-5 inline-flex items-center justify-center gap-2 rounded-2xl bg-primary-600 px-5 py-3 text-sm font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-500/30 active:scale-[0.98]">
                            Buka rapor lengkap
                            <span aria-hidden="true" class="transition group-hover:translate-x-0.5">→</span>
                        </a>
                    @else
                        <p class="mt-4 text-sm text-slate-600">Ada hasil simulasi baru. Buat ringkasan AI untuk melihat analisis kelemahan dan rekomendasi belajar terbaru.</p>
                        <a href="{{ route('peserta.evaluasi') }}" wire:navigate
                           class="group mt-5 inline-flex items-center justify-center gap-2 rounded-2xl bg-primary-600 px-5 py-3 text-sm font-bold text-white shadow-md shadow-primary-600/25 transition hover:bg-primary-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-500/30 active:scale-[0.98]">
                            Buat ringkasan AI
                            <span aria-hidden="true" class="transition group-hover:translate-x-0.5">→</span>
                        </a>
                    @endif
                @endif
            </article>
        </section>

        {{-- Progress snapshot --}}
        <div class="mb-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-peserta.formation-matchmaking-summary-card variant="compact" :has-history="$hasHistory" :summary="$formationSummary" />
            <x-peserta.leaderboard-summary-card variant="compact" :ranks="$leaderboardRanks" />
            <x-peserta.devotion-badge-card variant="compact" :progress="$devotionProgress" :streak-info="$dailyStreakInfo" />
        </div>

        {{-- All exams --}}
        <div id="ujian-tersedia" class="mb-5 flex flex-wrap items-end justify-between gap-3 scroll-mt-24">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Ujian Tersedia</h2>
                <p class="mt-0.5 text-sm text-slate-500">Ulangi sebanyak yang Anda mau, setiap hasil tersimpan di riwayat.</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="ui-badge bg-primary-100 text-primary-700">{{ $exams->count() }} ujian</span>
                <a href="{{ route('peserta.simulasi.index') }}" wire:navigate class="text-sm font-semibold text-primary-600 transition hover:text-primary-700">Halaman simulasi →</a>
            </div>
        </div>

        <x-peserta.exam-catalog-list :exams="$exams" />

        {{-- Study tools --}}
        <div class="mt-12">
            <x-peserta.platform-features
                :has-history="$hasHistory"
                :planner-active-count="$plannerActiveCount"
                :planner-completed-today="$plannerCompletedToday"
            />
        </div>

        <livewire:peserta.ghost-race-track />

        <section class="mt-10" aria-labelledby="devotion-detail-heading">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 id="devotion-detail-heading" class="text-lg font-bold text-slate-900">Detail Lencana Pengabdian</h2>
                <span class="text-xs font-medium text-slate-500">Tingkatan pangkat &amp; cara dapat XP</span>
            </div>
            <x-peserta.devotion-badge-card :progress="$devotionProgress" :streak-info="$dailyStreakInfo" />
        </section>
    </main>

    <x-peserta.exam-pin-modal :pin-exam-id="$pinExamId" />

    <x-exam-stress-test-modal :stress-test-exam-id="$stressTestExamId" />
</div>
