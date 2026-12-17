<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta content="width=device-width, initial-scale=1, shrink-to-fit=no" name="viewport">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Registrasi | {{ config('app.name') }}</title>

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
        [hidden] { display: none !important; }

        /* Background (sama dengan landing & login) */


        /* Layout */
        .wrap {
            min-height: 100vh; width: min(1180px, 92%); margin-inline: auto;
            display: grid; grid-template-columns: 1fr 1.1fr; gap: 56px; align-items: center;
            padding: 40px 0;
        }
        .wrap > * { min-width: 0; }

        .back {
            display: inline-flex; align-items: center; gap: 8px; color: var(--muted);
            font-size: .9rem; font-weight: 500; margin-bottom: 40px; transition: color .2s;
        }
        .back:hover { color: #fff; }
        .back i { transition: transform .2s; }
        .back:hover i { transform: translateX(-4px); }
        .showcase h1 { font-size: clamp(2.2rem, 4.2vw, 3.4rem); font-weight: 800; line-height: 1.1; letter-spacing: -1.2px; }
        .showcase > p { color: var(--muted); margin-top: 18px; line-height: 1.7; max-width: 460px; font-size: 1.05rem; }

        .info {
            margin-top: 32px; padding: 18px 20px; border-radius: 18px; max-width: 460px;
            background: var(--glass); border: 1px solid var(--glass-border);
            display: flex; gap: 14px; align-items: flex-start;
        }
        .info > i {
            flex-shrink: 0; width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center;
            background: linear-gradient(135deg, rgba(79,124,255,.25), rgba(34,211,238,.15)); font-size: 1.05rem;
        }
        .info b { display: block; margin-bottom: 4px; }
        .info span { color: var(--muted); font-size: .9rem; line-height: 1.6; }

        /* Kartu */
        .card {
            position: relative; padding: 36px; border-radius: 28px;
            background: linear-gradient(160deg, rgba(255,255,255,.09), rgba(255,255,255,.03));
            border: 1px solid var(--glass-border);
            border-top-color: rgba(79,124,255,.45); border-left-color: rgba(79,124,255,.3);
            backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 40px 80px -30px rgba(0,0,0,.7), inset 0 1px 0 rgba(255,255,255,.08), 0 0 60px -20px rgba(79,124,255,.35);
            animation: rise .7s cubic-bezier(.2,.8,.2,1) both;
        }
        @keyframes rise { from { opacity: 0; transform: translateY(24px); } to { opacity: 1; transform: none; } }

        .card-head { display: flex; align-items: center; gap: 14px; margin-bottom: 26px; }
        .card-head img { width: 52px; height: 52px; object-fit: contain; }
        .card-head h2 { font-size: 1.45rem; font-weight: 800; }
        .card-head p { color: var(--muted); font-size: .9rem; margin-top: 2px; }

        /* Stepper */
        .stepper { display: flex; align-items: center; gap: 12px; margin-bottom: 26px; }
        .step { display: flex; align-items: center; gap: 10px; color: var(--muted); font-size: .88rem; font-weight: 600; transition: color .3s; }
        .step .dot {
            width: 30px; height: 30px; border-radius: 50%; display: grid; place-items: center; font-size: .85rem; font-weight: 700;
            background: rgba(7,11,31,.55); border: 1px solid var(--glass-border); transition: all .3s;
        }
        .step.active { color: #fff; }
        .step.active .dot { background: linear-gradient(135deg, var(--primary), #7c5cff); border-color: transparent; box-shadow: 0 0 20px rgba(79,124,255,.5); }
        .step.done { color: var(--text); }
        .step.done .dot { background: rgba(74,222,128,.15); border-color: rgba(74,222,128,.5); color: var(--success); }
        .bar { flex: 1; height: 2px; border-radius: 2px; background: var(--glass-border); overflow: hidden; }
        .bar span { display: block; height: 100%; width: 0; background: linear-gradient(90deg, var(--primary), var(--accent)); transition: width .5s ease; }
        .bar.fill span { width: 100%; }

        /* Alert */
        .alert {
            display: flex; gap: 10px; align-items: flex-start;
            padding: 12px 14px; border-radius: 14px; margin-bottom: 20px; font-size: .9rem; line-height: 1.5;
            background: rgba(248,113,113,.1); border: 1px solid rgba(248,113,113,.35); color: #fecaca;
            animation: shake .4s;
        }
        .alert i { margin-top: 1px; }
        .alert.ok { background: rgba(74,222,128,.1); border-color: rgba(74,222,128,.35); color: #bbf7d0; animation: none; }
        .alert ul { list-style: none; }
        @keyframes shake { 0%,100% { transform: none; } 20%,60% { transform: translateX(-6px); } 40%,80% { transform: translateX(6px); } }

        /* Form */
        .grid-2 { display: grid; grid-template-columns: 1fr 1.4fr; gap: 16px; }
        .field { margin-bottom: 18px; }
        .field label { display: block; font-size: .85rem; font-weight: 600; margin-bottom: 8px; }
        .field label .req { color: var(--danger); }
        .input {
            position: relative; display: flex; align-items: center;
            background: rgba(7, 11, 31, .55); border: 1px solid var(--glass-border); border-radius: 14px;
            transition: border-color .2s, box-shadow .2s, opacity .2s;
        }
        .input:focus-within { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(79,124,255,.18); }
        .input.invalid { border-color: var(--danger); }
        .input.locked { opacity: .7; pointer-events: none; }
        .input > i { padding-left: 16px; color: var(--muted); font-size: 1.05rem; }
        .input input, .input select {
            flex: 1; min-width: 0; background: transparent; border: 0; outline: 0;
            padding: 14px; color: #fff; font: inherit; font-size: .97rem;
            appearance: none; -webkit-appearance: none;
        }
        .input select { cursor: pointer; padding-right: 40px; }
        .input select option { background: #0d1433; color: #fff; }
        .input .chev { position: absolute; right: 16px; pointer-events: none; color: var(--muted); padding: 0; }
        .input input::placeholder { color: #5f6a91; }
        .error { display: block; color: var(--danger); font-size: .82rem; margin-top: 7px; }

        /* Preview data mahasiswa */
        .profile {
            border-radius: 20px; padding: 20px; margin-bottom: 22px;
            background: rgba(7,11,31,.45); border: 1px solid rgba(74,222,128,.3);
            animation: rise .5s cubic-bezier(.2,.8,.2,1) both;
        }
        .profile-top { display: flex; align-items: center; gap: 14px; padding-bottom: 16px; margin-bottom: 16px; border-bottom: 1px solid var(--glass-border); }
        .avatar {
            width: 52px; height: 52px; border-radius: 16px; flex-shrink: 0;
            display: grid; place-items: center; font-weight: 800; font-size: 1.15rem;
            background: linear-gradient(135deg, var(--primary), var(--pink));
        }
        .profile-top b { display: block; font-size: 1.05rem; word-break: break-word; }
        .profile-top small { color: var(--muted); }
        .verified { margin-left: auto; flex-shrink: 0; font-size: .75rem; font-weight: 700; color: var(--success); background: rgba(74,222,128,.12); padding: 5px 10px; border-radius: 999px; display: inline-flex; gap: 6px; align-items: center; }
        .kv { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .kv div small { display: block; color: var(--muted); font-size: .78rem; margin-bottom: 3px; }
        .kv div span { font-weight: 600; font-size: .92rem; word-break: break-word; }
        .profile .hint { display: block; margin-top: 14px; color: var(--muted); font-size: .78rem; line-height: 1.5; }
        .kv .full { grid-column: 1 / -1; }

        /* Tombol */
        .btn {
            width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 10px;
            padding: 15px 22px; border-radius: 14px; border: 0; cursor: pointer;
            font: inherit; font-weight: 700; font-size: 1rem; color: #fff;
            background: linear-gradient(135deg, var(--primary), #7c5cff);
            box-shadow: 0 10px 30px -10px rgba(79, 124, 255, .8);
            transition: transform .2s, box-shadow .2s, opacity .2s;
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 16px 40px -10px rgba(79, 124, 255, .95); }
        .btn[disabled] { opacity: .7; cursor: wait; transform: none; }
        .btn-ghost { background: var(--glass); border: 1px solid var(--glass-border); box-shadow: none; color: var(--text); }
        .btn-ghost:hover { background: rgba(255,255,255,.1); box-shadow: none; }
        .actions { display: grid; grid-template-columns: auto 1fr; gap: 12px; }
        .actions .btn-ghost { width: auto; padding-inline: 18px; }
        .spinner { width: 18px; height: 18px; border: 2px solid rgba(255,255,255,.4); border-top-color: #fff; border-radius: 50%; animation: spin .7s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        .divider { height: 1px; background: var(--glass-border); margin: 26px 0 18px; }
        .footer-link { text-align: center; color: var(--muted); font-size: .92rem; }
        .link { color: var(--accent); font-weight: 600; }
        .link:hover { text-decoration: underline; }
        .copyright { text-align: center; color: #6b7499; font-size: .8rem; margin-top: 20px; }

        @media (max-width: 900px) {
            .wrap { grid-template-columns: 1fr; gap: 28px; padding: 28px 0 40px; }
            .showcase > p, .info { display: none; }
            .back { margin-bottom: 20px; }
            .showcase h1 { font-size: 2rem; }
        }
        @media (max-width: 480px) {
            .card { padding: 28px 20px; border-radius: 22px; }
            .grid-2, .kv { grid-template-columns: 1fr; }
            .step .label { display: none; }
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
            <h1>Bergabung dengan<br><span class="gradient-text">SIMPKM</span></h1>
            <p>Daftarkan akun mahasiswa Anda untuk mulai mengikuti Program Kreativitas Mahasiswa ITSK RS dr. Soepraoen.</p>
            <div class="info">
                <i class="bi bi-database-check"></i>
                <div>
                    <b>Terhubung dengan Siakad</b>
                    <span>Cukup masukkan tahun angkatan dan NIM. Data diri diambil otomatis dari Siakad, NIM menjadi username. Link aktivasi akan dikirim ke email Anda yang terdaftar di Siakad.</span>
                </div>
            </div>
        </div>

        <!-- Form -->
        <div class="card">
            <div class="card-head">
                <img src="{{ asset('vendor/stisla/img/logo-itsk.png') }}" alt="Logo ITSK">
                <div>
                    <h2>Registrasi</h2>
                    <p>Buat akun mahasiswa SIMPKM</p>
                </div>
            </div>

            <div class="stepper" aria-hidden="true">
                <div class="step active" id="step-1"><span class="dot">1</span><span class="label">Cek NIM</span></div>
                <div class="bar" id="bar"><span></span></div>
                <div class="step" id="step-2"><span class="dot">2</span><span class="label">Konfirmasi</span></div>
            </div>

            <div id="alert-box" role="alert">
                @if (session('error'))
                    <div class="alert"><i class="bi bi-exclamation-triangle"></i><span>{{ session('error') }}</span></div>
                @endif
                @if ($errors->any())
                    <div class="alert"><i class="bi bi-exclamation-triangle"></i>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <form method="POST" action="{{ route('register') }}" autocomplete="off" id="form-register" novalidate>
                @csrf

                <div class="grid-2">
                    <div class="field">
                        <label for="angkatan">Angkatan <span class="req">*</span></label>
                        <div class="input @error('angkatan') invalid @enderror" id="wrap-angkatan">
                            <i class="bi bi-calendar3"></i>
                            <select id="angkatan" name="angkatan" required>
                                <option value="" selected disabled>Pilih tahun</option>
                                @for ($i = date('Y'); $i >= date('Y') - 4; $i--)
                                    <option value="{{ $i }}" {{ old('angkatan') == $i ? 'selected' : '' }}>{{ $i }}</option>
                                @endfor
                            </select>
                            <i class="bi bi-chevron-down chev"></i>
                        </div>
                    </div>
                    <div class="field">
                        <label for="nim">NIM <span class="req">*</span></label>
                        <div class="input @error('nim') invalid @enderror" id="wrap-nim">
                            <i class="bi bi-person-vcard"></i>
                            <input id="nim" type="text" inputmode="numeric" name="nim" value="{{ old('nim') }}" placeholder="Masukkan NIM" required>
                        </div>
                    </div>
                </div>

                <!-- Langkah 2: preview data -->
                <div class="profile" id="profile" hidden>
                    <div class="profile-top">
                        <div class="avatar" id="p-initial">?</div>
                        <div>
                            <b id="p-name">-</b>
                            <small id="p-nim">-</small>
                        </div>
                        <span class="verified"><i class="bi bi-patch-check-fill"></i> Siakad</span>
                    </div>
                    <div class="kv">
                        <div class="full"><small>Program Studi</small><span id="p-prodi">-</span></div>
                        <div><small>Email</small><span id="p-email">-</span></div>
                        <div><small>No. HP</small><span id="p-hp">-</span></div>
                    </div>
                    <small class="hint">Link aktivasi dikirim ke email di atas. Bukan email Anda atau salah ketik? Perbarui email di Siakad terlebih dahulu, lalu cek ulang.</small>
                </div>

                <button type="button" class="btn" id="btn-cek">
                    <i class="bi bi-search"></i> Cek Data
                </button>

                <div class="actions" id="actions-daftar" hidden>
                    <button type="button" class="btn btn-ghost" id="btn-ubah" title="Ubah NIM"><i class="bi bi-arrow-counterclockwise"></i> Ubah</button>
                    <button type="submit" class="btn" id="btn-daftar">Kirim Link Aktivasi <i class="bi bi-arrow-right"></i></button>
                </div>
            </form>

            <div class="divider"></div>
            <div class="footer-link">
                Sudah punya akun? <a href="{{ route('login') }}" class="link">Masuk di sini</a>
            </div>
            <div class="copyright">&copy; {{ date('Y') }} UPTI ITSK RS dr. Soepraoen</div>
        </div>
    </main>

    <script>
        (function () {
            const $ = (id) => document.getElementById(id);
            const form = $('form-register');
            const nim = $('nim');
            const angkatan = $('angkatan');
            const alertBox = $('alert-box');
            const btnCek = $('btn-cek');
            const btnDaftar = $('btn-daftar');
            const csrf = document.querySelector('meta[name="csrf-token"]').content;

            const escapeHtml = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            function showAlert(message, type = 'error') {
                const icon = type === 'ok' ? 'bi-check-circle' : 'bi-exclamation-triangle';
                alertBox.innerHTML = `<div class="alert ${type === 'ok' ? 'ok' : ''}"><i class="bi ${icon}"></i><span>${escapeHtml(message)}</span></div>`;
            }
            function clearAlert() { alertBox.innerHTML = ''; }

            function setStep(n) {
                $('step-1').className = 'step ' + (n === 1 ? 'active' : 'done');
                $('step-1').querySelector('.dot').innerHTML = n === 1 ? '1' : '<i class="bi bi-check-lg"></i>';
                $('step-2').className = 'step ' + (n === 2 ? 'active' : '');
                $('bar').classList.toggle('fill', n === 2);
            }

            function setLocked(locked) {
                $('wrap-nim').classList.toggle('locked', locked);
                $('wrap-angkatan').classList.toggle('locked', locked);
                nim.readOnly = locked;
                angkatan.tabIndex = locked ? -1 : 0;
            }

            function fill(data) {
                $('p-name').textContent = data.nama || '-';
                $('p-nim').textContent = 'NIM ' + (data.nim || nim.value);
                $('p-prodi').textContent = data.prodi || '-';
                $('p-email').textContent = data.email || '-';
                $('p-hp').textContent = data.telepon || '-';
                $('p-initial').textContent = (data.nama || '?').trim().split(/\s+/).slice(0, 2).map(w => w[0]).join('').toUpperCase();
            }

            function reset() {
                $('profile').hidden = true;
                $('actions-daftar').hidden = true;
                btnCek.hidden = false;
                setLocked(false);
                setStep(1);
                clearAlert();
                nim.focus();
            }

            nim.addEventListener('input', () => {
                nim.value = nim.value.replace(/[^0-9]/g, '');
                $('wrap-nim').classList.remove('invalid');
            });
            angkatan.addEventListener('change', () => $('wrap-angkatan').classList.remove('invalid'));
            nim.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !btnCek.hidden) { e.preventDefault(); btnCek.click(); }
            });

            btnCek.addEventListener('click', async () => {
                clearAlert();
                const missingNim = nim.value.trim() === '';
                const missingAngkatan = !angkatan.value;
                $('wrap-nim').classList.toggle('invalid', missingNim);
                $('wrap-angkatan').classList.toggle('invalid', missingAngkatan);
                if (missingNim || missingAngkatan) {
                    showAlert('Angkatan dan NIM tidak boleh kosong.');
                    return;
                }

                const original = btnCek.innerHTML;
                btnCek.disabled = true;
                btnCek.innerHTML = '<span class="spinner"></span> Mengecek ke Siakad...';

                try {
                    const res = await fetch(@json(route('register.check-nim')), {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: new FormData(form),
                    });
                    const json = await res.json().catch(() => null);

                    if (!res.ok) {
                        let msg = json?.meta?.message || json?.message || 'Gagal cek data mahasiswa. Silakan coba lagi nanti.';
                        if (res.status === 422 && json?.errors) {
                            msg = Object.values(json.errors).flat().join(' ');
                            Object.keys(json.errors).forEach(k => $('wrap-' + k)?.classList.add('invalid'));
                        }
                        if (res.status === 404) $('wrap-nim').classList.add('invalid');
                        showAlert(msg);
                        return;
                    }

                    fill(json.data || {});
                    $('profile').hidden = false;
                    $('actions-daftar').hidden = false;
                    btnCek.hidden = true;
                    setLocked(true);
                    setStep(2);
                    showAlert((json?.meta?.message || 'Data ditemukan') + '. Periksa data Anda lalu klik Kirim Link Aktivasi.', 'ok');
                } catch (e) {
                    showAlert('Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.');
                } finally {
                    btnCek.disabled = false;
                    btnCek.innerHTML = original;
                }
            });

            $('btn-ubah').addEventListener('click', reset);

            form.addEventListener('submit', (e) => {
                if ($('profile').hidden) { e.preventDefault(); btnCek.click(); return; }
                btnDaftar.disabled = true;
                $('btn-ubah').disabled = true;
                btnDaftar.innerHTML = '<span class="spinner"></span> Mengirim link...';
            });
        })();
    </script>
</body>

</html>
