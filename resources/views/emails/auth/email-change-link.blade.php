<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request for email changing</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background-color:#ffffff;border-radius:12px;padding:32px;">
                    <tr>
                        <td style="padding-bottom:10px;font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#047857;">
                            {{ $schoolName }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding-bottom:12px;font-size:22px;font-weight:700;color:#064e3b;">
                            Request for email changing
                        </td>
                    </tr>
                    <tr>
                        <td style="font-size:14px;line-height:1.6;color:#475569;">
                            @if ($recipientName)
                                Hi {{ $recipientName }},
                            @else
                                Hello,
                            @endif
                            we received a request to change the Gmail address used to sign in to your school portal account.
                        </td>
                    </tr>
                    <tr>
                        <td style="padding-top:20px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #d1fae5;background-color:#ecfdf5;border-radius:10px;">
                                <tr>
                                    <td style="padding:12px 16px;font-size:13px;color:#065f46;">
                                        <strong style="display:block;font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#047857;">Current Gmail</strong>
                                        {{ $currentEmail }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 16px;border-top:1px solid #d1fae5;font-size:13px;color:#065f46;">
                                        <strong style="display:block;font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#047857;">Requested Gmail</strong>
                                        {{ $newEmail }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-size:14px;line-height:1.6;color:#475569;padding-top:20px;">
                            Click the button below to open the email change form, then enter your current Gmail, the new Gmail, and your password.
                            We will send a one-time password to the new Gmail address before the change is saved.
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:24px 0;">
                            <a href="{{ $url }}" style="display:inline-block;background-color:#047857;color:#ffffff;text-decoration:none;font-weight:700;font-size:14px;padding:12px 24px;border-radius:8px;">
                                Change my email
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-size:13px;line-height:1.6;color:#64748b;">
                            If you did not request this change, no further action is required. Your Gmail stays the same until the code sent to the new address is verified.
                        </td>
                    </tr>
                    <tr>
                        <td style="padding-top:12px;font-size:12px;line-height:1.6;color:#94a3b8;word-break:break-all;">
                            If the button does not work, copy and paste this link into your browser:<br>
                            {{ $url }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding-top:24px;border-top:1px solid #e2e8f0;font-size:12px;color:#94a3b8;">
                            &copy; {{ date('Y') }} {{ $schoolName }}. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
