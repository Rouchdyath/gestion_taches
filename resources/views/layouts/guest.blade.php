<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'TaskFlow') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col items-center justify-center px-4 py-10
                    bg-gradient-to-br from-sky-400 via-sky-300 to-blue-100">

            <a href="/" class="flex items-center gap-2 mb-8">
                <div class="w-9 h-9 bg-white/90 rounded-lg flex items-center justify-center text-sky-500 font-bold">T</div>
                <span class="text-white font-bold text-lg tracking-wide">TaskFlow</span>
            </a>

            <div class="w-full sm:max-w-md px-8 py-8 bg-white shadow-xl rounded-2xl">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>