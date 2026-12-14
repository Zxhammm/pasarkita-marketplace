<x-layouts.auth title="Masuk" heading="Selamat datang kembali 👋" subheading="Masuk untuk melanjutkan belanja di PasarKita.">
    <form method="POST" action="{{ route('login') }}" class="space-y-4"
          x-data="{
              identifier: @js(old('identifier', '')),
              password: '',
              show: false,
              submitting: false
          }"
          @submit="submitting = true">
        @csrf

        <div class="group">
            <label class="label transition-colors group-focus-within:text-primary" for="identifier">Username, Email, atau No. HP</label>
            <div class="relative">
                <x-icon name="user" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400 transition-all duration-200 group-focus-within:scale-110 group-focus-within:text-primary" />
                <input id="identifier" name="identifier" x-model="identifier" required autofocus
                       class="input pl-10 @error('identifier') input-error @enderror" placeholder="mis. budi / budi@mail.com / 0812…">
            </div>
            @error('identifier')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="group">
            <div class="mb-1.5 flex items-center justify-between">
                <label class="label mb-0 transition-colors group-focus-within:text-primary" for="password">Password</label>
                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-primary transition hover:text-primary-hover hover:underline">Lupa password?</a>
            </div>
            <div class="relative">
                <x-icon name="lock" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400 transition-all duration-200 group-focus-within:scale-110 group-focus-within:text-primary" />
                <input id="password" name="password" x-model="password" :type="show ? 'text' : 'password'" required class="input pl-10 pr-10" placeholder="••••••••">
                <button type="button" @click="show = !show"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-stone-400 transition hover:bg-canvas hover:text-ink active:scale-90"
                        :title="show ? 'Sembunyikan password' : 'Lihat password'">
                    <x-icon name="eye" class="h-4 w-4" />
                </button>
            </div>
        </div>

        <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-stone-600 select-none">
            <input type="checkbox" name="remember" class="h-4 w-4 rounded border-line text-primary focus:ring-primary accent-[#2E5A44]">
            <span>Ingat saya di perangkat ini</span>
        </label>

        <button class="btn btn-primary btn-lg w-full" :disabled="submitting">
            <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
            </svg>
            <span x-text="submitting ? 'Sedang masuk…' : 'Masuk'"></span>
            <x-icon x-show="!submitting" name="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
        </button>
    </form>

    <div class="my-5 flex items-center gap-3 text-xs text-stone-400">
        <span class="h-px flex-1 bg-line"></span>
        <span>atau lanjutkan dengan</span>
        <span class="h-px flex-1 bg-line"></span>
    </div>

    <a href="{{ route('google.redirect') }}" class="btn group w-full bg-card ring-1 ring-inset ring-line shadow-xs hover:-translate-y-0.5 hover:bg-canvas hover:shadow-md">
        <x-icon name="google" class="h-5 w-5 transition-transform duration-200 group-hover:scale-110" />
        <span>Masuk dengan Google</span>
    </a>

    <x-slot:footer>Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-primary hover:underline">Daftar sekarang</a></x-slot:footer>
</x-layouts.auth>
