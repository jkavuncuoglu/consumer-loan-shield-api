{{-- resources/views/emails/marketing.blade.php --}}

    <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ConsumerLoanShield Newsletter')</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f8; font-family: Arial, sans-serif; color:#333;">
<table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f8; padding:40px 0;">
    <tr>
        <td align="center">
            <table width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:10px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.05);">

                {{-- Header --}}
                <tr>
                    <td style="background-color:#1e40af; padding:30px; text-align:center;">
                        <img src="{{ asset('images/logo.png') }}" alt="ConsumerLoanShield" width="180" style="display:block; margin:0 auto;">
                        <h1 style="margin:20px 0 0; font-size:22px; color:#ffffff; font-weight:bold;">
                            @yield('headline', 'Smarter Loan Decisions Start Here')
                        </h1>
                    </td>
                </tr>

                {{-- Hero Image --}}
                @hasSection('hero_image')
                    <tr>
                        <td style="padding:0; text-align:center;">
                            <img src="@yield('hero_image')" alt="Featured" width="600" style="width:100%; max-width:600px; display:block;">
                        </td>
                    </tr>
                @endif

                {{-- Body --}}
                <tr>
                    <td style="padding:30px;">
                        <p style="margin:0 0 20px; font-size:16px; line-height:1.6; color:#374151;">
                            @yield('content', 'Loans, insurance, and big financial choices don’t have to be stressful. Our goal is to give you clear, unbiased guidance to protect your money and your future.')
                        </p>

                        {{-- Call to Action --}}
                        @hasSection('action_url')
                            <table cellpadding="0" cellspacing="0" border="0" align="center" style="margin:20px auto;">
                                <tr>
                                    <td align="center" bgcolor="#f59e0b" style="border-radius:8px;">
                                        <a href="@yield('action_url')"
                                           style="display:inline-block; padding:14px 28px; font-size:15px; color:#ffffff; text-decoration:none; font-weight:bold;">
                                            @yield('action_text', 'Read More')
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        @endif

                        {{-- Secondary Content (Blog Teasers) --}}
                        @hasSection('articles')
                            <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:30px;">
                                @yield('articles')
                            </table>
                        @endif
                    </td>
                </tr>

                {{-- Footer --}}
                <tr>
                    <td style="background-color:#f9fafb; padding:20px; text-align:center; font-size:12px; color:#9ca3af;">
                        <p style="margin:0;">&copy; {{ date('Y') }} ConsumerLoanShield. All rights reserved.</p>
                        <p style="margin:5px 0 0;">123 Finance Street, Suite 100, New York, NY 10001</p>
                        <p style="margin:10px 0 0;">
                            <a href="{{ url('/unsubscribe') }}" style="color:#6b7280; text-decoration:underline;">Unsubscribe</a>
                        </p>
                    </td>
                </tr>

            </table>
        </td>
    </tr>
</table>
</body>
</html>
