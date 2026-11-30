```html
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Departure Notification</title>
</head>

<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:32px 16px;">
    <tr>
        <td align="center">

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                style="max-width:520px;background-color:#ffffff;border-radius:12px;padding:32px;">

                <tr>
                    <td style="padding-bottom:10px;font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#047857;">
                        ECNHS
                    </td>
                </tr>

                <tr>
                    <td style="padding-bottom:12px;font-size:22px;font-weight:700;color:#064e3b;">
                        Your Child Has Left School
                    </td>
                </tr>

                <tr>
                    <td style="font-size:14px;line-height:1.6;color:#475569;">
                        Dear Parent/Guardian,
                        <br><br>
                        This is to inform you that your child has successfully exited the school premises.
                    </td>
                </tr>

                <tr>
                    <td align="center" style="padding:24px 0;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                            style="background-color:#fff7ed;border:1px solid #fed7aa;border-radius:12px;">
                            <tr>
                                <td align="center" style="padding:20px;">
                                    <div style="font-size:24px;font-weight:700;letter-spacing:1px;color:#9a3412;">
                                        TIME OUT
                                    </div>
                                    <div style="font-size:12px;letter-spacing:1px;font-weight:700;color:#c2410c;margin-top:8px;">
                                        LEFT SCHOOL
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <tr>
                    <td style="font-size:16px;font-weight:700;color:#064e3b;padding-bottom:10px;">
                        Attendance Details
                    </td>
                </tr>

                <tr>
                    <td>
                        <table role="presentation" width="100%" cellpadding="10" cellspacing="0"
                            style="font-size:14px;color:#475569;border-collapse:collapse;">

                            <tr>
                                <td style="color:#64748b;border-bottom:1px solid #e2e8f0;">Student Name</td>
                                <td align="right" style="font-weight:700;color:#1e293b;border-bottom:1px solid #e2e8f0;">
                                    {{ $studentName }}
                                </td>
                            </tr>

                            <tr>
                                <td style="color:#64748b;border-bottom:1px solid #e2e8f0;">Grade &amp; Section</td>
                                <td align="right" style="font-weight:700;color:#1e293b;border-bottom:1px solid #e2e8f0;">
                                    {{ $gradeSection }}
                                </td>
                            </tr>

                            <tr>
                                <td style="color:#64748b;border-bottom:1px solid #e2e8f0;">Date</td>
                                <td align="right" style="font-weight:700;color:#1e293b;border-bottom:1px solid #e2e8f0;">
                                    {{ $date }}
                                </td>
                            </tr>

                            <tr>
                                <td style="color:#64748b;">Time</td>
                                <td align="right" style="font-weight:700;color:#1e293b;">
                                    {{ $time }}
                                </td>
                            </tr>

                        </table>
                    </td>
                </tr>

                <tr>
                    <td style="padding-top:24px;font-size:13px;line-height:1.7;color:#64748b;">
                        Your child's departure has been successfully recorded in the school's attendance monitoring system.
                        Thank you for staying informed about your child's school attendance.
                    </td>
                </tr>

                <tr>
                    <td style="padding-top:24px;border-top:1px solid #e2e8f0;font-size:12px;color:#94a3b8;">
                        &copy; {{ date('Y') }} Eugenio Cabezas National High School. All rights reserved.
                        <br><br>
                        Automated Attendance Notification
                        <br>
                        This is an automated message. Please do not reply.
                    </td>
                </tr>

            </table>

        </td>
    </tr>
</table>

</body>
</html>
```