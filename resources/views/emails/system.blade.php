@php
    // Brand palette
    $brandNavy   = '#1e3a8a'; // heading/header
    $brandBlue   = '#2563eb'; // CTA
    $bgLight     = '#f9fafb';
    $cardLight   = '#ffffff';
    $muted       = '#6b7280';
    $text        = '#111827';

    // Expected variables (provide safe defaults)
    $name        = $name        ?? 'there';
    $headline    = $headline    ?? 'Important update on your account';
    $intro       = $intro       ?? 'We wanted to let you know about a recent change in your ConsumerLoanShield account.';
    // Avoid reserved $message variable clash in mail views
    $body        = $body
                    ?? ($content ?? null)
                    ?? ((isset($message) && !($message instanceof \Illuminate\Mail\Message)) ? $message : null);
    $ctaText     = $ctaText     ?? 'Review Update';
    $ctaUrl      = $ctaUrl      ?? url('/');
    $footerNote  = $footerNote  ?? "If you didn’t request this, you can safely ignore this email.";
    $showLogo    = $showLogo    ?? true;

    // Optional key/value bullet list: [['label' => 'Loan ID', 'value' => 'A-1029'], ...]
    $details     = $details     ?? [];

    // No-cache token for assets used within email (prevents client/CDN logo caching)
    $noCacheToken = str_replace('.', '', (string) microtime(true));
    $logoBase = $logoUrl ?? asset('images/logo-email.png');
    $logoSrc  = $logoBase . (str_contains($logoBase, '?') ? '&' : '?') . 'nc=' . $noCacheToken;
@endphp
    <!DOCTYPE html>
<html lang="en" style="margin:0;padding:0;">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate" />
    <meta http-equiv="Pragma" content="no-cache" />
    <meta http-equiv="Expires" content="0" />
    <title>ConsumerLoanShield</title>
</head>
<body style="margin:0;padding:0;background-color: {{ $bgLight }}; font-family: Arial, Helvetica, sans-serif;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: {{ $bgLight }}; padding: 40px 0;">
    <tr>
        <td align="center">
            <!-- Container -->
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background-color: {{ $cardLight }}; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.06); overflow: hidden;">
                <!-- Header -->
                <tr>
                    <td style="background-color: {{ $brandNavy }}; padding: 20px; text-align: center;">
                        @if($showLogo)
                            <img src="{{ $logoSrc }}" alt="ConsumerLoanShield" width="168" style="display:block; margin:0 auto; max-width:168px;">
                        @else
                            <div style="color:#e5e7eb; font-weight:700; font-size:18px;">ConsumerLoanShield</div>
                        @endif
                    </td>
                </tr>

                <!-- Body -->
                <tr>
                    <td style="padding: 30px;">
                        <h1 style="margin:0 0 8px; font-size:22px; line-height:1.3; color: {{ $brandNavy }};">
                            Hello {{ $name }},
                        </h1>
                        <p style="margin:0 0 16px; font-size:16px; color: {{ $text }};">
                            {{ $headline }}
                        </p>
                        <p style="margin:0 0 18px; font-size:16px; color: {{ $text }};">
                            {{ $intro }}
                        </p>

                        @if($body)
                            <div style="margin:0 0 18px; font-size:16px; color: {{ $text }};">
                                {!! $body !!}
                            </div>
                        @endif

                        @if(!empty($details))
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin: 8px 0 20px; border-collapse: collapse;">
                                @foreach($details as $row)
                                    <tr>
                                        <td width="40%" style="padding:8px 0; font-size:14px; color: {{ $muted }};">{{ $row['label'] ?? '' }}</td>
                                        <td width="60%" style="padding:8px 0; font-size:14px; color: {{ $text }}; font-weight:600;">{{ $row['value'] ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif

                        <!-- CTA Button -->
                        <table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin: 24px auto;">
                            <tr>
                                <td style="background-color: {{ $brandBlue }}; border-radius: 8px;">
                                    <a href="{{ $ctaUrl }}"
                                       style="display:inline-block; padding:12px 24px; color:#ffffff; text-decoration:none; font-weight:700; font-size:16px; border-radius:8px;">
                                        {{ $ctaText }}
                                    </a>
                                </td>
                            </tr>
                        </table>

                        <p style="margin: 0 0 16px; font-size:14px; color: {{ $muted }};">
                            {!! nl2br(e($footerNote)) !!}
                        </p>

                        <!-- Secondary links (optional) -->
                        @if(!empty($secondaryLinks ?? []))
                            <p style="margin: 12px 0 0; font-size:14px; color: {{ $muted }};">
                                @foreach($secondaryLinks as $i => $link)
                                    <a href="{{ $link['url'] }}" style="color: {{ $brandBlue }}; text-decoration:none;">{{ $link['label'] }}</a>@if($i < count($secondaryLinks)-1) &nbsp;|&nbsp; @endif
                                @endforeach
                            </p>
                        @endif
                    </td>
                </tr>

                <!-- Footer -->
                <tr>
                    <td style="background-color:#f3f4f6; padding: 20px; text-align:center; font-size:13px; color: {{ $muted }};">
                        <p style="margin:0;">ConsumerLoanShield Inc.<br>Protecting your financial future, one decision at a time.</p>
                        <p style="margin:10px 0 0;">
                            <a href="{{ url('/blog') }}" style="color: {{ $brandBlue }}; text-decoration:none;">Read our blog</a> |
                            <a href="{{ url('/privacy') }}" style="color: {{ $brandBlue }}; text-decoration:none;">Privacy Policy</a> |
                            <a href="{{ url('/support') }}" style="color: {{ $brandBlue }}; text-decoration:none;">Support</a>
                        </p>
                    </td>
                </tr>
            </table>
            <!-- /Container -->
        </td>
    </tr>
</table>

</body>
</html>
