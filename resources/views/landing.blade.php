<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">

    <title>{{ config('app.name') }} - ITSK RS dr. Soepraoen</title>
    <meta content="Sistem Informasi Manajemen PKM - ITSK RS dr. Soepraoen" name="description">
    <meta content="SIM, PKM, ITSK, Soepraoen" name="keywords">

    <link href="{{ asset('img/favicon.ico') }}" rel="icon">
    <link href="{{ asset('img/logo.png') }}" rel="apple-touch-icon">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="{{ asset('vendor/aos/aos.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">

    <link href="{{ asset('css/theme.css') . '?v=' . @filemtime(public_path('css/theme.css')) }}" rel="stylesheet">

    <style>
        /* Penyesuaian khusus halaman ini (tema dasar: public/css/theme.css) */
        .bg-grid { -webkit-mask-image: radial-gradient(ellipse at 50% 0%, #000 30%, transparent 75%); mask-image: radial-gradient(ellipse at 50% 0%, #000 30%, transparent 75%); }
        .blob.b1 { top: -160px; left: -120px; }
        .blob.b2 { top: 20%; right: -140px; }
        .blob.b3 { bottom: -180px; left: 35%; }

        html { scroll-behavior: smooth; }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background: var(--bg);
            color: var(--text);
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }
        .container { width: min(1180px, 92%); margin-inline: auto; }

        /* ---------- Background ---------- */

        /* ---------- Header ---------- */
        header {
            position: fixed; top: 16px; left: 0; right: 0; z-index: 50;
        }
        .nav {
            display: flex; align-items: center; justify-content: space-between;
            padding: 12px 14px 12px 22px;
            background: rgba(13, 20, 51, .55);
            border: 1px solid var(--glass-border);
            border-radius: 999px;
            backdrop-filter: blur(14px);
            transition: background .3s;
        }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; letter-spacing: .5px; font-size: 1.15rem; }
        .brand img { width: 34px; height: 34px; object-fit: contain; }
        .brand span b { background: linear-gradient(90deg, var(--primary), var(--accent)); -webkit-background-clip: text; background-clip: text; color: transparent; -webkit-text-fill-color: transparent; display: inline-block; }
        .nav-links { display: flex; align-items: center; gap: 6px; }
        .nav-links a.link {
            padding: 8px 16px; border-radius: 999px; color: var(--muted); font-weight: 500; font-size: .95rem;
            transition: color .2s, background .2s;
        }
        .nav-links a.link:hover { color: #fff; background: var(--glass); }
        .socials { display: flex; gap: 4px; margin: 0 6px; }
        .socials a {
            width: 36px; height: 36px; display: grid; place-items: center; border-radius: 50%;
            color: var(--muted); transition: all .2s;
        }
        .socials a:hover { color: #fff; background: var(--glass); transform: translateY(-2px); }

        .btn {
            display: inline-flex; align-items: center; gap: 10px;
            padding: 12px 22px; border-radius: 999px; font-weight: 700; font-size: .95rem;
            transition: transform .2s, box-shadow .2s, background .2s; cursor: pointer; border: 0;
        }
        .btn-primary {
            color: #fff;
            background: linear-gradient(135deg, var(--primary), #7c5cff);
            box-shadow: 0 10px 30px -10px rgba(79, 124, 255, .8);
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 16px 40px -10px rgba(79, 124, 255, .95); }
        .btn-primary i { transition: transform .2s; }
        .btn-primary:hover i { transform: translateX(4px); }
        .btn-ghost { color: var(--text); background: var(--glass); border: 1px solid var(--glass-border); }
        .btn-ghost:hover { background: rgba(255,255,255,.1); transform: translateY(-2px); }
        .btn-sm { padding: 9px 18px; font-size: .9rem; }

        /* ---------- Hero ---------- */
        .hero { min-height: 100vh; display: flex; align-items: center; padding: 140px 0 80px; }
        .hero-grid { display: grid; grid-template-columns: 1.05fr 1fr; gap: 48px; align-items: center; }
        .badge {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 6px 14px 6px 6px; border-radius: 999px;
            background: var(--glass); border: 1px solid var(--glass-border);
            font-size: .85rem; color: var(--muted); margin-bottom: 24px;
        }
        .badge .dot {
            padding: 3px 10px; border-radius: 999px; font-weight: 700; font-size: .75rem; color: #04122e;
            background: linear-gradient(90deg, var(--accent), #a5f3fc);
        }
        .hero h1 {
            font-size: clamp(2.4rem, 5vw, 4rem); line-height: 1.08; font-weight: 800; letter-spacing: -1.5px;
        }
        .hero p.lead { margin-top: 22px; font-size: 1.12rem; line-height: 1.7; color: var(--muted); max-width: 540px; }
        .typed { color: #fff; font-weight: 600; white-space: nowrap; border-right: 2px solid var(--accent); padding-right: 4px; animation: caret 1s step-end infinite; }
        @keyframes caret { 50% { border-color: transparent; } }
        .hero-cta { display: flex; flex-wrap: wrap; gap: 14px; margin-top: 34px; }

        .stats { display: flex; gap: 34px; margin-top: 48px; flex-wrap: wrap; }
        .stat strong { display: block; font-size: 1.6rem; font-weight: 800; }
        .stat span { font-size: .85rem; color: var(--muted); }

        /* Hero visual */
        .visual { position: relative; perspective: 1200px; }
        .visual-card {
            position: relative; border-radius: 28px; padding: 22px;
            background: linear-gradient(160deg, rgba(255,255,255,.1), rgba(255,255,255,.02));
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(10px);
            box-shadow: 0 40px 80px -30px rgba(0,0,0,.7);
            transform-style: preserve-3d; transition: transform .15s ease-out;
        }
        .visual-card img { width: 100%; display: block; border-radius: 18px; background: #f4f7ff; }
        .chip {
            position: absolute; display: flex; align-items: center; gap: 10px;
            padding: 12px 16px; border-radius: 16px;
            background: rgba(13, 20, 51, .85); border: 1px solid var(--glass-border);
            backdrop-filter: blur(12px); box-shadow: 0 20px 40px -15px rgba(0,0,0,.6);
            font-size: .85rem; animation: bob 5s ease-in-out infinite;
        }
        .chip i { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; font-size: 1rem; }
        .chip small { display: block; color: var(--muted); font-size: .72rem; }
        .chip.c1 { top: -18px; left: -28px; }
        .chip.c1 i { background: rgba(34, 211, 238, .18); color: var(--accent); }
        .chip.c2 { bottom: 40px; right: -30px; animation-delay: -2.5s; }
        .chip.c2 i { background: rgba(192, 132, 252, .18); color: var(--pink); }
        .chip.c3 { bottom: -20px; left: 30px; animation-delay: -1.2s; }
        .chip.c3 i { background: rgba(74, 222, 128, .18); color: #4ade80; }
        @keyframes bob { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }

        /* ---------- Sections ---------- */
        section.block { padding: 100px 0; }
        .section-head { text-align: center; max-width: 640px; margin: 0 auto 56px; }
        .eyebrow { color: var(--accent); font-weight: 700; font-size: .8rem; letter-spacing: 2px; text-transform: uppercase; }
        .section-head h2 { font-size: clamp(1.8rem, 3.4vw, 2.6rem); font-weight: 800; letter-spacing: -1px; margin-top: 10px; }
        .section-head p { color: var(--muted); margin-top: 14px; line-height: 1.7; }

        .features { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .feature {
            position: relative; padding: 30px; border-radius: 22px;
            background: var(--glass); border: 1px solid var(--glass-border);
            overflow: hidden; transition: transform .3s, border-color .3s;
        }
        .feature::before {
            content: ""; position: absolute; inset: 0; opacity: 0; transition: opacity .3s;
            background: radial-gradient(400px circle at var(--mx, 50%) var(--my, 50%), rgba(79,124,255,.18), transparent 40%);
        }
        .feature:hover { transform: translateY(-6px); border-color: rgba(79,124,255,.5); }
        .feature:hover::before { opacity: 1; }
        .feature .ic {
            width: 52px; height: 52px; border-radius: 14px; display: grid; place-items: center; font-size: 1.4rem;
            background: linear-gradient(135deg, rgba(79,124,255,.25), rgba(34,211,238,.15)); color: #fff;
            margin-bottom: 20px; position: relative;
        }
        .feature h3 { font-size: 1.15rem; font-weight: 700; margin-bottom: 8px; position: relative; }
        .feature p { color: var(--muted); font-size: .95rem; line-height: 1.65; position: relative; }

        /* Steps */
        .steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; position: relative; }
        .steps::before {
            content: ""; position: absolute; top: 30px; left: 12%; right: 12%; height: 2px;
            background: linear-gradient(90deg, transparent, var(--primary), var(--accent), var(--pink), transparent);
            opacity: .5;
        }
        .step { text-align: center; position: relative; }
        .step .num {
            width: 60px; height: 60px; margin: 0 auto 18px; border-radius: 50%;
            display: grid; place-items: center; font-weight: 800; font-size: 1.2rem;
            background: var(--bg-2); border: 2px solid var(--primary);
            box-shadow: 0 0 0 8px rgba(79,124,255,.08), 0 0 30px rgba(79,124,255,.4);
        }
        .step h4 { font-weight: 700; margin-bottom: 6px; }
        .step p { color: var(--muted); font-size: .9rem; line-height: 1.6; }

        /* CTA */
        .cta {
            position: relative; overflow: hidden; text-align: center;
            padding: 64px 32px; border-radius: 32px;
            background: linear-gradient(135deg, #3b5bff 0%, #7c5cff 50%, #22d3ee 100%);
        }
        .cta::after {
            content: ""; position: absolute; inset: 0;
            background-image: radial-gradient(rgba(255,255,255,.25) 1px, transparent 1px);
            background-size: 22px 22px; opacity: .35; pointer-events: none;
        }
        .cta h2 { font-size: clamp(1.7rem, 3vw, 2.4rem); font-weight: 800; position: relative; z-index: 1; }
        .cta p { margin: 12px auto 28px; max-width: 520px; opacity: .9; position: relative; z-index: 1; }
        .cta .btn { position: relative; z-index: 1; background: #fff; color: #1e2a78; }
        .cta .btn:hover { transform: translateY(-2px); box-shadow: 0 14px 30px -10px rgba(0,0,0,.4); }

        footer { padding: 40px 0; border-top: 1px solid var(--glass-border); margin-top: 80px; }
        footer .row { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; color: var(--muted); font-size: .9rem; }

        /* ---------- Responsive ---------- */
        @media (max-width: 992px) {
            .hero-grid { grid-template-columns: 1fr; }
            .visual { max-width: 560px; margin: 20px auto 0; }
            .features { grid-template-columns: 1fr 1fr; }
            .steps { grid-template-columns: 1fr 1fr; row-gap: 40px; }
            .steps::before { display: none; }
        }
        @media (max-width: 640px) {
            .socials, .nav-links a.link { display: none; }
            .features, .steps { grid-template-columns: 1fr; }
            .chip.c1 { left: -6px; } .chip.c2 { right: -6px; }
            .hero { padding-top: 120px; }
        }
    </style>
</head>

<body class="theme-dark">
    <div class="bg-grid"></div>
    <div class="blob b1"></div>
    <div class="blob b2"></div>
    <div class="blob b3"></div>

    <!-- Header -->
    <header>
        <div class="container">
            <nav class="nav">
                <a href="{{ url('/') }}" class="brand">
                    <img src="{{ asset('img/logo.png') }}" alt="Logo">
                    <span>SIM<b>PKM</b></span>
                </a>
                <div class="nav-links">
                    <a class="link" href="#fitur">Fitur</a>
                    <a class="link" href="#alur">Alur</a>
                    <a class="link" href="{{ route('panduan') }}">Panduan</a>
                    <div class="socials">
                        <a href="https://www.facebook.com/itsksoepraoenmalang" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                        <a href="https://www.instagram.com/itsk_soepraoen/" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                        <a href="https://www.tiktok.com/@itsksoepraoen" target="_blank" rel="noopener" aria-label="TikTok"><i class="bi bi-tiktok"></i></a>
                    </div>
                    @auth
                        <a href="{{ route('home') }}" class="btn btn-primary btn-sm">Beranda <i class="bi bi-arrow-right"></i></a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary btn-sm">Masuk <i class="bi bi-arrow-right"></i></a>
                    @endauth
                </div>
            </nav>
        </div>
    </header>

    <!-- Hero -->
    <section class="hero">
        <div class="container hero-grid">
            <div data-aos="fade-up">
                <div class="badge"><span class="dot">PKM {{ date('Y') }}</span> ITSK RS dr. Soepraoen Malang</div>
                <h1>Wujudkan Ide Kreatif<br>Lewat <span class="gradient-text">SIMPKM</span></h1>
                <p class="lead">
                    Sistem Informasi Manajemen Program Kreativitas Mahasiswa untuk
                    <span class="typed" id="typed">mengajukan proposal</span>
                    — semua dalam satu platform yang terintegrasi.
                </p>
                <div class="hero-cta">
                    @auth
                        <a href="{{ route('home') }}" class="btn btn-primary">Buka Beranda <i class="bi bi-arrow-right"></i></a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary">Mulai Sekarang <i class="bi bi-arrow-right"></i></a>
                    @endauth
                    <a href="{{ route('panduan') }}" class="btn btn-ghost"><i class="bi bi-book"></i> Baca Panduan</a>
                </div>
                <div class="stats">
                    <div class="stat"><strong>5+</strong><span>Skema PKM</span></div>
                    <div class="stat"><strong>100%</strong><span>Proses Online</span></div>
                    <div class="stat"><strong>24/7</strong><span>Akses Sistem</span></div>
                </div>
            </div>

            <div class="visual" data-aos="zoom-in" data-aos-delay="150">
                <div class="visual-card" id="tilt">
                    <img src="{{ asset('img/hero-img.png') }}" alt="Ilustrasi SIMPKM">
                </div>
                <div class="chip c1"><i class="bi bi-file-earmark-arrow-up"></i><div><b>Proposal terunggah</b><small>Baru saja</small></div></div>
                <div class="chip c2"><i class="bi bi-person-check"></i><div><b>Review selesai</b><small>Reviewer internal</small></div></div>
                <div class="chip c3"><i class="bi bi-graph-up-arrow"></i><div><b>Monitoring progres</b><small>Real-time</small></div></div>
            </div>
        </div>
    </section>

    <!-- Fitur -->
    <section class="block" id="fitur">
        <div class="container">
            <div class="section-head" data-aos="fade-up">
                <div class="eyebrow">Fitur Unggulan</div>
                <h2>Semua kebutuhan PKM, satu tempat</h2>
                <p>Dari pembentukan tim hingga pelaporan akhir, SIMPKM membantu mahasiswa, dosen pembimbing, dan reviewer bekerja lebih cepat.</p>
            </div>
            <div class="features">
                <div class="feature" data-aos="fade-up">
                    <div class="ic"><i class="bi bi-people"></i></div>
                    <h3>Manajemen Tim</h3>
                    <p>Bentuk tim, undang anggota, dan tentukan dosen pembimbing dengan mudah.</p>
                </div>
                <div class="feature" data-aos="fade-up" data-aos-delay="100">
                    <div class="ic"><i class="bi bi-cloud-arrow-up"></i></div>
                    <h3>Unggah Proposal</h3>
                    <p>Kirim proposal sesuai skema PKM dan pantau statusnya kapan saja.</p>
                </div>
                <div class="feature" data-aos="fade-up" data-aos-delay="200">
                    <div class="ic"><i class="bi bi-clipboard-check"></i></div>
                    <h3>Review Terstruktur</h3>
                    <p>Penilaian oleh reviewer dengan rubrik yang jelas dan umpan balik transparan.</p>
                </div>
                <div class="feature" data-aos="fade-up">
                    <div class="ic"><i class="bi bi-bar-chart-line"></i></div>
                    <h3>Rekap & Statistik</h3>
                    <p>Dashboard rekapitulasi per tahun untuk memantau capaian PKM institusi.</p>
                </div>
                <div class="feature" data-aos="fade-up" data-aos-delay="100">
                    <div class="ic"><i class="bi bi-bell"></i></div>
                    <h3>Notifikasi</h3>
                    <p>Tidak ada lagi tenggat yang terlewat berkat pengingat otomatis.</p>
                </div>
                <div class="feature" data-aos="fade-up" data-aos-delay="200">
                    <div class="ic"><i class="bi bi-shield-check"></i></div>
                    <h3>Aman & Terpusat</h3>
                    <p>Dokumen tersimpan aman di cloud dan dapat diakses sesuai peran pengguna.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Alur -->
    <section class="block" id="alur">
        <div class="container">
            <div class="section-head" data-aos="fade-up">
                <div class="eyebrow">Alur Pengajuan</div>
                <h2>Empat langkah menuju PKM</h2>
            </div>
            <div class="steps">
                <div class="step" data-aos="fade-up"><div class="num">1</div><h4>Masuk</h4><p>Login menggunakan akun kampus Anda.</p></div>
                <div class="step" data-aos="fade-up" data-aos-delay="100"><div class="num">2</div><h4>Bentuk Tim</h4><p>Lengkapi anggota dan pilih pembimbing.</p></div>
                <div class="step" data-aos="fade-up" data-aos-delay="200"><div class="num">3</div><h4>Unggah Proposal</h4><p>Kirim berkas proposal sesuai skema.</p></div>
                <div class="step" data-aos="fade-up" data-aos-delay="300"><div class="num">4</div><h4>Review & Hasil</h4><p>Pantau penilaian dan hasil seleksi.</p></div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="container" data-aos="zoom-in">
        <div class="cta">
            <h2>Siap mewujudkan ide kreatifmu?</h2>
            <p>Bergabung dan mulai perjalanan PKM bersama ITSK RS dr. Soepraoen.</p>
            @auth
                <a href="{{ route('home') }}" class="btn">Buka Beranda <i class="bi bi-arrow-right"></i></a>
            @else
                <a href="{{ route('login') }}" class="btn">Masuk Sekarang <i class="bi bi-arrow-right"></i></a>
            @endauth
        </div>
    </section>

    <footer>
        <div class="container row">
            <span>&copy; {{ date('Y') }} {{ config('app.name') }} &middot; ITSK RS dr. Soepraoen Malang</span>
            <span><a href="{{ route('panduan') }}">Panduan</a></span>
        </div>
    </footer>

    <script src="{{ asset('vendor/aos/aos.js') }}"></script>
    <script>
        AOS.init({ duration: 800, once: true, easing: 'ease-out-cubic' });

        // Typing effect
        (function () {
            const el = document.getElementById('typed');
            const words = ['mengajukan proposal', 'membentuk tim', 'memantau review', 'melihat hasil seleksi'];
            let w = 0, i = words[0].length, del = true;
            (function tick() {
                const word = words[w];
                el.textContent = word.slice(0, i);
                if (del) { i--; if (i < 0) { del = false; w = (w + 1) % words.length; i = 0; } }
                else { i++; if (i > words[w].length) { del = true; setTimeout(tick, 1600); return; } }
                setTimeout(tick, del ? 40 : 80);
            })();
        })();

        // 3D tilt on hero card
        (function () {
            const card = document.getElementById('tilt');
            const wrap = card.parentElement;
            wrap.addEventListener('mousemove', e => {
                const r = wrap.getBoundingClientRect();
                const x = (e.clientX - r.left) / r.width - .5;
                const y = (e.clientY - r.top) / r.height - .5;
                card.style.transform = `rotateY(${x * 12}deg) rotateX(${-y * 12}deg)`;
            });
            wrap.addEventListener('mouseleave', () => card.style.transform = '');
        })();

        // Spotlight on feature cards
        document.querySelectorAll('.feature').forEach(f => {
            f.addEventListener('mousemove', e => {
                const r = f.getBoundingClientRect();
                f.style.setProperty('--mx', (e.clientX - r.left) + 'px');
                f.style.setProperty('--my', (e.clientY - r.top) + 'px');
            });
        });
    </script>
</body>

</html>
