<x-layouts.auth title="Daftar" heading="Buat akun baru" subheading="Daftar gratis dan mulai belanja dari banyak toko.">
    <form method="POST" action="{{ route('register') }}" class="space-y-4"
          x-data="{
              method: @js(old('method', 'email')),
              password: '',
              confirm: '',
              showPw: false,
              submitting: false,
              get strength() {
                  const p = this.password;
                  if (!p) return 0;
                  let s = 1;
                  if (p.length >= 8) s++;
                  if (/[A-Z]/.test(p) && /[a-z]/.test(p)) s++;
                  if (/[0-9]/.test(p) || /[^A-Za-z0-9]/.test(p)) s++;
                  return s;
              },
              get strengthLabel() {
                  return ['', 'Lemah', 'Cukup', 'Kuat', 'Sangat Kuat'][this.strength];
              },
              get strengthColor() {
                  return ['', 'bg-rose-500', 'bg-amber-500', 'bg-emerald-500', 'bg-primary'][this.strength];
              }
          }"
          @submit="submitting = true">
        @csrf
        <input type="hidden" name="method" :value="method">

        {{-- Sliding segmented tab Email vs Nomor HP --}}
        <div class="relative grid grid-cols-2 rounded-2xl bg-canvas p-1 ring-1 ring-line/80">
            <div class="pointer-events-none absolute inset-y-1 left-1 w-[calc(50%-0.25rem)] rounded-xl bg-card shadow-sm ring-1 ring-line/60 transition-transform duration-300 ease-[cubic-bezier(.22,1,.36,1)]"
                 :class="method === 'phone' ? 'translate-x-full' : 'translate-x-0'"></div>
            <button type="button" @click="method = 'email'"
                    class="relative z-10 flex items-center justify-center gap-2 rounded-xl py-2.5 text-sm font-semibold transition-colors duration-200"
                    :class="method === 'email' ? 'text-primary' : 'text-stone-500 hover:text-ink'">
                <x-icon name="mail" class="h-4 w-4" /> Email
            </button>
            <button type="button" @click="method = 'phone'"
                    class="relative z-10 flex items-center justify-center gap-2 rounded-xl py-2.5 text-sm font-semibold transition-colors duration-200"
                    :class="method === 'phone' ? 'text-primary' : 'text-stone-500 hover:text-ink'">
                <x-icon name="phone" class="h-4 w-4" /> Nomor HP
            </button>
        </div>

        <div class="grid gap-3.5 sm:grid-cols-2">
            <div class="group">
                <label class="label transition-colors group-focus-within:text-primary">Nama Lengkap</label>
                <div class="relative">
                    <x-icon name="user" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400 transition-all duration-200 group-focus-within:scale-110 group-focus-within:text-primary" />
                    <input name="name" value="{{ old('name') }}" class="input pl-10" placeholder="Budi Santoso">
                </div>
            </div>
            <div class="group">
                <label class="label transition-colors group-focus-within:text-primary">Username <span class="text-rose-500">*</span></label>
                <input name="username" value="{{ old('username') }}" required class="input @error('username') input-error @enderror" placeholder="budi_s">
                @error('username')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div x-show="method === 'email'"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="group">
            <label class="label transition-colors group-focus-within:text-primary">Email <span class="text-rose-500">*</span></label>
            <div class="relative">
                <x-icon name="mail" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400 transition-all duration-200 group-focus-within:scale-110 group-focus-within:text-primary" />
                <input type="email" name="email" value="{{ old('email') }}" :disabled="method !== 'email'" class="input pl-10 @error('email') input-error @enderror" placeholder="nama@email.com">
            </div>
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div x-show="method === 'phone'" x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="group">
            <label class="label transition-colors group-focus-within:text-primary">Nomor HP <span class="text-rose-500">*</span></label>
            <div class="relative">
                <x-icon name="phone" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400 transition-all duration-200 group-focus-within:scale-110 group-focus-within:text-primary" />
                <input name="phone" value="{{ old('phone') }}" :disabled="method !== 'phone'" class="input pl-10 @error('phone') input-error @enderror" placeholder="081234567890">
            </div>
            @error('phone')<p class="field-error">{{ $message }}</p>@enderror
            <p class="mt-1.5 text-xs text-stone-500">OTP nomor HP berjalan dalam mode simulasi (kode tampil di notifikasi).</p>
        </div>

        <div class="space-y-2.5">
            <div class="grid gap-3.5 sm:grid-cols-2">
                <div class="group">
                    <label class="label transition-colors group-focus-within:text-primary">Password <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <x-icon name="lock" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400 transition-all duration-200 group-focus-within:scale-110 group-focus-within:text-primary" />
                        <input :type="showPw ? 'text' : 'password'" name="password" x-model="password" required class="input pl-10 pr-9 @error('password') input-error @enderror" placeholder="Min. 8 karakter">
                        <button type="button" @click="showPw = !showPw" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-stone-400 transition hover:bg-canvas hover:text-ink active:scale-90">
                            <x-icon name="eye" class="h-4 w-4" />
                        </button>
                    </div>
                    @error('password')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="group">
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label class="label mb-0 transition-colors group-focus-within:text-primary">Ulangi Password <span class="text-rose-500">*</span></label>
                        <span x-show="confirm.length > 0" x-cloak class="text-[11px] font-bold transition-colors"
                              :class="password === confirm ? 'text-primary' : 'text-rose-500'"
                              x-text="password === confirm ? 'Cocok ✓' : 'Belum cocok'"></span>
                    </div>
                    <input :type="showPw ? 'text' : 'password'" name="password_confirmation" x-model="confirm" required class="input" placeholder="••••••••">
                </div>
            </div>

            {{-- Indikator kekuatan password real-time --}}
            <div x-show="password.length > 0" x-cloak x-transition class="space-y-1">
                <div class="grid grid-cols-4 gap-1.5">
                    <template x-for="bar in [1, 2, 3, 4]" :key="bar">
                        <div class="h-1.5 rounded-full transition-all duration-300"
                             :class="strength >= bar ? strengthColor : 'bg-line'"></div>
                    </template>
                </div>
                <p class="text-[11px] font-medium text-stone-500">Kekuatan password: <b class="text-ink" x-text="strengthLabel"></b></p>
            </div>
        </div>

        <button class="btn btn-primary btn-lg w-full" :disabled="submitting">
            <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
            </svg>
            <span x-text="submitting ? 'Mengirim OTP…' : 'Daftar & Kirim OTP'"></span>
            <x-icon x-show="!submitting" name="arrow-right" class="h-4 w-4" />
        </button>
    </form>

    <div class="my-5 flex items-center gap-3 text-xs text-stone-400">
        <span class="h-px flex-1 bg-line"></span>
        <span>atau lanjutkan dengan</span>
        <span class="h-px flex-1 bg-line"></span>
    </div>

    <a href="{{ route('google.redirect') }}" class="btn group w-full bg-card ring-1 ring-inset ring-line shadow-xs hover:-translate-y-0.5 hover:bg-canvas hover:shadow-md">
        <x-icon name="google" class="h-5 w-5 transition-transform duration-200 group-hover:scale-110" />
        <span>Daftar dengan Google</span>
    </a>

    <x-slot:footer>Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-primary hover:underline">Masuk</a></x-slot:footer>
</x-layouts.auth>
