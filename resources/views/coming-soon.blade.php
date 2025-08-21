<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consumer Loan Shield — Coming Soon</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="captcha-site-key" content="{{ env('CAPTCHA_SITE_KEY', '') }}">
    @vite(['resources/css/app.css', 'resources/js/error-pages/coming-soon.ts'])
    <link rel="preconnect" href="https://rsms.me/" />
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
</head>
<body class="min-h-dvh bg-background text-foreground antialiased">
<div id="error-app" class="min-h-dvh"></div>
</body>
</html>
