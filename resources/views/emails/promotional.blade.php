{{-- resources/views/emails/promo.blade.php --}}

    <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ConsumerLoanShield')</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f8; font-family: Arial, sans-serif; color:#333;">
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f8; padding:40px 0;">
    <tr>
        <td align="center">
            <table width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.05);">

                {{-- Header --}}
                <tr>
                    <td style="background-color:#1e40af; padding:25px; text-align:center;">
                        <img src="{{ asset('images/logo.png') }}" alt="ConsumerLoanShield" width="180" style="display:block; margin:0 auto;">
                    </td>
                </tr>

                {{-- Hero / Headline --}}
                <tr>
                    <td style="padding:30px; text-align:center;">
                        <h1 style="margin:0; font-size:26px; font-weight:bold; color:#111827;">
                            @yield('headline', 'Stop Hidden Loan Traps Before They Cost You')
                        </h1>
                        <p style="margin:15px 0 0; font-size:16px; color:#4b5563; line-height:1.5;">
                            @yield('content', 'ConsumerLoanShield helps you analyze auto, housing, and personal loans instantly — giving you the clarity you need to avoid costly mistakes.')
                        </p>
                    </td>
                </tr>

                {{-- Hero Image --}}
                @hasSection('hero_image')
                    <tr>
                        <td style="padding:0; text-align:center;">
                            <img src="@yield('hero_image')" alt="Protect Your Loan" width="600" style="width:100%; max-width:600px; display:block;">
                        </td>
                    </tr>
                @endif

                {{-- CTA --}}
                <tr>
                    <td style="padding:30px; text-align:center;">
                        <a href="@yield('action_url', url('/'))"
                           style="background-color:#f59e0b; color:#fff; text-decoration:none; font-size:16px; font-weight:bold; padding:16px 32px; border-radius:8px; display:inline-block;">
                            @yield('action_text', 'Get Started Free')
                        </a>
                    </td>
                </tr>

                {{-- Social Proof / Trust Line --}}
                <tr>
                    <td style="padding:20px 30px; text-align:center; font-size:14px; color:#6b7280; border-top:1px solid #e5e7eb;">
                        <p style="margin:0;">
                            Trusted by everyday consumers to uncover hidden loan fees & protect their financial future.
                        </p>
                    </td>
                </tr>

                {{-- Footer --}}
                <tr>
                    <td style="background-color:#f9fafb; padding:20px; text-align:center; font-size:12px; color:#9ca3af;">
                        <p style="margin:0;">&copy; {{ date('Y') }} ConsumerLoanShield. All rights reserved.</p>
                        <p style="margin:5px 0 0;">123 Finance Street, Suite 100, New York, NY 10001</p>
                        <p style="margin:10px 0 0;">
                            <a href="{{ url('/unsubscribe') }}" style="color:#6b7280; text-decoration:u

