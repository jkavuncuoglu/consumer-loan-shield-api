{{-- resources/views/emails/transactional.blade.php --}}

    <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ConsumerLoanShield Notification')</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f8; font-family: Arial, sans-serif; color:#333;">
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f8; padding:40px 0;">
    <tr>
        <td align="center">
            <table width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:10px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.05);">

                {{-- Header --}}
                <tr>
                    <td style="background-color:#1e40af; padding:20px; text-align:center;">
                        <img src="{{ asset('images/logo.png') }}" alt="ConsumerLoanShield" width="180" style="display:block; margin:0 auto;">
                    </td>
                </tr>

                {{-- Body --}}
                <tr>
                    <td style="padding:30px;">
                        <h1 style="margin:0 0 15px; font-size:20px; color:#111827; font-weight:bold;">
                            @yield('headline', 'Important Update')
                        </h1>

                        <p style="margin:0 0 15px; font-size:15px; line-height:1.6; color:#374151;">
                            @yield('content', 'We wanted to notify you about recent activity on your account. Please review the details below.')
                        </p>

                        {{-- Action Button --}}
                        @hasSection('action_url')
                            <table cellpadding="0" cellspacing="0" border="0" align="center" style="margin:20px auto;">
                                <tr>
                                    <td align="center" bgcolor="#1e40af" style="border-radius:8px;">
                                        <a href="@yield('action_url')"
                                           style="display:inline-block; padding:12px 24px; font-size:15px; color:#ffffff; text-decoration:none; font-weight:bold;">
                                            @yield('action_text', 'View Details')
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        @endif

                        <p style="margin:20px 0 0; font-size:14px; color:#6b7280;">
                            If you didn’t request this, please ignore this email or contact support immediately.
                        </p>
                    </td>
                </tr>

                {{-- Footer --}}
                <tr>
                    <td style="background-color:#f9fafb; padding:20px; text-align:center; font-size:12px; color:#9ca3af;">
                        <p style="margin:0;">&copy; {{ date('Y') }} ConsumerLoanShield. All rights reserved.</p>
                        <p style="margin:5px 0 0;">123 Finance Street, Suite 100, New York, NY 10001</p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
