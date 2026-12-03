<div class="space-y-5">
    <x-ui.flash-toast />

    {{-- Primary: Google --}}
    <div>
        <a href="{{ route('auth.google.redirect') }}"
           class="group block rounded-[1.15rem] bg-gradient-to-r from-[#4285F4] via-[#EA4335] via-[45%] to-[#34A853] p-[2px] shadow-[0_16px_40px_-14px_rgba(66,133,244,0.65)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_22px_48px_-14px_rgba(66,133,244,0.8)] focus:outline-none focus-visible:ring-4 focus-visible:ring-indigo-500/30 active:translate-y-0">
          <span class="flex w-full items-center justify-center gap-3 rounded-[1.05rem] bg-white px-5 py-[1.15rem] text-[1.05rem] font-extrabold tracking-tight text-slate-900 transition group-hover:bg-white/95">
            <svg class="h-7 w-7 shrink-0 transition-transform duration-300 group-hover:scale-110" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 01-2.2 3.32v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.1z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
            </svg>
            Lanjutkan dengan Google
          </span>
        </a>
        <p class="mt-2.5 text-center text-xs text-slate-500">Untuk masyarakat umum (bukan pegawai Pemprov Jatim)</p>
    </div>

    {{-- Secondary: username / NIP, hidden until asked for so the public does not think they must register first. --}}
    <div x-data="{ open: @js($errors->has('login') || $errors->has('password') || filled($login)) }" class="space-y-5">
    <div class="relative py-1" x-show="!open">
        <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-200/70"></div></div>
        <div class="relative flex justify-center text-xs font-medium text-slate-400"><span class="rounded-full bg-[#f3f2f9] px-3">atau</span></div>
    </div>

    <div x-show="!open">
        <button type="button" @click="open = true; $nextTick(() => $refs.loginInput.focus())" class="flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-slate-900/25 active:scale-[0.99]">
            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v8a2 2 0 002 2h4M15 8l4 4m0 0l-4 4m4-4H9"/></svg>
            Masuk menggunakan NIP
        </button>
        <p class="mt-2 text-center text-xs text-slate-400">Untuk pegawai Pemprov Jatim yang sudah punya akun</p>
    </div>

    <div x-show="open" x-cloak x-transition.opacity.duration.250ms class="space-y-5">
    <div class="relative py-1">
        <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-200/70"></div></div>
        <div class="relative flex justify-center text-xs font-medium text-slate-400"><span class="rounded-full bg-[#f3f2f9] px-3">atau masuk dengan NIP</span></div>
    </div>

    <div class="space-y-3.5">
        <div>
            <label for="login" class="mb-1 block text-xs font-semibold text-slate-500">Username atau NIP</label>
            <input id="login" x-ref="loginInput" type="text" wire:model="login" autocomplete="username" class="ui-input rounded-xl border-slate-200/80 bg-white/60 px-3.5 py-2.5 text-sm shadow-none" placeholder="Masukkan username atau NIP">
            @error('login') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div x-data="{ showPassword: false }">
            <label for="password" class="mb-1 block text-xs font-semibold text-slate-500">Password</label>
            <div class="relative">
                <input id="password" :type="showPassword ? 'text' : 'password'" wire:model="password" autocomplete="current-password" class="ui-input rounded-xl border-slate-200/80 bg-white/60 px-3.5 py-2.5 pr-11 text-sm shadow-none" placeholder="••••••••">
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 transition hover:text-slate-600"
                    :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                >
                    <svg x-show="!showPassword" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <svg x-show="showPassword" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                    </svg>
                </button>
            </div>
            @error('password') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <label class="flex cursor-pointer items-center gap-2.5 text-xs font-medium text-slate-500">
            <input type="checkbox" wire:model="remember" class="h-4 w-4 rounded-md border-slate-300 text-slate-900 focus:ring-slate-900/20">
            Ingat saya
        </label>

        <button type="button" wire:click="authenticate" wire:loading.attr="disabled" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900/90 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-900 focus:outline-none focus-visible:ring-4 focus-visible:ring-slate-900/20 active:scale-[0.99] disabled:opacity-60">
            <svg class="h-4 w-4 shrink-0 animate-spin" wire:loading wire:target="authenticate" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
            <span wire:loading.remove wire:target="authenticate">Masuk</span>
            <span wire:loading wire:target="authenticate">Memproses...</span>
        </button>
    </div>

    <p class="text-center text-sm text-slate-600">
        Pegawai Pemprov Jatim belum punya akun?
        <button type="button" wire:click="openRegisterModal" class="font-semibold text-slate-900 underline decoration-slate-300 underline-offset-4 transition hover:decoration-slate-900">Daftar di sini</button>
    </p>

    <div class="text-center">
        <button type="button" @click="open = false" class="text-xs font-medium text-slate-400 transition hover:text-slate-700">
            ← Tutup form NIP
        </button>
    </div>
    </div>
    </div>

    @include('livewire.auth.register-modal')
</div>
