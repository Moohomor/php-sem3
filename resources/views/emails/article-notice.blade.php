<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Новая статья</title></head>
<body style="font-family:Arial,sans-serif; background:#f4f6f8; padding:24px;">
    <div style="max-width:560px; margin:auto; background:#fff; border-radius:8px; padding:28px; border:1px solid #ddd;">
        <h2 style="color:#2c3e50; margin-top:0;">На сайте опубликована новая статья</h2>
        <p style="color:#555;">Модератор, появилась новая статья — её нужно проверить:</p>
        <div style="margin-top:16px; padding:16px; background:#f8f9fa; border-left:4px solid #2c3e50; border-radius:6px;">
            <h3 style="margin:0; color:#2c3e50;">{{ $article->title }}</h3>
            <small style="color:#888;">{{ $article->created_at ? $article->created_at->format('d.m.Y H:i') : '' }}</small>
            <p style="margin-top:10px; line-height:1.6; color:#333;">{{ $article->content }}</p>
        </div>
        <p style="margin-top:24px; color:#999; font-size:.85rem;">
            Это автоматическое письмо. Отправлено через smtp.mail.ru.
        </p>
    </div>
</body>
</html>
