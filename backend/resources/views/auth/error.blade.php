<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $heading ?? 'تعذّر تسجيل الدخول' }} — AdScope Wall</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #F5F3ED;
            color: #20201E;
            font-family: 'Tajawal', 'Segoe UI', Tahoma, Arial, sans-serif;
            line-height: 1.8;
        }
        .card {
            width: 100%;
            max-width: 460px;
            background: #FFFFFF;
            border: 1px solid #E5E1D7;
            border-radius: 14px;
            padding: 28px;
            box-shadow: 0 1px 2px rgba(32, 32, 30, 0.05);
        }
        .logo { font-size: 19px; font-weight: 800; letter-spacing: -0.3px; margin-bottom: 18px; }
        .logo b { color: #FF5938; }
        .icon {
            width: 44px; height: 44px;
            display: grid; place-items: center;
            border-radius: 50%;
            background: #f6dcda;
            color: #d6453d;
            font-size: 24px;
            font-weight: 800;
            margin-bottom: 14px;
        }
        h1 { margin: 0 0 6px; font-size: 22px; font-weight: 800; }
        p { margin: 0 0 18px; font-size: 15px; color: #7a766c; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; }
        .btn {
            flex: 1 1 auto;
            min-width: 150px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 18px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 15px;
            font-weight: 800;
            text-decoration: none;
            border: 1px solid transparent;
            cursor: pointer;
        }
        .btn-primary { background: #FF5938; color: #fff; }
        .btn-primary:hover { background: #e04420; }
        .btn-ghost { background: #fff; color: #20201E; border-color: #E5E1D7; }
        .btn-ghost:hover { background: #F5F3ED; }
        @media (prefers-color-scheme: dark) {
            body { background: #161615; color: #EDEDEC; }
            .card { background: #20201E; border-color: #3E3E3A; }
            .btn-ghost { background: #20201E; color: #EDEDEC; border-color: #3E3E3A; }
            .btn-ghost:hover { background: #2a2a28; }
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="logo">Ad<b>Scope</b> Wall</div>
        <div class="icon" aria-hidden="true">!</div>
        <h1>{{ $heading ?? 'تعذّر تسجيل الدخول' }}</h1>
        <p>{{ $message ?? 'حدث خطأ غير متوقع أثناء تسجيل الدخول باستخدام Google. حاول مرة أخرى.' }}</p>
        <div class="actions">
            <a class="btn btn-primary" href="{{ $retryUrl }}">المحاولة مرة أخرى</a>
            <a class="btn btn-ghost" href="{{ $loginUrl }}">تسجيل الدخول بالبريد</a>
        </div>
    </main>
</body>
</html>
