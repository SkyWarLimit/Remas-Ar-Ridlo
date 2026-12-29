<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Terapkan pilihan tema tersimpan sebelum halaman tampil (default: light) --}}
        <script>
            (function () {
                try {
                    const saved = localStorage.getItem('appearance');
                    const cookieMatch = document.cookie.match(/(?:^|;\s*)appearance=(dark|light)(?:;|$)/);
                    const theme = saved === 'dark' || saved === 'light'
                        ? saved
                        : (cookieMatch ? cookieMatch[1] : 'light');

                    const isDark = theme === 'dark';
                    document.documentElement.classList.toggle('dark', isDark);
                    document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
                } catch (e) {
                    document.documentElement.classList.remove('dark');
                    document.documentElement.style.colorScheme = 'light';
                }
            })();
        </script>

        <style>
            html {
                background-color: #fafaf9;
                color-scheme: light;
            }

            html.dark {
                background-color: #0c0a09;
                color-scheme: dark;
            }
        </style>

        {{-- Icons & PWA Dasar Remas Ar-Ridlo --}}
        <link rel="manifest" href="/manifest.webmanifest">
        <meta name="theme-color" content="#065F46">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="Remas Ar-Ridlo">
        
        @php
        $branding = \App\Models\AppSetting::branding();
        $customLogo = $branding['logo_url'] ?? null;
        $faviconUrl = $customLogo ?? '/icons/icon.svg';
        $faviconExt = strtolower(pathinfo(parse_url($faviconUrl, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
        $faviconMime = match ($faviconExt) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/svg+xml',
        };
        @endphp

<link rel="icon" type="{{ $faviconMime }}" href="{{ $faviconUrl }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ $customLogo ?? '/icons/apple-touch-icon.png' }}">

        {{-- Fonts --}}
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Remas Ar-Ridlo') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>