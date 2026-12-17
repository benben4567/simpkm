<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta content="width=device-width, initial-scale=1, shrink-to-fit=no" name="viewport">
    <meta name="robots" content="noindex">
    <title>@yield('code') &middot; @yield('title') | {{ config('app.name', 'SIMPKM') }}</title>

    <link href="{{ asset('img/favicon.ico') }}" rel="icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">

    {{-- Sengaja tanpa JS/library; hanya CSS statis, agar tetap tampil walau aplikasi sedang bermasalah. --}}
    <link href="{{ asset('css/theme.css') . '?v=' . @filemtime(public_path('css/theme.css')) }}" rel="stylesheet">

    <style>
        /* Penyesuaian khusus halaman ini (tema dasar: public/css/theme.css) */
        .bg-grid { -webkit-mask-image: radial-gradient(ellipse at 50% 40%, #000 25%, transparent 75%); mask-image: radial-gradient(ellipse at 50% 40%, #000 25%, transparent 75%); }
        .blob { opacity: .5; }
        .blob.b1 { top: -280px; left: -220px; }
        .blob.b2 { top: auto; bottom: -280px; right: -220px; }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
            background: var(--bg); color: var(--text);
            min-height: 100vh; overflow-x: hidden; -webkit-font-smoothing: antialiased;
            display: flex; flex-direction: column;
        }


        header { padding: 24px 0; }
        .container { width: min(1080px, 92%); margin-inline: auto; }
        .brand { display: inline-flex; align-items: center; gap: 10px; font-weight: 800; letter-spacing: .5px; font-size: 1.15rem; }
        .brand img { width: 34px; height: 34px; object-fit: contain; }
        .brand b { color: var(--accent); }

        main { flex: 1; display: grid; place-items: center; padding: 20px 0 60px; }
        .box { text-align: center; max-width: 560px; animation: rise .7s cubic-bezier(.2,.8,.2,1) both; }
        @keyframes rise { from { opacity: 0; transform: translateY(24px); } to { opacity: 1; transform: none; } }

        .code {
            position: relative; display: inline-block;
            font-size: clamp(6rem, 22vw, 11rem); font-weight: 800; line-height: 1; letter-spacing: -6px;
            background: linear-gradient(90deg, var(--primary), var(--accent), var(--pink), var(--primary));
            background-size: 300% auto;
            -webkit-background-clip: text; background-clip: text;
            color: transparent; -webkit-text-fill-color: transparent;
            animation: simpkm-shine 8s linear infinite;
        }

        .icon {
            width: 64px; height: 64px; margin: -18px auto 22px; position: relative;
            display: grid; place-items: center; border-radius: 20px; font-size: 1.6rem;
            background: rgba(13, 20, 51, .9); border: 1px solid var(--glass-border);
            box-shadow: 0 0 0 8px var(--bg), 0 0 40px rgba(79,124,255,.45);
            animation: bob 4s ease-in-out infinite;
        }
        @keyframes bob { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }

        h1 { font-size: clamp(1.6rem, 4vw, 2.1rem); font-weight: 800; letter-spacing: -.6px; }
        .desc { color: var(--muted); margin-top: 12px; line-height: 1.7; font-size: 1.02rem; }
        .detail {
            display: inline-block; margin-top: 16px; padding: 8px 14px; border-radius: 12px; font-size: .88rem;
            background: var(--glass); border: 1px solid var(--glass-border); color: #c5cde8;
        }

        .actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-top: 32px; }
        .btn {
            display: inline-flex; align-items: center; gap: 10px; cursor: pointer; border: 0;
            padding: 13px 22px; border-radius: 999px; font: inherit; font-weight: 700; font-size: .95rem; color: #fff;
            transition: transform .2s, box-shadow .2s, background .2s;
        }
        .btn-primary { background: linear-gradient(135deg, var(--primary), #7c5cff); box-shadow: 0 10px 30px -10px rgba(79,124,255,.8); }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 16px 40px -10px rgba(79,124,255,.95); }
        .btn-ghost { background: var(--glass); border: 1px solid var(--glass-border); }
        .btn-ghost:hover { background: rgba(255,255,255,.1); transform: translateY(-2px); }

        footer { padding: 24px 0; text-align: center; color: #6b7499; font-size: .85rem; }

    </style>
</head>

<body class="theme-dark">
    <div class="bg-grid"></div>
    <div class="blob b1"></div>
    <div class="blob b2"></div>

    <header>
        <div class="container">
            <a href="{{ url('/') }}" class="brand">
                <img src="{{ asset('img/logo.png') }}" alt="Logo">
                <span>SIM<b>PKM</b></span>
            </a>
        </div>
    </header>

    <main>
        <div class="box">
            <div class="code">@yield('code')</div>
            <div class="icon"><i class="bi @yield('icon', 'bi-exclamation-triangle')"></i></div>
            <h1>@yield('message')</h1>
            <p class="desc">@yield('description')</p>
            @hasSection('detail')
                <div class="detail">@yield('detail')</div>
            @endif

            <div class="actions">
                @hasSection('actions')
                    @yield('actions')
                @else
                    <a href="{{ url('/') }}" class="btn btn-primary"><i class="bi bi-house"></i> Kembali ke Beranda</a>
                    <a href="javascript:history.back()" class="btn btn-ghost"><i class="bi bi-arrow-left"></i> Halaman Sebelumnya</a>
                @endif
            </div>
        </div>
    </main>

    <footer>&copy; {{ date('Y') }} UPTI ITSK RS dr. Soepraoen</footer>
</body>

</html>
