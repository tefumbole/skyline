<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Withdrawals are turned off</title>
    <style>
        body { margin: 0; background: #f3f6fb; color: #0c1830; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        .card { max-width: 520px; margin: 48px auto; background: #fff; border-radius: 18px; padding: 28px; box-shadow: 0 12px 32px rgba(12,24,48,.08); }
        h1 { margin: 0 0 8px; font-size: 22px; }
        p { margin: 0; color: #5c6b80; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Withdrawals are turned off</h1>
        <p>This hotel is not sending money out. A withdrawal request cannot be submitted.</p>
        @if(session('not_permitted'))<p style="margin-top:12px;color:#9b1c1c;font-weight:700">{{ session('not_permitted') }}</p>@endif
    </div>
</body>
</html>
