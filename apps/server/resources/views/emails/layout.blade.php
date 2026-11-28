<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="format-detection" content="telephone=no,date=no,address=no,email=no,url=no">
    <title>@yield('title', \App\Support\Company::name())</title>
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
    <style>
        html, body {
            margin: 0 auto !important;
            padding: 0 !important;
            height: 100% !important;
            width: 100% !important;
            background-color: #f6f8f8;
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            color: #111827;
        }
        table, td {
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
            border-collapse: collapse;
        }
        img {
            -ms-interpolation-mode: bicubic;
            border: 0;
            outline: none;
            text-decoration: none;
        }
        a {
            text-decoration: none;
        }
        @media only screen and (max-width: 600px) {
            .email-outer-td {
                padding: 16px 10px !important;
            }
            .email-card-table {
                width: 100% !important;
                max-width: 100% !important;
                border-radius: 12px !important;
            }
            .email-header-cell {
                padding: 24px 20px 20px 20px !important;
            }
            .email-content-cell {
                padding: 0 20px 28px 20px !important;
            }
            .email-footer-cell {
                padding: 24px 20px !important;
            }
            .footer-col-left,
            .footer-col-right {
                display: block !important;
                width: 100% !important;
                text-align: left !important;
                padding-right: 0 !important;
            }
            .footer-col-right {
                margin-top: 16px !important;
            }
        }
    </style>
</head>
<body style="margin: 0; padding: 32px 0; background-color: #f6f8f8; -webkit-font-smoothing: antialiased;">
    @hasSection('preheader')
    <div style="display: none; font-size: 1px; color: #f6f8f8; line-height: 1px; max-height: 0px; max-width: 0px; opacity: 0; overflow: hidden;">
        @yield('preheader')
    </div>
    @endif

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f6f8f8;">
        <tr>
            <td align="center" class="email-outer-td" style="padding: 24px 16px;">
                <!--[if (gte mso 9)|(IE)]>
                <table align="center" border="0" cellspacing="0" cellpadding="0" width="600">
                <tr>
                <td align="center" valign="top" width="600">
                <![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="email-card-table" style="max-width: 600px; width: 100%; margin: 0 auto; background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04); border: 1px solid #e5e7eb;">
                    
                    <!-- Top Green Accent Stripe -->
                    <tr>
                        <td height="6" style="background-color: #16a34a; line-height: 6px; font-size: 6px; mso-line-height-rule: exactly;">&nbsp;</td>
                    </tr>

                    @php
                        $frontendBase = rtrim(config('services.frontend_url'), '/');
                        $backendBase = rtrim(config('app.url'), '/');
                        $companyName = \App\Support\Company::name();
                        $companyPhone = \App\Support\Company::phone();
                        $companyEmail = \App\Support\Company::email();
                        $companyTagline = \App\Support\Company::tagline();
                        $logoUrl = \App\Support\Company::logoUrl();
                    @endphp

                    <!-- Centered Header with MCS Network Logo -->
                    <tr>
                        <td align="center" class="email-header-cell" style="padding: 32px 32px 24px 32px; background-color: #ffffff;">
                            <a href="{{ $frontendBase }}" target="_blank" style="text-decoration: none; display: inline-block;">
                                <img src="{{ $logoUrl }}" alt="{{ $companyName }}" width="220" style="display: block; margin: 0 auto; max-width: 220px; width: 100%; height: auto; border: 0; outline: none; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 16px; font-weight: 800; color: #16a34a; text-align: center;" border="0">
                            </a>
                        </td>
                    </tr>

                    <!-- Body Content Slot -->
                    <tr>
                        <td class="email-content-cell" style="padding: 0 36px 36px 36px; background-color: #ffffff;">
                            @yield('content')
                        </td>
                    </tr>

                    <!-- Standard Footer Section -->
                    <tr>
                        <td class="email-footer-cell" style="padding: 32px 36px 28px 36px; border-top: 1px solid #e5e7eb; background-color: #ffffff;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td valign="top" class="footer-col-left" style="padding-bottom: 20px; width: 58%; padding-right: 16px;">
                                        <div style="font-size: 14px; font-weight: 700; color: #111827; margin-bottom: 4px;">{{ $companyName }}</div>
                                        <div style="font-size: 12px; line-height: 1.55; color: #4b5563;">
                                            {{ $companyTagline }}
                                        </div>
                                    </td>
                                    <td valign="top" align="right" class="footer-col-right" style="padding-bottom: 20px; width: 42%;">
                                        <div style="font-size: 14px; font-weight: 700; color: #111827; margin-bottom: 4px;">Contact</div>
                                        <div style="font-size: 12px; line-height: 1.6; color: #4b5563;">
                                            {{ $companyPhone }}<br>
                                            <a href="mailto:{{ $companyEmail }}" style="color: #16a34a; text-decoration: none; font-weight: 500;">{{ $companyEmail }}</a><br>
                                            <a href="{{ $frontendBase }}" target="_blank" style="color: #16a34a; text-decoration: none; font-weight: 500;">{{ preg_replace('#^https?://#','',$frontendBase) }}</a>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2" style="padding-bottom: 16px; border-top: 1px solid #f1f5f9; padding-top: 16px;">
                                        <a href="{{ $frontendBase }}/contact" style="color: #16a34a; text-decoration: underline; font-size: 12px; font-weight: 600; margin-right: 18px;">Contact us</a>
                                        <a href="{{ $frontendBase }}/terms-and-services" style="color: #16a34a; text-decoration: underline; font-size: 12px; font-weight: 600; margin-right: 18px;">Terms and conditions</a>
                                        <a href="{{ $frontendBase }}/privacy-policy" style="color: #16a34a; text-decoration: underline; font-size: 12px; font-weight: 600;">Privacy policy</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2" style="font-size: 11px; line-height: 1.5; color: #6b7280; padding-bottom: 8px;">
                                        @yield('footer_reason', 'You are receiving this email regarding your booking or engagement with MCS Network.')
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2" style="font-size: 11px; line-height: 1.5; color: #9ca3af;">
                                        {{ \App\Support\Company::legalLine() }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Bottom Navy Bar -->
                    <tr>
                        <td align="center" style="background-color: #0b1f3a; padding: 14px 24px; color: #ffffff; font-size: 11px; font-weight: 500; letter-spacing: 0.3px; border-bottom-left-radius: 15px; border-bottom-right-radius: 15px;">
                            &copy; {{ date('Y') }} {{ $companyName }}. All rights reserved.
                        </td>
                    </tr>
                </table>
                <!--[if (gte mso 9)|(IE)]>
                </td>
                </tr>
                </table>
                <![endif]-->
            </td>
        </tr>
    </table>
</body>
</html>