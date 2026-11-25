<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">

        <title>@yield('title') — AdScope Wall</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700;800&display=swap" rel="stylesheet">

        <style>
            *, *::before, *::after { box-sizing: border-box; }
            html, body { height: 100%; margin: 0; }
            body {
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
                text-align: center;
            }
            .logo {
                font-size: 19px;
                font-weight: 800;
                letter-spacing: -0.3px;
                text-align: right;
                margin-bottom: 18px;
            }
            .logo b { color: #FF5938; }
            .code {
                font-size: 52px;
                font-weight: 800;
                line-height: 1;
                color: #FF5938;
                margin-bottom: 10px;
            }
            h1 { margin: 0 0 6px; font-size: 21px; font-weight: 800; }
            p { margin: 0 0 20px; font-size: 15px; color: #7a766c; }
            .btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                padding: 12px 22px;
                border-radius: 10px;
                font-family: inherit;
                font-size: 15px;
                font-weight: 800;
                text-decoration: none;
                background: #FF5938;
                color: #fff;
                border: 1px solid transparent;
            }
            .btn:hover { background: #e04420; }
            @media (prefers-color-scheme: dark) {
                body { background: #161615; color: #EDEDEC; }
                .card { background: #20201E; border-color: #3E3E3A; }
            }
        </style>
    </head>
    <body>
        <main class="card">
            <div class="logo">Ad<b>Scope</b> Wall</div>
            <div class="code">@yield('code')</div>
            <h1>@yield('title')</h1>
            <p>@yield('message')</p>
            <a class="btn" href="{{ config('services.frontend_url', '/') }}">العودة إلى الصفحة الرئيسية</a>
        </main>
    </body>
</html>
