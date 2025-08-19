<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Maintenance Mode Enabled</title>
</head>
<body style="font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, 'Apple Color Emoji', 'Segoe UI Emoji'; color:#111827; line-height:1.5;">
    <div style="max-width:640px;margin:0 auto;padding:16px;">
        <h1 style="font-size:20px;margin:0 0 12px;">{{ $appName }} is now in maintenance mode</h1>

        @if($initiatedBy)
            <p style="margin:0 0 12px;">
                Initiated by: {{ $initiatedBy->first_name ?? '' }} {{ $initiatedBy->last_name ?? '' }} ({{ $initiatedBy->email }})
            </p>
        @endif

        <p style="margin:0 0 8px;">Environment: <strong>{{ strtoupper($environment) }}</strong></p>

        <p style="margin:12px 0;">
            Use the following UUID to bypass maintenance mode:
        </p>

        <p style="margin:8px 0;">
            <strong>UUID:</strong>
            <code style="background:#F3F4F6;padding:2px 6px;border-radius:4px;border:1px solid #E5E7EB;display:inline-block;">
                {{ $secret }}
            </code>
        </p>

        <p style="margin:8px 0;">
            <strong>Bypass URL:</strong>
            <a href="{{ $bypassUrl }}" style="color:#2563EB;text-decoration:underline;">{{ $bypassUrl }}</a>
        </p>

        <p style="margin:16px 0 0; font-size:13px; color:#4B5563;">
            Visit the bypass URL once to set a temporary cookie that allows access while the application is in maintenance mode.
        </p>
    </div>
</body>
</html>
