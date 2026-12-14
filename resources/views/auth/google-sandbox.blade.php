<x-layouts.auth title="Masuk dengan Google" heading="Pilih akun Google" subheading="Lanjutkan ke PasarKita tanpa perlu verifikasi OTP email.">
    <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-dashed border-accent/50 bg-accent-soft p-3.5 text-xs text-accent">
        <x-icon name="info" class="mt-0.5 h-4 w-4 shrink-0" />
        <p><b>Mode Simulasi Google OAuth:</b> Kredensial Google Cloud belum diisi di <code>.env</code>, sehingga Anda dapat mencoba alur login Google (bypass OTP) secara langsung di sini.</p>
    </div>

    {{-- Pilihan cepat akun Google --}}
    <div class="space-y-2.5">
        @foreach ($presets as $p)
            <form method="POST" action="{{ route('google.sandbox.login') }}">
                @csrf
                <input type="hidden" name="name" value="{{ $p['name'] }}">
                <input type="hidden" name="email" value="{{ $p['email'] }}">
                <button class="flex w-full items-center gap-3 rounded-2xl bg-card p-3.5 text-left ring-1 ring-line transition hover:bg-canvas hover:ring-primary/50">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-soft text-sm font-bold text-primary">
                        {{ substr($p['name'], 0, 1) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-ink">{{ $p['name'] }}</p>
                        <p class="truncate text-xs text-stone-500">{{ $p['email'] }}</p>
                        <p class="mt-0.5 truncate text-[11px] text-accent">{{ $p['note'] }}</p>
                    </div>
                    <x-icon name="google" class="h-5 w-5 shrink-0" />
                </button>
            </form>
        @endforeach
    </div>

    <div class="my-6 flex items-center gap-3 text-xs text-stone-400">
        <span class="h-px flex-1 bg-line"></span>atau gunakan akun Google lain<span class="h-px flex-1 bg-line"></span>
    </div>

    {{-- Form akun Google kustom --}}
    <form method="POST" action="{{ route('google.sandbox.login') }}" class="space-y-3.5">
        @csrf
        <div>
            <label class="label">Nama Lengkap</label>
            <input name="name" value="{{ old('name') }}" required class="input @error('name') input-error @enderror" placeholder="Contoh: Dewi Anggraini">
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label">Email Google</label>
            <input type="email" name="email" value="{{ old('email') }}" required class="input @error('email') input-error @enderror" placeholder="nama@gmail.com">
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-primary btn-lg w-full">
            <x-icon name="google" class="h-5 w-5 rounded-full bg-white p-0.5" /> Lanjutkan dengan Google
        </button>
    </form>

    <x-slot:footer>
        <a href="{{ route('login') }}" class="inline-flex items-center gap-1 font-semibold text-primary hover:underline">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke halaman masuk
        </a>
    </x-slot:footer>
</x-layouts.auth>
