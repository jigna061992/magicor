<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <link rel="icon" type="image/png" href="/images/magicor-logo-small.png">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="magic-app magic-sky font-sans antialiased">
        <div class="flex min-h-screen flex-col overflow-x-clip items-center justify-center gap-10 px-4 py-10">
            <a href="/" class="magic-emblem">
                <img src="/images/magicor-logo.png" alt="MAGICOR" width="640" height="640" class="h-32 w-32">
            </a>

            <div class="magic-card w-full p-6 sm:max-w-md sm:p-7">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
