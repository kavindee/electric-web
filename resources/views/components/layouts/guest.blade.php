<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $companySettings->business_name ?? config('app.name') }} - Login</title>
    <x-pwa-head />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex items-center justify-center relative overflow-hidden bg-gray-900">

    {{-- Background: video on desktop, poster image on mobile --}}
    <div class="absolute inset-0 -z-10">
        <img src="{{ asset('images/login-bg-mobile.jpeg') }}"
             alt=""
             class="w-full h-full object-cover md:hidden">

        <video
            class="hidden md:block w-full h-full object-cover"
            autoplay
            muted
            loop
            playsinline
            poster="{{ asset('images/login-bg-poster.jpeg') }}">
            <source src="{{ asset('videos/login-bgnew.mp4') }}" type="video/mp4">
        </video>

        {{-- Dark overlay for contrast --}}
        <div class="absolute inset-0 bg-black/50"></div>
    </div>

    <div class="w-full max-w-sm relative z-10">
        {{ $slot }}
    </div>
</body>
</html>