<x-layouts.auth title="Verifikasi OTP" heading="Verifikasi akun" :subheading="'Masukkan 6 digit kode OTP yang dikirim ke '.$destination.'. Kode berlaku 5 menit.'">
    <form method="POST" action="{{ route('otp.verify') }}" x-data="{
            digits: ['', '', '', '', '', ''],
            get code() { return this.digits.join('') },
            input(i, e) {
                const v = e.target.value.replace(/\D/g, '');
                if (v.length > 1) { this.paste(v); return; }
                this.digits[i] = v;
                if (v && i < 5) this.$refs['d' + (i + 1)].focus();
            },
            back(i, e) { if (!this.digits[i] && i > 0) this.$refs['d' + (i - 1)].focus(); },
            paste(text) {
                text.replace(/\D/g, '').slice(0, 6).split('').forEach((c, idx) => this.digits[idx] = c);
                this.$refs['d' + Math.min(5, text.length - 1)]?.focus();
            }
        }">
        @csrf
        <input type="hidden" name="code" :value="code">
        <div class="flex justify-between gap-2" @paste.prevent="paste($event.clipboardData.getData('text'))">
            @for ($i = 0; $i < 6; $i++)
                <input x-ref="d{{ $i }}" :value="digits[{{ $i }}]" @input="input({{ $i }}, $event)" @keydown.backspace="back({{ $i }}, $event)"
                       inputmode="numeric" maxlength="6" {{ $i === 0 ? 'autofocus' : '' }}
                       class="input h-14 w-12 text-center text-xl font-bold sm:w-14 @error('code') input-error @enderror">
            @endfor
        </div>
        @error('code')<p class="field-error mt-3 text-center">{{ $message }}</p>@enderror
        <button class="btn btn-primary btn-lg mt-6 w-full" :disabled="code.length !== 6">Verifikasi</button>
    </form>

    <div class="mt-6 text-center text-sm text-stone-500" x-data="{ left: {{ $resendIn }}, init() { setInterval(() => this.left > 0 && this.left--, 1000) } }">
        <form method="POST" action="{{ route('otp.resend') }}">
            @csrf
            <template x-if="left > 0">
                <p>Kirim ulang kode dalam <b class="text-ink" x-text="left + ' detik'"></b></p>
            </template>
            <template x-if="left <= 0">
                <p>{{ $hasOtp ? 'Tidak menerima kode?' : 'Belum menerima kode?' }} <button class="font-semibold text-primary hover:underline">Kirim {{ $hasOtp ? 'ulang' : '' }} OTP</button></p>
            </template>
        </form>
    </div>

    <div class="mt-6 flex items-start gap-2 rounded-xl bg-accent-soft p-3 text-xs text-accent">
        <x-icon name="info" class="h-4 w-4 shrink-0" />
        <span>
            @if ($channel === 'phone')
                OTP nomor HP menggunakan mode simulasi{{ app()->isProduction() ? '.' : ': kode ditampilkan di notifikasi dan log sistem (storage/logs/laravel.log).' }}
            @else
                Cek kotak masuk atau folder spam email Anda untuk melihat 6 digit kode OTP.{{ app()->isProduction() ? '' : ' Di mode lokal kode juga ditampilkan di notifikasi.' }}
            @endif
        </span>
    </div>
</x-layouts.auth>
