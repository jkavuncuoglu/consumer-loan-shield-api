<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consumer Loan Shield — Page not found</title>
    @vite(['resources/css/app.css'])
    <link rel="preconnect" href="https://rsms.me/" />
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
</head>
<body class="min-h-dvh bg-background text-foreground antialiased">
<div class="mx-auto flex min-h-dvh max-w-2xl items-center justify-center px-6">
    <div class="w-full text-center">
        <div class="mx-auto mb-8 flex items-center justify-center">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2 rounded-xl bg-secondary/60 px-3 py-2 text-sm font-medium text-foreground/80 ring-1 ring-border transition hover:bg-secondary hover:text-foreground">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-primary/10 text-primary">
                    <!-- Simple shield-like logo glyph -->
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M12 3l7 3v5c0 5-3.5 9-7 10-3.5-1-7-5-7-10V6l7-3z" />
                    </svg>
                </span>
                <span class="text-sm">Consumer Loan Shield</span>
            </a>
        </div>

        <div class="card p-8 md:p-10">
            <p class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Error 404</p>
            <h1 class="mt-2 text-3xl font-semibold md:text-4xl">Page not found</h1>
            <p class="mt-3 text-[15px] leading-relaxed text-muted-foreground">
                The page you’re looking for doesn’t exist, has been moved, or is temporarily unavailable.
            </p>

            <div class="mt-6 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a href="{{ url('/') }}" class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground shadow transition hover:bg-primary/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                    Go to homepage
                </a>
                <a href="javascript:history.back()" class="inline-flex items-center justify-center rounded-md bg-secondary px-4 py-2.5 text-sm font-medium text-foreground/90 ring-1 ring-border transition hover:bg-secondary/80">
                    Go back
                </a>
            </div>
        </div>

        <p class="mt-6 text-xs text-muted-foreground">If you believe this is an error, please contact support.</p>
    </div>
</div>
</body>
</html>
