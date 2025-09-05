<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Google Tag Manager (head) --}}
        @if (config('services.google.tag_manager.key'))
            <script>
                (function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
                new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
                j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
                'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
                })(window,document,'script','dataLayer','{{ config('services.google.tag_manager.key') }}');
            </script>
        @endif

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
        <link rel="icon" type="image/png" sizes="192x192" href="/android-chrome-192x192.png">
        <link rel="icon" type="image/png" sizes="512x512" href="/android-chrome-512x512.png">
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="manifest" href="/site.webmanifest">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

        <meta name="csrf-token" content="{{ csrf_token() }}">

        @routes
        @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        @inertiaHead

        <!-- Canonical -->
        <link rel="canonical" href="{{ url()->current() }}" />

        <!-- Basic SEO -->
        <meta name="description" content="{{ env('SEO_DESCRIPTION', 'Insights, product news, and guides from '.config('app.name')) }}">
        <meta name="robots" content="{{ app()->environment('production') ? 'index,follow' : 'noindex,nofollow' }}">

        <!-- Open Graph -->
        <meta property="og:site_name" content="{{ config('app.name') }}" />
        <meta property="og:type" content="website" />
        <meta property="og:url" content="{{ url()->current() }}" />
        <meta property="og:title" content="{{ config('app.name') }}" />
        <meta property="og:description" content="{{ env('SEO_DESCRIPTION', 'Insights, product news, and guides from '.config('app.name')) }}" />
        <meta property="og:image" content="{{ env('SEO_DEFAULT_IMAGE', url('/og-image.png')) }}" />

        <!-- Twitter -->
        <meta name="twitter:card" content="summary_large_image" />
        <meta name="twitter:site" content="{{ env('TWITTER_HANDLE', '') }}" />
        <meta name="twitter:title" content="{{ config('app.name') }}" />
        <meta name="twitter:description" content="{{ env('SEO_DESCRIPTION', 'Insights, product news, and guides from '.config('app.name')) }}" />
        <meta name="twitter:image" content="{{ env('SEO_DEFAULT_IMAGE', url('/og-image.png')) }}" />

        <!-- JSON-LD Schema (Organization + WebSite) -->
        @php
            $org = Spatie\SchemaOrg\Schema::organization()
                ->name(config('app.name'))
                ->url(config('app.url'))
                ->logo(env('SEO_DEFAULT_IMAGE', url('/og-image.png')));
            $site = Spatie\SchemaOrg\Schema::webSite()
                ->name(config('app.name'))
                ->url(config('app.url'))
                ->potentialAction(
                    Spatie\SchemaOrg\Schema::searchAction()
                        ->target(url('/search').'?q={query}')
                        ->setProperty('query-input', 'required name=query')
                );
        @endphp
        {!! $org->toScript() !!}
        {!! $site->toScript() !!}

        <!-- Google Analytics (GA4) -->
        {{-- Load direct GA4 only if GTM is not configured to avoid double initialization --}}
        @if (config('services.google.analytics.key') && !config('services.google.tag_manager.key'))
            <script async src="https://www.googletagmanager.com/gtag/js?id={{ config('services.google.analytics.key') }}"></script>
            <script>
                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                gtag('js', new Date());
                gtag('config', '{{ config('services.google.analytics.key') }}', { 'anonymize_ip': true });
            </script>
        @endif
    </head>
    <body class="font-sans antialiased">
        {{-- Google Tag Manager (noscript) --}}
        @if (config('services.google.tag_manager.key'))
            <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ config('services.google.tag_manager.key') }}"
            height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
        @endif

        @inertia
    </body>
</html>
