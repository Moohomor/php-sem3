<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Статистика сайта</title></head>
<body style="font-family:Arial,sans-serif; background:#f4f6f8; padding:24px;">
    <div style="max-width:560px; margin:auto; background:#fff; border-radius:8px; padding:28px; border:1px solid #ddd;">
        <h2 style="color:#2c3e50; margin-top:0;">Статистика сайта за {{ $date }}</h2>
        <p style="color:#555;">Модератор, вот данные об использовании сайта за день:</p>

        <table style="width:100%; border-collapse:collapse; margin-top:18px;">
            <tr>
                <td style="padding:12px 14px; border:1px solid #ddd; background:#f8f9fa;">Просмотры новостей</td>
                <td style="padding:12px 14px; border:1px solid #ddd; font-weight:bold;">{{ $views }}</td>
            </tr>
            <tr>
                <td style="padding:12px 14px; border:1px solid #ddd; background:#f8f9fa;">Новые комментарии</td>
                <td style="padding:12px 14px; border:1px solid #ddd; font-weight:bold;">{{ $comments }}</td>
            </tr>
        </table>

        <p style="margin-top:24px; color:#999; font-size:.85rem;">
            Это автоматическое письмо планировщика задач (ЛР14).
        </p>
    </div>
</body>
</html>
