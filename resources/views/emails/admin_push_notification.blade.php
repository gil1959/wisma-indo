<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $notifTitle }} - {{ $brandName }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f7fb;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1e293b;line-height:1.6;">
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background-color:#f4f7fb;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:600px;background-color:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
                    <!-- Header -->
                    <tr>
                        <td style="background-color:#0194F3;padding:22px 28px;text-align:left;">
                            <a href="{{ $siteUrl }}" style="color:#ffffff;text-decoration:none;font-size:20px;font-weight:700;letter-spacing:0.2px;">
                                {{ $brandName }}
                            </a>
                            <div style="color:#e0f2fe;font-size:12px;margin-top:4px;">
                                Pemberitahuan Resmi Akun Pengguna
                            </div>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:28px 28px 20px 28px;">
                            <p style="margin:0 0 14px 0;font-size:15px;color:#334155;">
                                Halo <strong>{{ $recipientName }}</strong>,
                            </p>

                            <h1 style="margin:0 0 16px 0;font-size:20px;line-height:1.35;color:#0f172a;font-weight:700;">
                                {{ $notifTitle }}
                            </h1>

                            @if(!empty($notifImageUrl))
                                <div style="margin:0 0 18px 0;">
                                    <img src="{{ $notifImageUrl }}" alt="{{ $notifTitle }}" style="width:100%;max-width:544px;height:auto;border-radius:8px;display:block;border:1px solid #e2e8f0;">
                                </div>
                            @endif

                            <div style="font-size:15px;color:#334155;line-height:1.7;margin:0 0 24px 0;">
                                {!! $notifMessageHtml !!}
                            </div>

                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 20px 0;">
                                <tr>
                                    <td align="center" style="border-radius:8px;background-color:#0194F3;">
                                        <a href="{{ $actionUrl }}" target="_blank" style="display:inline-block;padding:12px 24px;font-size:14px;font-weight:600;color:#ffffff;text-decoration:none;border-radius:8px;">
                                            Lihat di Akun Wismaindo
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0;font-size:13px;color:#64748b;">
                                Jika tombol di atas tidak berfungsi, Anda dapat membuka tautan berikut di browser:<br>
                                <a href="{{ $actionUrl }}" style="color:#0194F3;word-break:break-all;">{{ $actionUrl }}</a>
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#f8fafc;padding:20px 28px;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;line-height:1.6;">
                            <p style="margin:0 0 8px 0;">
                                Anda menerima email ini karena terdaftar sebagai pengguna di <strong>Wismaindo.com</strong>.
                            </p>
                            <p style="margin:0 0 8px 0;">
                                Butuh bantuan? Balas email ini atau hubungi tim kami di
                                <a href="mailto:{{ $supportEmail }}" style="color:#0194F3;text-decoration:none;">{{ $supportEmail }}</a>.
                            </p>
                            <p style="margin:0;color:#94a3b8;">
                                &copy; {{ date('Y') }} {{ $brandName }} &bull;
                                <a href="{{ $siteUrl }}" style="color:#64748b;text-decoration:underline;">Kunjungi Website</a> &bull;
                                <a href="{{ $unsubscribeUrl }}" style="color:#64748b;text-decoration:underline;">Kelola Akun / Berhenti Berlangganan</a>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
