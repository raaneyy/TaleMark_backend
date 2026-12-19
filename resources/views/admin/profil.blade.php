{{-- resources/views/admin/profil.blade.php
     Halaman Pengaturan Akun (Profil Admin) TaleMark — gaya menu pengaturan WhatsApp
     Data diambil dari AdminProfilController (tabel `admin`)

     Alur halaman:
       Menu utama (foto + nama + daftar menu)
         ├─ Foto / Profil  -> panel data diri & akun (foto, nama, nama pengguna, email)
         ├─ Kata Sandi     -> panel ubah kata sandi
         ├─ Bahasa         -> panel pilihan bahasa
         └─ Keluar Akun    -> pop-up konfirmasi
     Form update tetap SATU (PUT admin.profil.update) sehingga controller lama tidak perlu diubah.
--}}
@extends('layouts.admin')

@section('title', 'Pengaturan Akun')

@section('styles')
    <style>
        /* =============================================
           PENGATURAN AKUN (gaya WhatsApp)
           ============================================= */
        .profil-wrap { max-width: 520px; margin: 0 auto; }
        .profil-card {
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 18px;
            overflow: hidden;
            font-family: 'Inter', system-ui, sans-serif;
        }
        .profil-view { display: none; }
        .profil-view.aktif { display: block; animation: profilGeser .18s ease; }
        @keyframes profilGeser {
            from { opacity: 0; transform: translateY(6px); }
            to   { opacity: 1; transform: none; }
        }

        /* ---------- Foto profil (dipakai di menu & panel profil) ---------- */
        .profil-avatar { position: relative; width: 112px; height: 112px; }
        .profil-avatar-box { width: 100%; height: 100%; }
        .profil-avatar-img,
        .profil-avatar-kosong {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 1px solid #E5E7EB;
            object-fit: cover;
            background: #F3F4F6;
            display: block;
        }
        .profil-avatar-kosong {
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9CA3AF;
        }
        .profil-avatar-kamera {
            position: absolute;
            right: -2px;
            bottom: -2px;
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 3px solid #FFFFFF;
            border-radius: 50%;
            background: #111827;
            color: #FFFFFF;
            cursor: pointer;
            transition: background .15s;
        }
        .profil-avatar-kamera:hover { background: #374151; }

        /* ---------- Menu utama ---------- */
        .profil-hero {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 32px 24px 20px;
        }
        .profil-hero-judul {
            margin: 0 0 20px;
            font-family: 'Newsreader', Georgia, serif;
            font-size: 26px;
            font-weight: 400;
            color: #111827;
        }
        .profil-hero-foto {
            border: 0;
            padding: 0;
            background: transparent;
            border-radius: 50%;
            cursor: pointer;
            transition: transform .15s, box-shadow .15s;
        }
        .profil-hero-foto:hover { transform: scale(1.02); box-shadow: 0 6px 20px rgba(17, 24, 39, .12); }
        .profil-hero-foto:focus-visible { outline: 3px solid rgba(17, 24, 39, .25); outline-offset: 3px; }
        .profil-hero-nama {
            margin: 14px 0 0;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 18px;
            font-weight: 600;
            color: #111827;
        }
        .profil-hero-email { margin: 2px 0 0; font-size: 13px; color: #6B7280; }
        .profil-hero-petunjuk { margin: 10px 0 0; font-size: 12px; color: #9CA3AF; }

        .profil-menu { margin: 0; padding: 8px 0 12px; list-style: none; border-top: 1px solid #F3F4F6; }
        .profil-item {
            width: 100%;
            display: grid;
            grid-template-columns: 24px minmax(0, 1fr) 16px;
            align-items: center;
            gap: 18px;
            padding: 14px 28px;
            border: 0;
            background: transparent;
            text-align: left;
            font-family: inherit;
            color: #111827;
            cursor: pointer;
            transition: background .15s;
        }
        .profil-item:hover { background: #F9FAFB; }
        .profil-item:focus-visible { outline: 2px solid #111827; outline-offset: -2px; }
        .profil-item-ikon { color: #6B7280; display: inline-flex; }
        .profil-item-judul { display: block; font-size: 15px; font-weight: 500; }
        .profil-item-sub { display: block; margin-top: 2px; font-size: 13px; color: #6B7280; }
        .profil-item-panah { color: #D1D5DB; display: inline-flex; }
        .profil-item-bahaya .profil-item-ikon,
        .profil-item-bahaya .profil-item-judul { color: #B91C1C; }
        .profil-item-bahaya:hover { background: #FEF2F2; }

        /* ---------- Panel (profil / sandi / bahasa) ---------- */
        .profil-panel-head {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 16px 20px;
            border-bottom: 1px solid #F3F4F6;
        }
        .profil-back {
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 50%;
            background: transparent;
            color: #111827;
            cursor: pointer;
            transition: background .15s;
        }
        .profil-back:hover { background: #F3F4F6; }
        .profil-panel-judul {
            margin: 0;
            font-family: 'Newsreader', Georgia, serif;
            font-size: 22px;
            font-weight: 400;
            color: #111827;
        }
        .profil-panel-body { padding: 24px 28px 28px; }
        .profil-foto-tengah { display: flex; justify-content: center; margin-bottom: 8px; }

        .profil-grup-judul {
            margin: 22px 0 10px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #9CA3AF;
        }
        .profil-grup-judul:first-child { margin-top: 0; }
        .profil-field { margin-bottom: 14px; }
        .profil-field label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 500;
            color: #6B7280;
        }
        .profil-input {
            width: 100%;
            box-sizing: border-box;
            height: 42px;
            padding: 0 14px;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            background: #FFFFFF;
            font-family: inherit;
            font-size: 14px;
            font-weight: 500;
            color: #111827;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }
        .profil-input:focus { border-color: #111827; box-shadow: 0 0 0 3px rgba(17, 24, 39, .08); }
        .profil-input.is-invalid { border-color: #DC2626 !important; }
        .profil-error { margin: 4px 0 0; font-size: 12px; color: #DC2626; }
        .profil-error:empty { display: none; }
        .profil-hint { margin: 0 0 16px; font-size: 13px; color: #6B7280; line-height: 1.5; }

        .profil-pass-field { position: relative; }
        .profil-pass-field .profil-input { padding-right: 44px; }
        .profil-pass-toggle {
            position: absolute;
            right: 5px;
            top: 5px;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 0;
            background: transparent;
            color: #9CA3AF;
            cursor: pointer;
        }
        .profil-pass-toggle:hover { color: #111827; }

        /* ---------- Tombol ---------- */
        .profil-btn {
            width: 100%;
            height: 44px;
            border-radius: 999px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s, opacity .15s;
        }
        .profil-btn-save { margin-top: 10px; border: 0; background: #111827; color: #FFFFFF; }
        .profil-btn-save:hover:not(:disabled) { background: #1F2937; }
        .profil-btn-save:disabled { opacity: .35; cursor: not-allowed; }

        /* ---------- Pilihan bahasa ---------- */
        .profil-bahasa { margin: 0; padding: 0; list-style: none; }
        .profil-bahasa label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 4px;
            border-bottom: 1px solid #F3F4F6;
            font-size: 15px;
            font-weight: 500;
            color: #111827;
            cursor: pointer;
        }
        .profil-bahasa li:last-child label { border-bottom: 0; }
        .profil-bahasa small { display: block; margin-top: 2px; font-size: 13px; font-weight: 400; color: #6B7280; }
        .profil-bahasa input { position: absolute; opacity: 0; pointer-events: none; }
        .profil-centang { color: #111827; opacity: 0; transition: opacity .15s; display: inline-flex; }
        .profil-bahasa input:checked + .profil-bahasa-teks + .profil-centang,
        .profil-bahasa input:checked ~ .profil-centang { opacity: 1; }
        .profil-bahasa input:focus-visible ~ .profil-bahasa-teks { outline: 2px solid #111827; outline-offset: 4px; border-radius: 4px; }

        /* ---------- Pesan dari server ---------- */
        .profil-alert {
            margin-bottom: 16px;
            padding: 12px 16px;
            border-radius: 12px;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 13px;
        }
        .profil-alert-sukses { background: #F0FDF4; border: 1px solid #BBF7D0; color: #166534; }
        .profil-alert-gagal  { background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; }

        /* ---------- Pop-up konfirmasi keluar ---------- */
        .profil-modal {
            position: fixed;
            inset: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .profil-modal[hidden] { display: none !important; }
        .profil-modal-backdrop {
            position: absolute;
            inset: 0;
            background: rgba(17, 24, 39, .45);
            backdrop-filter: blur(2px);
        }
        .profil-modal-box {
            position: relative;
            width: min(400px, 100%);
            background: #FFFFFF;
            border-radius: 18px;
            padding: 28px 24px 24px;
            text-align: center;
            box-shadow: 0 24px 60px rgba(17, 24, 39, .18);
            animation: profilMuncul .2s ease;
        }
        .profil-modal-box h2 {
            margin: 0;
            font-family: 'Newsreader', Georgia, serif;
            font-size: 24px;
            font-weight: 400;
            color: #111827;
        }
        .profil-modal-box p {
            margin: 8px 0 22px;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 14px;
            color: #6B7280;
        }
        .profil-modal-actions { display: flex; gap: 10px; }
        .profil-btn-batal { border: 1px solid #E5E7EB; background: #FFFFFF; color: #374151; }
        .profil-btn-batal:hover { background: #F3F4F6; }
        .profil-btn-keluar { border: 0; background: #B91C1C; color: #FFFFFF; }
        .profil-btn-keluar:hover { background: #991B1B; }
        @keyframes profilMuncul {
            from { opacity: 0; transform: translateY(10px) scale(.98); }
            to   { opacity: 1; transform: none; }
        }

        /* ---------- Seluler ---------- */
        @media (max-width: 640px) {
            .profil-item { padding: 14px 20px; }
            .profil-panel-body { padding: 20px 18px 24px; }
            .profil-hero-judul { font-size: 24px; }
        }
    </style>
@endsection

@section('content')

@php
    /* Data admin dari controller. Fallback dummy jika belum tersambung. */
    $admin = $admin ?? (object) [
        'nama'     => 'Agus',
        'username' => 'agus',
        'email'    => 'agus123@gmail.com',
        'foto'     => null,
    ];

    $fotoUrl = !empty($admin->foto) ? asset('storage/' . $admin->foto) : null;

    /* Jika ada error validasi dari server, langsung buka panel yang bermasalah */
    $viewAwal = ($errors->has('password_lama') || $errors->has('password'))
        ? 'sandi'
        : ($errors->any() ? 'profil' : 'menu');

    $bahasaAktif = session('bahasa', app()->getLocale() === 'en' ? 'en' : 'id');
    $adaRuteBahasa = Route::has('admin.bahasa.update');

    $svgUser = '<svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>';
@endphp

<div class="profil-wrap">

    {{-- Pesan dari server --}}
    @if (session('success'))
        <div class="profil-alert profil-alert-success" role="status" style="margin-bottom: 18px; padding: 14px 18px; border-radius: 12px; border: 1px solid #BBF7D0; background: #F0FDF4; color: #166534; font-size: 14px; font-weight: 500;">
            {{ __(session('success')) }}
        </div>
    @endif

    @if (session('error'))
        <div class="profil-alert profil-alert-error" role="alert" style="margin-bottom: 18px; padding: 14px 18px; border-radius: 12px; border: 1px solid #FECACA; background: #FEF2F2; color: #991B1B; font-size: 14px; font-weight: 500;">
            {{ __(session('error')) }}
        </div>
    @endif



    <div class="profil-card" id="profilCard" data-view-awal="{{ $viewAwal }}">

                {{-- =====================================================
             1. MENU UTAMA
             ===================================================== --}}
        <section class="profil-view" data-view="menu">
            <div class="profil-hero">
                <h1 class="profil-hero-judul">{{ __('Pengaturan Admin') }}</h1>
                <button type="button" class="profil-hero-foto" data-buka="profil" aria-label="{{ __('Buka data diri dan akun') }}">
                    <div class="profil-avatar">
                        <div class="profil-avatar-box js-avatar">
                            @if ($fotoUrl)
                                <img src="{{ $fotoUrl }}" alt="{{ __('Foto profil') }}" class="profil-avatar-img"
                                     onerror="this.outerHTML=document.getElementById('avatarKosongTpl').innerHTML">
                            @else
                                <div class="profil-avatar-kosong" aria-label="{{ __('Belum ada foto profil') }}">{!! $svgUser !!}</div>
                            @endif
                        </div>
                    </div>
                </button>
                <h2 class="profil-hero-nama" id="namaMenu">{{ old('nama', $admin->nama) }}</h2>
                <p class="profil-hero-email" id="emailMenu">{{ old('email', $admin->email) }}</p>
            </div>

            <ul class="profil-menu">
                <li>
                    <button type="button" class="profil-item" data-buka="profil">
                        <span class="profil-item-ikon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="10" r="3"/><path d="M6.17 18.5a7 7 0 0 1 11.66 0"/></svg>
                        </span>
                        <span>
                            <span class="profil-item-judul">{{ __('Profil') }}</span>
                            <span class="profil-item-sub">{{ __('Nama, foto profil, nama pengguna, email') }}</span>
                        </span>
                        <span class="profil-item-panah"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></span>
                    </button>
                </li>
                <li>
                    <button type="button" class="profil-item" data-buka="sandi">
                        <span class="profil-item-ikon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                        </span>
                        <span>
                            <span class="profil-item-judul">{{ __('Kata Sandi') }}</span>
                            <span class="profil-item-sub">{{ __('Ubah kata sandi akun') }}</span>
                        </span>
                        <span class="profil-item-panah"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></span>
                    </button>
                </li>
                <li>
                    <button type="button" class="profil-item" data-buka="bahasa">
                        <span class="profil-item-ikon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                        </span>
                        <span>
                            <span class="profil-item-judul">{{ __('Bahasa') }}</span>
                            <span class="profil-item-sub" id="subBahasa">{{ $bahasaAktif === 'en' ? 'English' : 'Bahasa Indonesia' }}</span>
                        </span>
                        <span class="profil-item-panah"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></span>
                    </button>
                </li>
                <li>
                    <button type="button" class="profil-item profil-item-bahaya" id="btnLogout">
                        <span class="profil-item-ikon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                        </span>
                        <span>
                            <span class="profil-item-judul">{{ __('Keluar Akun') }}</span>
                            <span class="profil-item-sub">{{ __('Akhiri sesi di panel admin') }}</span>
                        </span>
                        <span></span>
                    </button>
                </li>
            </ul>
        </section>

            {{-- =====================================================
             2 & 3. FORM PROFIL + KATA SANDI (satu form ke controller)
             ===================================================== --}}
        <form method="POST"
              action="{{ Route::has('admin.profil.update') ? route('admin.profil.update') : '#' }}"
              enctype="multipart/form-data"
              id="formProfil"
              novalidate>
            @csrf
            @method('PUT')

            {{-- ---------- Panel PROFIL: data diri & akun ---------- --}}
            <section class="profil-view" data-view="profil">
                <div class="profil-panel-head">
                    <button type="button" class="profil-back" data-kembali aria-label="{{ __('Kembali') }}">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                    </button>
                    <h2 class="profil-panel-judul">{{ __('Profil') }}</h2>
                </div>

                <div class="profil-panel-body">
                    <div class="profil-foto-tengah">
                        <div class="profil-avatar">
                            <div class="profil-avatar-box js-avatar" id="avatarPreview">
                                @if ($fotoUrl)
                                    <img src="{{ $fotoUrl }}" alt="{{ __('Foto profil') }}" class="profil-avatar-img"
                                         onerror="this.outerHTML=document.getElementById('avatarKosongTpl').innerHTML">
                                @else
                                    <div class="profil-avatar-kosong" aria-label="{{ __('Belum ada foto profil') }}">{!! $svgUser !!}</div>
                                @endif
                            </div>
                            <label for="inputFoto" class="profil-avatar-kamera" title="{{ __('Ganti foto profil') }}" aria-label="{{ __('Ganti foto profil') }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>
                                </svg>
                            </label>
                            <input type="file" id="inputFoto" name="foto" accept="image/png,image/jpeg,image/webp" hidden>
                        </div>
                    </div>
                    <p class="profil-error" id="errorFoto" style="text-align:center;margin:0 0 4px">@error('foto'){{ $message }}@enderror</p>

                    <h3 class="profil-grup-judul">{{ __('Data Diri') }}</h3>
                    <div class="profil-field">
                        <label for="inputNama">{{ __('Nama Lengkap') }}</label>
                        <input type="text" id="inputNama" name="nama" maxlength="100"
                               class="profil-input @error('nama') is-invalid @enderror"
                               value="{{ old('nama', $admin->nama ?? '') }}" data-profil>
                        <p class="profil-error" data-error="nama">@error('nama'){{ $message }}@enderror</p>
                    </div>

                    <h3 class="profil-grup-judul">{{ __('Akun') }}</h3>
                    <div class="profil-field">
                        <label for="inputUsername">{{ __('Nama Pengguna') }}</label>
                        <input type="text" id="inputUsername" name="username" maxlength="50" autocomplete="username"
                               class="profil-input @error('username') is-invalid @enderror"
                               value="{{ old('username', $admin->username ?? '') }}" data-profil>
                        <p class="profil-error" data-error="username">@error('username'){{ $message }}@enderror</p>
                    </div>
                    <div class="profil-field">
                        <label for="inputEmail">{{ __('Alamat Email') }}</label>
                        <input type="email" id="inputEmail" name="email" maxlength="150" autocomplete="email"
                               class="profil-input @error('email') is-invalid @enderror"
                               value="{{ old('email', $admin->email ?? '') }}" data-profil>
                        <p class="profil-error" data-error="email">@error('email'){{ $message }}@enderror</p>
                    </div>

                    <button type="button" class="profil-btn profil-btn-save" id="btnSimpanProfil"
                            {{ in_array($viewAwal, ['profil']) ? '' : 'disabled' }}>{{ __('Simpan Perubahan') }}</button>
                </div>
            </section>

            {{-- ---------- Panel KATA SANDI ---------- --}}
            <section class="profil-view" data-view="sandi">
                <div class="profil-panel-head">
                    <button type="button" class="profil-back" data-kembali aria-label="{{ __('Kembali') }}">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                    </button>
                    <h2 class="profil-panel-judul">{{ __('Kata Sandi') }}</h2>
                </div>

                <div class="profil-panel-body">
                    <p class="profil-hint">{{ __('Masukkan kata sandi saat ini, lalu kata sandi baru (minimal 8 karakter).') }}</p>

                    <div class="profil-field">
                        <label for="inputPasswordLama">{{ __('Kata sandi saat ini') }}</label>
                        <div class="profil-pass-field">
                            <input type="password" id="inputPasswordLama" name="password_lama" autocomplete="current-password"
                                   class="profil-input @error('password_lama') is-invalid @enderror" data-sandi>
                            <button type="button" class="profil-pass-toggle" data-toggle-pass aria-label="{{ __('Tampilkan kata sandi') }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        <p class="profil-error" data-error="password_lama">@error('password_lama'){{ $message }}@enderror</p>
                    </div>

                    <div class="profil-field">
                        <label for="inputPassword">{{ __('Kata sandi baru') }}</label>
                        <div class="profil-pass-field">
                            <input type="password" id="inputPassword" name="password" autocomplete="new-password"
                                   class="profil-input @error('password') is-invalid @enderror" data-sandi>
                            <button type="button" class="profil-pass-toggle" data-toggle-pass aria-label="{{ __('Tampilkan kata sandi') }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        <p class="profil-error" data-error="password">@error('password'){{ $message }}@enderror</p>
                    </div>

                    <div class="profil-field">
                        <label for="inputPasswordKonfirmasi">{{ __('Ulangi kata sandi baru') }}</label>
                        <div class="profil-pass-field">
                            <input type="password" id="inputPasswordKonfirmasi" name="password_confirmation" autocomplete="new-password"
                                   class="profil-input" data-sandi>
                            <button type="button" class="profil-pass-toggle" data-toggle-pass aria-label="{{ __('Tampilkan kata sandi') }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        <p class="profil-error" data-error="password_confirmation"></p>
                    </div>

                    <button type="button" class="profil-btn profil-btn-save" id="btnSimpanSandi" disabled>{{ __('Simpan Kata Sandi') }}</button>
                </div>
            </section>
        </form>

        {{-- =====================================================
             4. PANEL BAHASA (form terpisah)
             ===================================================== --}}
        <section class="profil-view" data-view="bahasa">
            <div class="profil-panel-head">
                <button type="button" class="profil-back" data-kembali aria-label="{{ __('Kembali') }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <h2 class="profil-panel-judul">{{ __('Bahasa') }}</h2>
            </div>

            <form class="profil-panel-body" id="formBahasa" method="POST"
                  action="{{ $adaRuteBahasa ? route('admin.bahasa.update') : '#' }}">
                @csrf
                @method('PUT')
                <p class="profil-hint">{{ __('Pilih bahasa tampilan panel admin.') }}</p>

                <ul class="profil-bahasa">
                    <li>
                        <label>
                            <input type="radio" name="bahasa" value="id" {{ $bahasaAktif === 'en' ? '' : 'checked' }}>
                            <span class="profil-bahasa-teks">Bahasa Indonesia<small>Indonesian</small></span>
                            <span class="profil-centang"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
                        </label>
                    </li>
                    <li>
                        <label>
                            <input type="radio" name="bahasa" value="en" {{ $bahasaAktif === 'en' ? 'checked' : '' }}>
                            <span class="profil-bahasa-teks">English<small>{{ __('Inggris') }}</small></span>
                            <span class="profil-centang"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
                        </label>
                    </li>
                </ul>
            </form>
        </section>
    </div>

    <template id="avatarKosongTpl">
        <div class="profil-avatar-kosong" aria-label="{{ __('Belum ada foto profil') }}">{!! $svgUser !!}</div>
    </template>
</div>


@endsection

@push('modals')
{{-- Pop-up konfirmasi keluar --}}
<div class="profil-modal" id="modalLogout" hidden>
    <div class="profil-modal-backdrop" data-tutup-logout></div>
    <div class="profil-modal-box" role="dialog" aria-modal="true" aria-labelledby="judulLogout">
        <h2 id="judulLogout">{{ __('Keluar dari akun?') }}</h2>
        <p>{{ __('Anda perlu masuk kembali untuk mengakses panel admin TaleMark.') }}</p>

        {{-- Form Logout mengarah ke route logout admin --}}
        <form method="POST" action="{{ Route::has('admin.logout') ? route('admin.logout') : (Route::has('logout') ? route('logout') : url('/admin/login')) }}" class="profil-modal-actions">
            @csrf
            <button type="button" class="profil-btn profil-btn-batal" data-tutup-logout>{{ __('Batal') }}</button>
            <button type="submit" class="profil-btn profil-btn-keluar">{{ __('Ya, Keluar') }}</button>
        </form>
    </div>
</div>
@endpush


@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const card        = document.getElementById('profilCard');
    const form        = document.getElementById('formProfil');
    const views       = card.querySelectorAll('[data-view]');
    const inputFoto   = document.getElementById('inputFoto');
    const errorFoto   = document.getElementById('errorFoto');
    const avatars     = document.querySelectorAll('.js-avatar');
    const avatarAwal  = Array.from(avatars).map(a => a.innerHTML);
    const kolomProfil = form.querySelectorAll('[data-profil]');
    const kolomSandi  = form.querySelectorAll('[data-sandi]');
    const btnProfil   = document.getElementById('btnSimpanProfil');
    const btnSandi    = document.getElementById('btnSimpanSandi');

    /* ---------- Pindah antar tampilan (menu / profil / sandi / bahasa) ---------- */
    function tampil(nama) {
        views.forEach(v => v.classList.toggle('aktif', v.dataset.view === nama));
        card.scrollIntoView({ block: 'nearest' });
    }
    tampil(card.dataset.viewAwal || 'menu');

    card.querySelectorAll('[data-buka]').forEach(el => {
        el.addEventListener('click', () => tampil(el.dataset.buka));
    });

    /* ---------- Nilai awal (untuk membatalkan perubahan saat kembali) ---------- */
    const nilaiAwal = {};
    kolomProfil.forEach(i => { nilaiAwal[i.id] = i.defaultValue; });

    function bersihkanError(kolom) {
        kolom.forEach(i => i.classList.remove('is-invalid'));
        form.querySelectorAll('[data-error]').forEach(p => {
            if (p.closest('[data-view]') && kolom[0] && p.closest('[data-view]').contains(kolom[0])) p.textContent = '';
        });
    }
    function resetProfil() {
        kolomProfil.forEach(i => { i.value = nilaiAwal[i.id]; });
        inputFoto.value = '';
        avatars.forEach((a, n) => { a.innerHTML = avatarAwal[n]; });
        errorFoto.textContent = '';
        bersihkanError(kolomProfil);
        btnProfil.disabled = true;
    }
    function resetSandi() {
        kolomSandi.forEach(i => { i.value = ''; if (i.type === 'text') i.type = 'password'; });
        bersihkanError(kolomSandi);
        btnSandi.disabled = true;
    }

    card.querySelectorAll('[data-kembali]').forEach(btn => {
        btn.addEventListener('click', () => {
            const dari = btn.closest('[data-view]').dataset.view;
            if (dari === 'profil') resetProfil();
            if (dari === 'sandi')  resetSandi();
            tampil('menu');
        });
    });

    /* ---------- Tombol Simpan aktif hanya jika ada perubahan ---------- */
    function cekProfil() {
        const berubah = Array.from(kolomProfil).some(i => i.value !== nilaiAwal[i.id]) || inputFoto.files.length > 0;
        btnProfil.disabled = !berubah;
    }
    function cekSandi() {
        btnSandi.disabled = !Array.from(kolomSandi).some(i => i.value !== '');
    }

    /* ---------- Ganti foto ---------- */
    inputFoto.addEventListener('change', () => {
        errorFoto.textContent = '';
        const file = inputFoto.files[0];
        if (!file) { cekProfil(); return; }
        if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
            inputFoto.value = '';
            errorFoto.textContent = 'Foto harus berformat JPG, PNG, atau WEBP.';
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            inputFoto.value = '';
            errorFoto.textContent = 'Ukuran foto maksimal 2 MB.';
            return;
        }
        const url = URL.createObjectURL(file);
        avatars.forEach(a => {
            a.innerHTML = '<img src="' + url + '" alt="Pratinjau foto profil" class="profil-avatar-img">';
        });
        cekProfil();
    });

    /* ---------- Lihat / sembunyikan kata sandi ---------- */
    form.querySelectorAll('[data-toggle-pass]').forEach(btn => {
        btn.addEventListener('click', () => {
            const input = btn.previousElementSibling;
            const lihat = input.type === 'password';
            input.type = lihat ? 'text' : 'password';
            btn.setAttribute('aria-label', lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });

    /* ---------- Validasi sebelum dikirim ---------- */
    function setError(nama, pesan) {
        const p = form.querySelector('[data-error="' + nama + '"]');
        if (p) p.textContent = pesan;
        const input = form.querySelector('[name="' + nama + '"]');
        if (input) input.classList.toggle('is-invalid', !!pesan);
        return !pesan;
    }
    kolomProfil.forEach(i => i.addEventListener('input', () => { setError(i.name, ''); cekProfil(); }));
    kolomSandi.forEach(i => i.addEventListener('input', () => {
        ['password_lama', 'password', 'password_confirmation'].forEach(n => setError(n, ''));
        cekSandi();
    }));

    function valid() {
        const v = (id) => document.getElementById(id).value.trim();
        const passLama = v('inputPasswordLama'), passBaru = v('inputPassword'), passUlang = v('inputPasswordKonfirmasi');
        const hasil = [
            setError('nama', v('inputNama') ? '' : 'Nama lengkap wajib diisi.'),
            setError('username',
                !v('inputUsername') ? 'Nama pengguna wajib diisi.'
                : !/^[A-Za-z0-9_.-]+$/.test(v('inputUsername')) ? 'Hanya huruf, angka, titik, garis bawah, dan tanda hubung.'
                : ''),
            setError('email',
                !v('inputEmail') ? 'Alamat email wajib diisi.'
                : !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v('inputEmail')) ? 'Format email tidak valid.'
                : ''),
            setError('password_lama', (passBaru || passUlang) && !passLama ? 'Masukkan kata sandi saat ini.' : ''),
            setError('password', passBaru && passBaru.length < 8 ? 'Kata sandi baru minimal 8 karakter.' : (passLama && !passBaru ? 'Masukkan kata sandi baru.' : '')),
            setError('password_confirmation', passBaru && passBaru !== passUlang ? 'Konfirmasi kata sandi tidak sama.' : ''),
        ];
        return !hasil.includes(false);
    }

    function kirim() {
        if (valid()) { form.requestSubmit(); return; }
        const salah = form.querySelector('.is-invalid');
        if (salah) {
            tampil(salah.closest('[data-view]').dataset.view);
            salah.focus();
        }
    }
    btnProfil.addEventListener('click', kirim);
    btnSandi.addEventListener('click', kirim);

    /* ---------- Bahasa ---------- */
    const formBahasa     = document.getElementById('formBahasa');
    const subBahasa      = document.getElementById('subBahasa');
    const adaRuteBahasa  = @json($adaRuteBahasa);
    const namaBahasa     = { id: 'Bahasa Indonesia', en: 'English' };
    const radioBahasa    = formBahasa.querySelectorAll('input[name="bahasa"]');

    if (!adaRuteBahasa) {
        // Belum ada route di server: pilihan disimpan di browser saja
        try {
            const simpan = localStorage.getItem('talemark_bahasa');
            if (simpan && namaBahasa[simpan]) {
                radioBahasa.forEach(r => { r.checked = (r.value === simpan); });
                subBahasa.textContent = namaBahasa[simpan];
            }
        } catch (e) {}
    }
    radioBahasa.forEach(r => r.addEventListener('change', () => {
        subBahasa.textContent = namaBahasa[r.value];
        if (adaRuteBahasa) {
            formBahasa.submit();
        } else {
            try { localStorage.setItem('talemark_bahasa', r.value); } catch (e) {}
        }
    }));
    formBahasa.addEventListener('submit', (e) => { if (!adaRuteBahasa) e.preventDefault(); });

    /* ---------- Pop-up logout ---------- */
    const modalLogout = document.getElementById('modalLogout');
    const btnLogout   = document.getElementById('btnLogout');
    const tutupLogout = () => { modalLogout.hidden = true; btnLogout.focus(); };
    btnLogout.addEventListener('click', () => {
        modalLogout.hidden = false;
        modalLogout.querySelector('.profil-btn-batal').focus();
    });
    modalLogout.querySelectorAll('[data-tutup-logout]').forEach(el => el.addEventListener('click', tutupLogout));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modalLogout.hidden) tutupLogout();
    });
});
</script>
@endpush
