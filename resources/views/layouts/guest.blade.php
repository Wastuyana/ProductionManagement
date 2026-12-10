<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <title>{{ config('app.name', 'Production Management') }}</title>

    <link rel="icon" type="image/svg+xml"
        href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23f59e0b'%3E%3Cpath d='M21 8.5l-9-5-9 5v7l9 5 9-5v-7zm-9-2.7l6.2 3.4-6.2 3.5-6.2-3.5L12 5.8zm-7 5.1l6 3.3v5.4l-6-3.3v-5.4zm8 8.7v-5.4l6-3.3v5.4l-6 3.3z'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans antialiased">
    <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-base-200">

        <div class="mb-6 drop-shadow-sm">
            <a href="/">
                <x-application-logo class="w-24 h-24 fill-current text-primary" />
            </a>
        </div>

        <div class="w-full sm:max-w-md">
            {{ $slot }}
        </div>

        <div class="mt-8 text-xs text-base-content/30 uppercase tracking-widest font-bold">
            &copy; {{ date('Y') }} Production Management System
        </div>
    </div>
</body>

</html>
