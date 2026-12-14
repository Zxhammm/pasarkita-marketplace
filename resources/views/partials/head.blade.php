<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="cart-count" content="{{ auth()->check() && ! auth()->user()->isAdmin() ? auth()->user()->cartCount() : 0 }}">
<title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
<link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('images/logo-icon.png') }}">
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('head')
