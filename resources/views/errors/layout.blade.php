<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $code.' · '.$title])
</head>
<body class="flex min-h-screen items-center justify-center bg-canvas px-4 font-sans text-ink">
    <div class="card w-full max-w-md p-8 text-center">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-primary-soft text-2xl font-extrabold text-primary">
            {{ $code }}
        </div>
        <h1 class="mt-5 text-2xl font-extrabold">{{ $title }}</h1>
        <p class="mt-2 text-sm leading-relaxed text-stone-600">{{ $message }}</p>
        <div class="mt-7 flex flex-wrap justify-center gap-2">
            <a href="{{ route('home') }}" class="btn btn-primary">Kembali ke Beranda</a>
            <button type="button" onclick="history.back()" class="btn btn-outline">Halaman Sebelumnya</button>
        </div>
    </div>
</body>
</html>
