<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Код для входа в Байкал Шале</title>
</head>
<body style="margin:0;background-color:#f5f3ee;color:#292821;font-family:Arial,Helvetica,sans-serif;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f5f3ee;">
    <tr><td align="center" style="padding:24px 12px;">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:480px;background-color:#ffffff;border:1px solid #ddd8ce;border-radius:16px;">
            <tr><td style="padding:28px 24px 20px;border-bottom:1px solid #e6e2da;">
                <p style="margin:0;font:700 22px/28px Georgia,serif;color:#624827;">Байкал Шале</p>
            </td></tr>
            <tr><td style="padding:24px;">
                <h1 style="margin:0 0 12px;font-size:24px;line-height:30px;">Код для входа</h1>
                <p style="margin:0 0 20px;font-size:16px;line-height:24px;">Введите этот код в той вкладке, где вы открыли кабинет гостя.</p>
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                    <tr><td align="center" bgcolor="#f5efe3" style="padding:18px 6px;background-color:#f5efe3;border:1px solid #d5c4a5;border-radius:10px;">
                        <strong dir="ltr" style="font:700 36px/44px 'Courier New',monospace;letter-spacing:4px;white-space:nowrap;color:#413019;user-select:all;-webkit-user-select:all;">{{ $code }}</strong>
                    </td></tr>
                </table>
                <p style="margin:12px 0 0;font-size:14px;line-height:21px;color:#59564d;">Чтобы скопировать код, выделите шесть цифр. На телефоне нажмите и удерживайте их.</p>
                <p style="margin:20px 0 0;font-size:16px;line-height:24px;">Код действует {{ $minutes }} минут. Никому его не сообщайте.</p>
            </td></tr>
            <tr><td style="padding:16px 24px;border-top:1px solid #e6e2da;font-size:14px;line-height:21px;color:#59564d;">
                Если вы не запрашивали код, просто проигнорируйте письмо.
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
