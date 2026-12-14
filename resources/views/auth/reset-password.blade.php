<x-layouts.auth title="Reset Password" heading="Buat password baru" :subheading="'Kode OTP telah dikirim ke '.$destination.'.'">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <div>
            <label class="label">Kode OTP (6 digit)</label>
            <input name="code" inputmode="numeric" maxlength="6" required autofocus class="input text-center text-lg font-bold tracking-[.5em] @error('code') input-error @enderror" placeholder="••••••">
            @error('code')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label">Password Baru</label>
            <input type="password" name="password" required class="input @error('password') input-error @enderror" placeholder="Min. 8 karakter">
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label">Ulangi Password Baru</label>
            <input type="password" name="password_confirmation" required class="input">
        </div>
        <button class="btn btn-primary btn-lg w-full">Simpan Password</button>
    </form>

    <div class="mt-5 text-center text-sm text-stone-500" x-data="{ left: {{ $resendIn ?? 0 }}, init() { setInterval(() => this.left > 0 && this.left--, 1000) } }">
        <form method="POST" action="{{ route('password.resend') }}">
            @csrf
            <template x-if="left > 0">
                <p>Kirim ulang kode dalam <b class="text-ink" x-text="left + ' detik'"></b></p>
            </template>
            <template x-if="left <= 0">
                <p>Tidak menerima kode? <button class="font-semibold text-primary hover:underline">Kirim ulang OTP</button></p>
            </template>
        </form>
    </div>

    <x-slot:footer><a href="{{ route('password.request') }}" class="font-semibold text-primary hover:underline">Ganti email / nomor HP</a></x-slot:footer>
</x-layouts.auth>
