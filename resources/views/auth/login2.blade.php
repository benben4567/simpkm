<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta content="width=device-width, initial-scale=1, shrink-to-fit=no" name="viewport">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Login | {{ config('app.name') }}</title>

    <link href="{{ asset('img/favicon.ico') }}" rel="icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">

    <link href="{{ asset('css/theme.css') . '?v=' . @filemtime(public_path('css/theme.css')) }}" rel="stylesheet">

    <style>
        /* Tema dasar: public/css/theme.css */

        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background: var(--bg); color: var(--text);
            min-height: 100vh; overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* Background (sama dengan landing) */


        /* Layout */
        .wrap {
            min-height: 100vh; width: min(1180px, 92%); margin-inline: auto;
            display: grid; grid-template-columns: 1.1fr 1fr; gap: 56px; align-items: center;
            padding: 40px 0;
        }
        .wrap > * { min-width: 0; }

        /* Showcase kiri */
        .back {
            display: inline-flex; align-items: center; gap: 8px; color: var(--muted);
            font-size: .9rem; font-weight: 500; margin-bottom: 40px; transition: color .2s;
        }
        .back:hover { color: #fff; }
        .back i { transition: transform .2s; }
        .back:hover i { transform: translateX(-4px); }
        .showcase h1 { font-size: clamp(2.2rem, 4.2vw, 3.4rem); font-weight: 800; line-height: 1.1; letter-spacing: -1.2px; }
        .showcase p { color: var(--muted); margin-top: 18px; line-height: 1.7; max-width: 460px; font-size: 1.05rem; }
        .perks { list-style: none; margin-top: 34px; display: grid; gap: 14px; }
        .perks li { display: flex; align-items: center; gap: 14px; color: var(--text); font-weight: 500; }
        .perks i {
            width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; font-size: 1.05rem;
            background: linear-gradient(135deg, rgba(79,124,255,.25), rgba(34,211,238,.15));
            border: 1px solid var(--glass-border);
        }

        /* Kartu login */
        .card {
            position: relative; padding: 40px 36px; border-radius: 28px;
            background: linear-gradient(160deg, rgba(255,255,255,.09), rgba(255,255,255,.03));
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 40px 80px -30px rgba(0,0,0,.7);
            animation: rise .7s cubic-bezier(.2,.8,.2,1) both;
        }
        .card {
            border-top-color: rgba(79,124,255,.45);
            border-left-color: rgba(79,124,255,.3);
            box-shadow: 0 40px 80px -30px rgba(0,0,0,.7), inset 0 1px 0 rgba(255,255,255,.08), 0 0 60px -20px rgba(79,124,255,.35);
        }
        @keyframes rise { from { opacity: 0; transform: translateY(24px); } to { opacity: 1; transform: none; } }

        .card-head { display: flex; align-items: center; gap: 14px; margin-bottom: 28px; }
        .card-head img { width: 52px; height: 52px; object-fit: contain; }
        .card-head h2 { font-size: 1.45rem; font-weight: 800; }
        .card-head p { color: var(--muted); font-size: .9rem; margin-top: 2px; }

        .alert {
            display: flex; gap: 10px; align-items: flex-start;
            padding: 12px 14px; border-radius: 14px; margin-bottom: 20px; font-size: .9rem;
            background: rgba(248,113,113,.1); border: 1px solid rgba(248,113,113,.35); color: #fecaca;
        }
        .alert > div { display: grid; gap: 2px; }
        .alert b { color: #fff; }
        .card.has-error { animation: rise .7s cubic-bezier(.2,.8,.2,1) both, shake .45s .25s; }
        @keyframes shake { 0%,100% { transform: none; } 20%,60% { transform: translateX(-8px); } 40%,80% { transform: translateX(8px); } }
        .alert.ok { background: rgba(74,222,128,.1); border-color: rgba(74,222,128,.35); color: #bbf7d0; }

        .field { margin-bottom: 18px; }
        .field label { display: block; font-size: .85rem; font-weight: 600; margin-bottom: 8px; color: var(--text); }
        .input {
            position: relative; display: flex; align-items: center;
            background: rgba(7, 11, 31, .55); border: 1px solid var(--glass-border); border-radius: 14px;
            transition: border-color .2s, box-shadow .2s;
        }
        .input:focus-within { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(79,124,255,.18); }
        .input.invalid { border-color: var(--danger); }
        .input > i { padding-left: 16px; color: var(--muted); font-size: 1.05rem; }
        .input input {
            flex: 1; min-width: 0; background: transparent; border: 0; outline: 0;
            padding: 14px 14px; color: #fff; font: inherit; font-size: .97rem;
        }
        .input input::placeholder { color: #5f6a91; }
        .input input:-webkit-autofill {
            -webkit-text-fill-color: #fff;
            -webkit-box-shadow: 0 0 0 100px #0f1636 inset;
            caret-color: #fff;
        }
        .toggle-pw {
            background: none; border: 0; color: var(--muted); cursor: pointer;
            padding: 0 16px; font-size: 1.05rem; height: 100%;
        }
        .toggle-pw:hover { color: #fff; }
        .error { display: block; color: var(--danger); font-size: .82rem; margin-top: 7px; }

        .row-between { display: flex; justify-content: space-between; align-items: center; margin: 6px 0 24px; font-size: .9rem; }
        .check { display: inline-flex; align-items: center; gap: 10px; cursor: pointer; color: var(--muted); user-select: none; }
        .check input { appearance: none; -webkit-appearance: none; width: 18px; height: 18px; border-radius: 6px; border: 1px solid var(--glass-border); background: rgba(7,11,31,.55); display: grid; place-items: center; cursor: pointer; transition: all .2s; }
        .check input:checked { background: linear-gradient(135deg, var(--primary), #7c5cff); border-color: transparent; }
        .check input:checked::after { content: ""; width: 5px; height: 9px; border: solid #fff; border-width: 0 2px 2px 0; transform: rotate(45deg) translate(-1px, -1px); }
        .link { color: var(--accent); font-weight: 600; }
        .link:hover { text-decoration: underline; }

        .btn {
            width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 10px;
            padding: 15px 22px; border-radius: 14px; border: 0; cursor: pointer;
            font: inherit; font-weight: 700; font-size: 1rem; color: #fff;
            background: linear-gradient(135deg, var(--primary), #7c5cff);
            box-shadow: 0 10px 30px -10px rgba(79, 124, 255, .8);
            transition: transform .2s, box-shadow .2s, opacity .2s;
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 16px 40px -10px rgba(79, 124, 255, .95); }
        .btn i { transition: transform .2s; }
        .btn:hover i { transform: translateX(4px); }
        .btn[disabled] { opacity: .7; cursor: wait; transform: none; }
        .spinner { width: 18px; height: 18px; border: 2px solid rgba(255,255,255,.4); border-top-color: #fff; border-radius: 50%; animation: spin .7s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        .divider { height: 1px; background: var(--glass-border); margin: 28px 0 20px; }
        .register { text-align: center; color: var(--muted); font-size: .92rem; }
        .copyright { text-align: center; color: #6b7499; font-size: .8rem; margin-top: 22px; }

        @media (max-width: 900px) {
            .wrap { grid-template-columns: 1fr; gap: 28px; padding: 28px 0 40px; }
            .showcase p, .perks { display: none; }
            .back { margin-bottom: 20px; }
            .showcase h1 { font-size: 2rem; }
        }
        @media (max-width: 480px) {
            .card { padding: 30px 22px; border-radius: 22px; }
        }
    </style>
</head>

<body class="theme-dark">
    <div class="bg-grid"></div>
    <div class="blob b1"></div>
    <div class="blob b2"></div>
    <div class="blob b3"></div>

    <main class="wrap">
        <!-- Showcase -->
        <div class="showcase">
            <a href="{{ url('/') }}" class="back"><i class="bi bi-arrow-left"></i> Kembali ke beranda</a>
            <h1>Selamat datang di<br><span class="gradient-text">SIMPKM</span></h1>
            <p>Masuk untuk mengelola tim, mengunggah proposal, dan memantau proses review Program Kreativitas Mahasiswa ITSK RS dr. Soepraoen.</p>
            <ul class="perks">
                <li><i class="bi bi-people"></i> Kelola tim & dosen pembimbing</li>
                <li><i class="bi bi-cloud-arrow-up"></i> Unggah proposal sesuai skema</li>
                <li><i class="bi bi-graph-up-arrow"></i> Pantau review & hasil seleksi</li>
            </ul>
        </div>

        <!-- Form -->
        <div class="card {{ $errors->any() ? 'has-error' : '' }}">
            <div class="card-head">
                <img src="{{ asset('vendor/stisla/img/logo-itsk.png') }}" alt="Logo ITSK">
                <div>
                    <h2>Masuk</h2>
                    <p>Gunakan akun SIMPKM Anda</p>
                </div>
            </div>

            @if (session('status'))
                <div class="alert ok"><i class="bi bi-check-circle"></i> <span>{{ session('status') }}</span></div>
            @endif

            @php
                // auth.failed dikirim Laravel di field "username" saat kombinasi username/password salah
                $authFailed = $errors->first('username') === trans('auth.failed');
            @endphp
            @if ($errors->has('username') || $errors->has('password'))
                <div class="alert" role="alert" id="login-error">
                    <i class="bi bi-exclamation-octagon"></i>
                    <div>
                        @if ($authFailed)
                            <b>Username atau password salah.</b>
                            <span>Periksa kembali, lalu coba lagi. Perhatikan huruf besar/kecil pada password.</span>
                        @else
                            @foreach (array_unique(array_merge($errors->get('username'), $errors->get('password'))) as $msg)
                                <span>{{ $msg }}</span>
                            @endforeach
                        @endif
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" id="login-form" novalidate>
                @csrf

                <div class="field">
                    <label for="username">Username</label>
                    <div class="input @error('username') invalid @enderror">
                        <i class="bi bi-person"></i>
                        <input id="username" type="text" name="username" value="{{ old('username') }}" tabindex="1"
                            placeholder="Masukkan username" required autofocus autocomplete="username">
                    </div>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="input {{ $errors->has('password') || $authFailed ? 'invalid' : '' }}">
                        <i class="bi bi-lock"></i>
                        <input id="password" type="password" name="password" tabindex="2"
                            placeholder="Masukkan password" required autocomplete="current-password">
                        <button type="button" class="toggle-pw" id="toggle-pw" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
                    </div>
                </div>

                <div class="row-between">
                    <label class="check" for="remember-me">
                        <input type="checkbox" name="remember" id="remember-me" tabindex="3" {{ old('remember') ? 'checked' : '' }}>
                        Ingat saya
                    </label>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="link">Lupa password?</a>
                    @endif
                </div>

                <button type="submit" class="btn" tabindex="4" id="submit-btn">
                    Masuk <i class="bi bi-arrow-right"></i>
                </button>
            </form>

            @if (Route::has('register'))
                <div class="divider"></div>
                <div class="register">
                    Belum punya akun? <a href="{{ route('register') }}" class="link">Registrasi di sini</a>
                </div>
            @endif

            <div class="copyright">&copy; {{ date('Y') }} UPTI ITSK RS dr. Soepraoen</div>
        </div>
    </main>

    <script>
        // Tampilkan / sembunyikan password
        document.getElementById('toggle-pw').addEventListener('click', function () {
            const pw = document.getElementById('password');
            const show = pw.type === 'password';
            pw.type = show ? 'text' : 'password';
            this.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
            this.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        });

        // Status loading saat submit
        document.getElementById('login-form').addEventListener('submit', function () {
            const btn = document.getElementById('submit-btn');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner"></span> Memproses...';
        });
    </script>
</body>

</html>
