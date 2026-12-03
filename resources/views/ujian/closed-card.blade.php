{{-- Card body of the Mode Sedang Ujian closure page (rendered inside layouts.auth). --}}
@auth
    <div class="space-y-4 text-center">
        <p class="text-sm text-slate-600">Kamu sedang masuk sebagai akun latihan. Keluar dulu untuk masuk sebagai peserta ujian.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="inline-flex w-full items-center justify-center rounded-2xl bg-slate-900 px-4 py-3.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-slate-900/20">Keluar</button>
        </form>
    </div>
@else
    <div class="space-y-4 text-center">
        <p class="text-sm text-slate-600">Peserta ujian, silakan masuk lewat halaman berikut.</p>
        <a href="{{ route('ujian.login') }}" class="inline-flex w-full items-center justify-center rounded-2xl bg-slate-900 px-4 py-3.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-slate-900/20">Masuk Ujian</a>
    </div>
@endauth
