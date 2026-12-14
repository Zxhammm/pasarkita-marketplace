<!DOCTYPE html>
<html lang="id">
<body style="margin:0;background:#F7F4EE;font-family:Arial,Helvetica,sans-serif;color:#1C1917;">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 12px;">
    <tr><td align="center">
        <table width="480" cellpadding="0" cellspacing="0" style="background:#FFFFFF;border-radius:16px;overflow:hidden;">
            <tr><td style="background:#2E5A44;padding:20px 28px;color:#fff;font-size:20px;font-weight:bold;">PasarKita</td></tr>
            <tr><td style="padding:28px;">
                <p style="margin:0 0 12px;">Halo <b>{{ $user->displayName() }}</b>,</p>
                <p style="margin:0 0 20px;line-height:1.6;">
                    {{ $type === 'reset_pass' ? 'Gunakan kode berikut untuk mereset password akun Anda:' : 'Gunakan kode berikut untuk memverifikasi akun Anda:' }}
                </p>
                <div style="text-align:center;font-size:34px;letter-spacing:10px;font-weight:bold;background:#F3EADF;color:#8B5E3C;border-radius:12px;padding:18px 0;">{{ $code }}</div>
                <p style="margin:20px 0 0;font-size:13px;color:#78716c;line-height:1.6;">Kode berlaku selama 5 menit. Jangan berikan kode ini kepada siapa pun, termasuk pihak yang mengaku dari PasarKita.</p>
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
