<x-layouts.auth title="Lupa Password" heading="Lupa password?" subheading="Masukkan email atau nomor HP terdaftar. Kami akan mengirim kode OTP untuk reset password.">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <div>
            <label class="label">Email atau Nomor HP</label>
            <input name="identifier" value="{{ old('identifier') }}" required autofocus class="input @error('identifier') input-error @enderror" placeholder="nama@email.com / 0812…">
            @error('identifier')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-primary btn-lg w-full">Kirim Kode OTP</button>
    </form>
    <x-slot:footer><a href="{{ route('login') }}" class="inline-flex items-center gap-1 font-semibold text-primary hover:underline"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke halaman masuk</a></x-slot:footer>
</x-layouts.auth>
