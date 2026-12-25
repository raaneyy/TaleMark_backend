{{-- resources/views/admin/validasi-buku.blade.php
     Halaman Validasi & Kurasi Buku Manual Admin TaleMark
     Data diambil dari AdminBukuController (tabel `buku`)
--}}
@extends('layouts.admin')

@section('title', 'Validasi & Tambah Buku Manual')

{{-- CSS khusus halaman validasi buku --}}
@section('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-validasi-buku.css') }}?v={{ file_exists(public_path('css/admin-validasi-buku.css')) ? filemtime(public_path('css/admin-validasi-buku.css')) : time() }}">

    {{-- CSS tombol & pop-up Kurasi Judul Baru --}}
    <style>
        /* =============================================
           TOMBOL KURASI JUDUL BARU (header halaman)
           ============================================= */
        .curation-header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }
        .btn-kurasi {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 44px;
            padding: 0 20px;
            border: 0;
            border-radius: 12px;
            background: #111827;
            color: #FFFFFF;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: background .15s;
        }
        .btn-kurasi:hover { background: #1F2937; }

        /* =============================================
           POP-UP TAMBAH BUKU MANUAL
           ============================================= */
        .tb-overlay {
            position: fixed;
            inset: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .tb-overlay[hidden] { display: none !important; }
        .tb-backdrop {
            position: absolute;
            inset: 0;
            background: rgba(17, 24, 39, .45);
            backdrop-filter: blur(2px);
            animation: tbFade .2s ease;
        }
        .tb-dialog {
            position: relative;
            width: min(820px, 100%);
            max-height: calc(100vh - 48px);
            overflow-y: auto;
            overflow-x: hidden;
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 18px;
            box-shadow: 0 24px 60px rgba(17, 24, 39, .18);
            padding: 28px;
            animation: tbMuncul .22s ease;
        }
        .tb-close {
            position: absolute;
            top: 16px;
            right: 16px;
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #E5E7EB;
            border-radius: 50%;
            background: #FFFFFF;
            color: #374151;
            cursor: pointer;
        }
        .tb-close:hover { background: #F3F4F6; }
        .tb-kicker {
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #9CA3AF;
        }
        .tb-title {
            margin: 4px 0 0;
            font-family: 'Newsreader', Georgia, serif;
            font-size: 26px;
            font-weight: 400;
            color: #111827;
            padding-right: 44px;
        }
        .tb-desc {
            margin: 6px 0 22px;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 13px;
            color: #6B7280;
        }
        .tb-desc span, .tb-label span { color: #B91C1C; }

        .tb-grid {
            display: grid;
            grid-template-columns: 170px minmax(0, 1fr);
            gap: 24px;
        }
        .tb-fields {
            display: flex;
            flex-direction: column;
            gap: 14px;
            min-width: 0;
        }
        .tb-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }
        .tb-row-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .tb-field { min-width: 0; }
        .tb-label {
            display: block;
            margin-bottom: 6px;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 12px;
            font-weight: 600;
            color: #374151;
        }
        .tb-input,
        .tb-select,
        .tb-textarea {
            width: 100%;
            box-sizing: border-box;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            background: #FFFFFF;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 14px;
            color: #111827;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }
        .tb-input,
        .tb-select { height: 42px; padding: 0 12px; }
        .tb-textarea { padding: 10px 12px; resize: vertical; min-height: 84px; }
        .tb-input:focus,
        .tb-select:focus,
        .tb-textarea:focus {
            border-color: #111827;
            box-shadow: 0 0 0 3px rgba(17, 24, 39, .08);
        }
        .tb-field.tb-invalid .tb-input,
        .tb-field.tb-invalid .tb-select { border-color: #DC2626; }
        .tb-error {
            min-height: 0;
            margin: 4px 0 0;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 12px;
            color: #DC2626;
        }
        .tb-error:empty { display: none; }
        .tb-hint {
            margin: 4px 0 0;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 11px;
            color: #9CA3AF;
        }

        /* Unggah sampul */
        .tb-cover-drop {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
            aspect-ratio: 120 / 165;
            border: 1.5px dashed #D1D5DB;
            border-radius: 12px;
            background: #F9FAFB;
            color: #6B7280;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 12px;
            text-align: center;
            cursor: pointer;
            overflow: hidden;
            position: relative;
        }
        .tb-cover-drop:hover { border-color: #111827; color: #111827; }
        .tb-cover-drop small { color: #9CA3AF; font-size: 11px; }
        .tb-cover-drop img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .tb-cover-remove {
            margin-top: 8px;
            width: 100%;
            height: 32px;
            border: 1px solid #E5E7EB;
            border-radius: 8px;
            background: #FFFFFF;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 12px;
            color: #374151;
            cursor: pointer;
        }
        .tb-cover-remove[hidden] { display: none; }

        /* Tombol bawah */
        .tb-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px solid #F3F4F6;
        }
        .tb-btn {
            height: 42px;
            padding: 0 20px;
            border-radius: 10px;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        .tb-btn-batal { border: 1px solid #E5E7EB; background: #FFFFFF; color: #374151; }
        .tb-btn-batal:hover { background: #F3F4F6; }
        .tb-btn-simpan { border: 0; background: #111827; color: #FFFFFF; }
        .tb-btn-simpan:hover { background: #1F2937; }

        /* Notifikasi status sesuai IMK (tengah bawah, warna semantik, & tombol tutup) */
        .tb-toast {
            position: fixed;
            bottom: 28px;
            left: 50%;
            z-index: 1200;
            min-width: 320px;
            max-width: min(480px, calc(100vw - 32px));
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 14px;
            border: 1.5px solid #16A34A;
            background: #F0FDF4;
            color: #14532D;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 13.5px;
            line-height: 1.45;
            box-shadow: 0 16px 36px rgba(17, 24, 39, .16);
            opacity: 0;
            transform: translate(-50%, 16px);
            pointer-events: none;
            transition: opacity .22s ease, transform .22s ease;
        }
        .tb-toast.tampil {
            opacity: 1;
            transform: translate(-50%, 0);
            pointer-events: auto;
        }
        .tb-toast.tb-toast-sukses {
            border-color: #16A34A;
            background: #F0FDF4;
            color: #14532D;
        }
        .tb-toast.tb-toast-sukses .tb-toast-icon {
            background: #16A34A;
            color: #FFFFFF;
        }
        .tb-toast.tb-toast-gagal {
            border-color: #DC2626;
            background: #FEF2F2;
            color: #7F1D1D;
        }
        .tb-toast.tb-toast-gagal .tb-toast-icon {
            background: #DC2626;
            color: #FFFFFF;
        }
        .tb-toast-icon {
            flex-shrink: 0;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .tb-toast-body {
            flex: 1;
            min-width: 0;
        }
        .tb-toast-title {
            display: block;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 1px;
        }
        .tb-toast-msg {
            display: block;
            font-size: 13px;
            font-weight: 500;
        }
        .tb-toast-close {
            flex-shrink: 0;
            width: 26px;
            height: 26px;
            border: 0;
            border-radius: 6px;
            background: transparent;
            color: inherit;
            opacity: .65;
            font-size: 18px;
            line-height: 1;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .tb-toast-close:hover {
            opacity: 1;
            background: rgba(0, 0, 0, .06);
        }

        /* Kartu yang baru ditambahkan disorot sebentar */
        .book-card.tb-baru { animation: tbSorot 2.4s ease; }

        body.tb-terbuka { overflow: hidden; }

        @keyframes tbFade { from { opacity: 0; } to { opacity: 1; } }
        @keyframes tbMuncul {
            from { opacity: 0; transform: translateY(12px) scale(.98); }
            to   { opacity: 1; transform: none; }
        }
        @keyframes tbSorot {
            0%, 40% { box-shadow: 0 0 0 3px rgba(17, 24, 39, .35); }
            100%    { box-shadow: none; }
        }

        /* =============================================
           TOMBOL EDIT & HAPUS DI KARTU BUKU
           ============================================= */
        .book-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .action-manage {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-manage {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 36px;
            padding: 0 14px;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            background: #FFFFFF;
            color: #374151;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s, border-color .15s;
        }
        .btn-manage:hover { background: #F3F4F6; border-color: #D1D5DB; }
        .btn-manage-hapus { color: #B91C1C; }
        .btn-manage-hapus:hover { background: #FEF2F2; border-color: #FECACA; }

        /* Pop-up konfirmasi hapus (ukuran kecil) */
        .tb-dialog.tb-dialog-sm { width: min(440px, 100%); }
        .tb-confirm-text {
            margin: 10px 0 0;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 14px;
            line-height: 1.55;
            color: #4B5563;
        }
        .tb-confirm-text strong { color: #111827; }
        .tb-btn-hapus { border: 0; background: #DC2626; color: #FFFFFF; }
        .tb-btn-hapus:hover { background: #B91C1C; }

        /* Tablet */
        @media (max-width: 760px) {
            .tb-grid { grid-template-columns: minmax(0, 1fr); }
            .tb-cover-col { max-width: 150px; }
        }

        /* HP: pop-up layar penuh */
        @media (max-width: 640px) {
            .btn-kurasi { width: 100%; justify-content: center; }
            .action-manage { width: 100%; }
            .btn-manage { flex: 1; justify-content: center; }
            .tb-overlay.tb-overlay-sm { padding: 16px; }
            .tb-dialog.tb-dialog-sm {
                height: auto;
                max-height: calc(100% - 32px);
                border: 1px solid #E5E7EB;
                border-radius: 18px;
                padding: 24px 20px;
            }
            .tb-overlay { padding: 0; }
            .tb-dialog {
                width: 100%;
                height: 100%;
                max-height: 100%;
                border-radius: 0;
                border: 0;
                padding: 20px 16px;
            }
            .tb-row,
            .tb-row-3 { grid-template-columns: minmax(0, 1fr); }
            .tb-actions {
                position: sticky;
                bottom: -20px;
                background: #FFFFFF;
                padding-bottom: 20px;
                margin-bottom: -20px;
            }
            .tb-btn {
                flex: 1;
                padding: 0 12px;
                white-space: nowrap;
            }
        }
    </style>

@endsection

{{-- Kolom pencarian di Topbar (sebelah kiri badge pengguna AGUS) --}}
@section('topbar_search')
    <div class="topbar-search">
        {{-- Ikon kaca pembesar --}}
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="7.5"></circle>
            <line x1="16.5" y1="16.5" x2="21.5" y2="21.5"></line>
        </svg>
        {{-- TODO: sambungkan ke fitur pencarian global backend --}}
        <input type="text" placeholder="Cari ISBN, judul, kurator..." class="topbar-search-input" aria-label="Cari ISBN, judul, kurator">
    </div>
@endsection

@section('content')

{{-- =============================================
<<<<<<< HEAD
     DATA BUKU — dari AdminBukuController
     ============================================= --}}
@php
    $counts = $counts ?? [
        'semua' => 0,
        'menunggu' => 0,
        'disetujui' => 0,
    ];
    $kategoriList = $kategoriList ?? \App\Models\Buku::KATEGORI_LIST;
    $formatList = $formatList ?? \App\Models\Buku::FORMAT_LIST;
    $adaErrorTambahBuku = $errors->hasAny([
        'sampul', 'judul', 'penulis', 'penerbit', 'isbn',
        'kategori', 'format', 'halaman', 'tahun_terbit', 'sinopsis',
    ]);
    $bukuBaruId = session('buku_baru_id');
@endphp

{{-- =============================================
=======
>>>>>>> Backend_Agustina
     HEADER HALAMAN
     ============================================= --}}
<div class="curation-header">
    {{-- Judul besar serif --}}
    <h1 class="curation-title">Validasi &amp; Tambah Buku Manual</h1>

    {{-- Tombol hitam: Kurasi Judul Baru (membuka pop-up tambah buku manual) --}}
    <button type="button" class="btn-kurasi" id="btnKurasiBaru">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Penambahan Buku
    </button>
</div>

{{-- =============================================
     BAR TAB DAN PENCARIAN
     ============================================= --}}
<div class="filter-bar">
    {{-- Grup tombol filter tab --}}
    <div class="tab-group" role="tablist" aria-label="Filter status pengajuan">
        <button type="button" class="tab-btn active" data-status="all" role="tab" aria-selected="true">
            <span>Semua</span>
            <span class="tab-badge">{{ $counts['semua'] }}</span>
        </button>

        <button type="button" class="tab-btn" data-status="menunggu" role="tab" aria-selected="false">
            <span>Menunggu Review</span>
            <span class="tab-badge">{{ $counts['menunggu'] }}</span>
        </button>

        <button type="button" class="tab-btn" data-status="disetujui" role="tab" aria-selected="false">
            <span>Disetujui</span>
            <span class="tab-badge">{{ $counts['disetujui'] }}</span>
        </button>
    </div>

    {{-- Kolom pencarian judul --}}
    <div class="filter-search-box">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="7.5"></circle>
            <line x1="16.5" y1="16.5" x2="21.5" y2="21.5"></line>
        </svg>
        <input type="text" id="searchBookTitle" class="filter-search-input" placeholder="Cari berdasarkan judul" aria-label="Cari berdasarkan judul">
    </div>
</div>

{{-- =============================================
     BARIS PILIH SEMUA
     ============================================= --}}
<div class="select-all-bar">
    <label class="select-all-left" for="selectAllCheckbox">
        <input type="checkbox" id="selectAllCheckbox" class="card-checkbox" aria-label="Pilih semua">
        <span class="select-all-text">PILIH SEMUA</span>
    </label>
</div>

{{-- =============================================
     DAFTAR KARTU PENGAJUAN BUKU
     ============================================= --}}
<div class="book-cards-list" id="bookCardsContainer">

    @foreach ($bukuPengajuan as $buku)
        <article class="book-card {{ $bukuBaruId == $buku['id'] ? 'tb-baru' : '' }}"
                 data-id="{{ $buku['id'] }}"
                 data-status="{{ $buku['status'] }}"
                 data-judul="{{ $buku['judul'] }}"
                 data-penulis="{{ $buku['penulis'] }}"
                 data-isbn="{{ $buku['isbn'] }}"
                 data-pengaju="{{ $buku['pengaju'] }}"
<<<<<<< HEAD
                 data-sampul="{{ $buku['sampul_url'] ?? '' }}">
=======
                 data-penerbit="{{ $buku['penerbit'] ?? '' }}"
                 data-kategori="{{ $buku['kategori'] ?? '' }}"
                 data-format="{{ $buku['format'] ?? '' }}"
                 data-halaman="{{ $buku['halaman'] ?? '' }}"
                 data-tahun="{{ $buku['tahun_terbit'] ?? ($buku['tahun'] ?? '') }}"
                 data-sinopsis="{{ $buku['sinopsis'] ?? '' }}"
                 data-sampul="{{ !empty($buku['sampul']) ? asset($buku['sampul']) : '' }}">
>>>>>>> Backend_Agustina

            {{-- Checkbox seleksi kartu di kiri atas --}}
            <div class="card-select-wrapper">
                <input type="checkbox" class="card-checkbox item-checkbox" value="{{ $buku['id'] }}" aria-label="Pilih buku {{ $buku['judul'] }}">
            </div>

            {{-- Kotak sampul buku 120x165px --}}
            <div class="book-cover book-cover-{{ $buku['id'] }}">
                @if (!empty($buku['sampul_url']))
                    {{-- Gambar sampul buku asli --}}
                    <img src="{{ $buku['sampul_url'] }}" alt="Sampul {{ $buku['judul'] }}" class="book-cover-img">
                @else
                    {{-- Placeholder teks jika belum memiliki gambar --}}
                    <div class="cover-inner">
                        <span class="cover-mock-title">{{ $buku['judul'] }}</span>
                        <span class="cover-mock-deco"></span>
                    </div>
                @endif

                {{-- Chip format di dalam sampul pojok kiri bawah --}}
                <span class="cover-chip">{{ $buku['format'] }}</span>
            </div>

            {{-- Kolom konten kanan --}}
            <div class="book-content">

                {{-- Baris atas: Kategori • Penerbit & Badge Status --}}
                <div class="book-meta-top">
                    <span class="book-category">{{ strtoupper($buku['kategori']) }} &bull; {{ strtoupper($buku['penerbit']) }}</span>
                    <span class="status-pill">{{ $buku['badge'] }}</span>
                </div>

                {{-- Judul buku & Penulis --}}
                <h2 class="book-title">{{ $buku['judul'] }}</h2>
                <p class="book-author">{{ $buku['penulis'] }}</p>

                {{-- Kotak info abu muda 3 kolom --}}
                <div class="book-info-box">
                    <div class="info-col">
                        <span class="info-label">ISBN-13</span>
                        <span class="info-value info-isbn">{{ $buku['isbn'] }}</span>
                    </div>
                    <div class="info-col">
                        <span class="info-label">PENGAJU</span>
                        <span class="info-value">{{ $buku['pengaju'] }}</span>
                    </div>
                    <div class="info-col">
                        <span class="info-label">TANGGAL PENGAJUAN</span>
                        <span class="info-value">{{ $buku['tanggal'] }}</span>
                    </div>
                </div>

                {{-- Baris Aksi --}}
                <div class="book-actions">
                    {{-- Tombol Edit & Hapus (Edit membuka pop-up "Tambah Buku Manual" dalam mode edit) --}}
                    <div class="action-manage">
                        <button type="button" class="btn-manage btn-edit" aria-label="Edit buku {{ $buku['judul'] }}">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"></path>
                            </svg>
                            Edit
                        </button>
                        <button type="button" class="btn-manage btn-manage-hapus btn-hapus" aria-label="Hapus buku {{ $buku['judul'] }}">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="3 6 5 6 21 6"></polyline>
                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                <path d="M10 11v6M14 11v6"></path>
                                <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
                            </svg>
                            Hapus
                        </button>
                    </div>

                    {{-- Tombol aksi di kanan --}}
                    <div class="action-right">
                        @if ($buku['is_approved'])
                            {{-- Status buku yang telah disetujui --}}
                            <span class="text-approved">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                                Sudah ditambahkan ke katalog
                            </span>
                        @elseif ($buku['is_rejected'])
                            {{-- Status pengajuan buku yang telah ditolak --}}
                            <span class="text-rejected">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="15" y1="9" x2="9" y2="15"></line>
                                    <line x1="9" y1="9" x2="15" y2="15"></line>
                                </svg>
                                Pengajuan ditolak
                            </span>
                        @else
                            {{-- TODO: sambungkan ke route backend untuk tolak pengajuan --}}
                            <button type="button" class="btn-reject">
                                Tolak
                            </button>

                            {{-- TODO: sambungkan ke route backend untuk setujui & tambah ke katalog --}}
                            <button type="button" class="btn-approve">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M8 7H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-2"></path>
                                    <rect x="8" y="2" width="13" height="15" rx="2"></rect>
                                    <line x1="14.5" y1="6.5" x2="14.5" y2="12.5"></line>
                                    <line x1="11.5" y1="9.5" x2="17.5" y2="9.5"></line>
                                </svg>
                                <span class="btn-approve-text">Setujui &amp; Tambah ke Katalog</span>
                            </button>
                        @endif
                    </div>
                </div>

            </div>
            {{-- /book-content --}}

        </article>
    @endforeach

    {{-- Pesan saat tidak ada buku yang cocok dengan filter --}}
    <div id="emptyState" class="empty-state" style="display: {{ $bukuPengajuan->isEmpty() ? 'block' : 'none' }}">
        <p class="empty-state-title">Tidak ada antrean buku</p>
        <p>Tidak ada entri pengajuan buku yang cocok dengan kriteria filter saat ini.</p>
    </div>

</div>
{{-- /book-cards-list --}}

{{-- =============================================
     PAGINASI
     ============================================= --}}
@php
    $isPaginator = $bukuPengajuan instanceof \Illuminate\Pagination\LengthAwarePaginator;
    $totalItem = $isPaginator ? $bukuPengajuan->total() : count($bukuPengajuan);
    $firstItem = $isPaginator ? ($bukuPengajuan->firstItem() ?? 0) : ($totalItem > 0 ? 1 : 0);
    $lastItem = $isPaginator ? ($bukuPengajuan->lastItem() ?? 0) : $totalItem;
@endphp
<div class="curation-pagination">
    <p class="pagination-text">
        @if ($totalItem > 0)
            Menampilkan {{ $firstItem }}-{{ $lastItem }} dari {{ $totalItem }} buku
        @else
            Menampilkan 0 buku
        @endif
    </p>

    @if ($isPaginator && $bukuPengajuan->lastPage() >= 1)
        <div class="pagination-buttons">
            {{-- Tombol panah kiri --}}
            @if ($bukuPengajuan->onFirstPage())
                <button type="button" class="page-btn" aria-label="Halaman sebelumnya" disabled>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="15 18 9 12 15 6"></polyline>
                    </svg>
                </button>
            @else
                <a href="{{ $bukuPengajuan->previousPageUrl() }}" class="page-btn" aria-label="Halaman sebelumnya" style="text-decoration:none">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="15 18 9 12 15 6"></polyline>
                    </svg>
                </a>
            @endif

            @foreach ($bukuPengajuan->getUrlRange(1, $bukuPengajuan->lastPage()) as $page => $url)
                @if ($page === $bukuPengajuan->currentPage())
                    <button type="button" class="page-btn active" aria-label="Halaman {{ $page }}" aria-current="page">{{ $page }}</button>
                @else
                    <a href="{{ $url }}" class="page-btn" aria-label="Halaman {{ $page }}" style="text-decoration:none">{{ $page }}</a>
                @endif
            @endforeach

            {{-- Tombol panah kanan --}}
            @if ($bukuPengajuan->hasMorePages())
                <a href="{{ $bukuPengajuan->nextPageUrl() }}" class="page-btn" aria-label="Halaman berikutnya" style="text-decoration:none">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </a>
            @else
                <button type="button" class="page-btn" aria-label="Halaman berikutnya" disabled>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </button>
            @endif
        </div>
    @endif
</div>

@endsection

{{-- =============================================
     POP-UP & MODAL DIALOGS
     Ditempatkan di section('modals') di luar admin-wrapper
     agar selalu muncul 100% tepat di tengah layar penuh
     ============================================= --}}
@section('modals')

{{-- =============================================
     POP-UP SETUJUI & TAMBAH KE KATALOG
     ============================================= --}}
<div class="book-modal-overlay" id="approveModalOverlay" role="dialog" aria-modal="true" aria-labelledby="approveModalTitle" aria-hidden="true">
    <div class="book-modal" id="approveModal" data-id="">
        {{-- Tombol panah kembali di pojok kiri atas --}}
        <button type="button" class="book-modal-back" id="btnApproveBack" aria-label="Tutup pop-up persetujuan">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </button>

        {{-- Judul serif di tengah atas --}}
        <h2 class="book-modal-title" id="approveModalTitle">Tambah ke Katalog</h2>

        {{-- Ringkasan buku (sampul abu kecil, judul, penulis, ISBN, pengaju) --}}
        <div class="book-summary-box">
            <div class="book-summary-cover" id="approveSummaryCover">
                {{-- Diisi secara dinamis oleh JS --}}
            </div>
            <div class="book-summary-details">
                <h3 class="book-summary-title" id="approveSummaryTitle">-</h3>
                <p class="book-summary-author" id="approveSummaryAuthor">-</p>
                <div class="book-summary-meta">
                    <span>ISBN: <strong id="approveSummaryIsbn">-</strong></span>
                    <span>&bull;</span>
                    <span>Pengaju: <strong id="approveSummaryPengaju">-</strong></span>
                </div>
            </div>
        </div>

        <p class="book-modal-desc">
            Buku akan masuk ke katalog resmi dan bisa dicari oleh semua pembaca.
        </p>

        <form id="approveForm" method="POST" action="">
            @csrf
            <div class="book-modal-actions">
                <button type="button" class="btn-modal-cancel" id="btnApproveCancel">
                    Batal
                </button>
                <button type="submit" class="btn-modal-confirm" id="btnApproveConfirm">
                    Ya, Tambahkan
                </button>
            </div>
        </form>

    </div>
</div>

{{-- =============================================
     POP-UP TOLAK PENGAJUAN
     ============================================= --}}
<div class="book-modal-overlay" id="rejectModalOverlay" role="dialog" aria-modal="true" aria-labelledby="rejectModalTitle" aria-hidden="true">
    <div class="book-modal" id="rejectModal" data-id="">
        {{-- Tombol panah kembali di pojok kiri atas --}}
        <button type="button" class="book-modal-back" id="btnRejectBack" aria-label="Tutup pop-up penolakan">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </button>

        {{-- Judul serif di tengah atas --}}
        <h2 class="book-modal-title" id="rejectModalTitle">Tolak Pengajuan</h2>

        {{-- Ringkasan singkat buku (judul dan pengaju) --}}
        <div class="book-summary-box book-summary-box--compact">
            <div class="book-summary-details">
                <h3 class="book-summary-title" id="rejectSummaryTitle">-</h3>
                <p class="book-summary-meta">
                    Pengaju: <strong id="rejectSummaryPengaju">-</strong>
                </p>
            </div>
        </div>

                <form class="book-modal-form" id="rejectForm" method="POST" action="" novalidate>
            @csrf
            <div class="book-modal-field">
                <label for="rejectReason" class="book-modal-label">Alasan Penolakan</label>
                <select id="rejectReason" name="alasan" class="book-modal-select" required>
                    <option value="" disabled selected>Pilih alasan...</option>
                    <option value="Buku sudah ada di katalog (duplikat)">Buku sudah ada di katalog (duplikat)</option>
                    <option value="Data buku tidak lengkap">Data buku tidak lengkap</option>
                    <option value="ISBN tidak valid">ISBN tidak valid</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
                <p class="field-error" id="rejectReasonError" role="alert"></p>
            </div>

            <div class="book-modal-field">
                <label for="rejectNotes" class="book-modal-label">Catatan untuk Pengaju (opsional)</label>
                <textarea id="rejectNotes" name="catatan" class="book-modal-textarea" rows="3" placeholder="Tambahkan penjelasan singkat..."></textarea>
            </div>

            <div class="book-modal-actions">
                <button type="button" class="btn-modal-cancel" id="btnRejectCancel">
                    Batal
                </button>
                <button type="submit" class="btn-modal-danger" id="btnRejectConfirm">
                    Tolak Pengajuan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Toast Notifikasi Pojok Kanan Atas --}}
<div id="toastNotification" class="toast-notification" role="status" aria-live="polite">
    <span class="toast-icon">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="20 6 9 17 4 12"></polyline>
        </svg>
    </span>
    <span class="toast-text" id="toastMessage"></span>
</div>

{{-- =============================================
     POP-UP KURASI JUDUL BARU (TAMBAH BUKU MANUAL)
     Muncul saat tombol "Kurasi Judul Baru" ditekan
     ============================================= --}}
<div class="tb-overlay" id="tambahBukuModal" {{ $adaErrorTambahBuku ? '' : 'hidden' }}>
    <div class="tb-backdrop" data-tutup-tambah></div>

    <div class="tb-dialog" role="dialog" aria-modal="true" aria-labelledby="tambahBukuTitle">

        {{-- Tombol tutup --}}
        <button type="button" class="tb-close" data-tutup-tambah aria-label="Tutup pop-up tambah buku">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
        </button>

        <p class="tb-kicker" id="tbKicker">Kurasi Judul Baru</p>
        <h2 class="tb-title" id="tambahBukuTitle">Tambah Buku Manual</h2>
        <p class="tb-desc" id="tbDesc">Buku yang ditambahkan admin langsung masuk ke katalog. Kolom bertanda <span>*</span> wajib diisi.</p>

<<<<<<< HEAD
=======
        {{-- TODO: ganti action ke route backend, misalnya {{ route('admin.buku.store') }} --}}
>>>>>>> Backend_Agustina
        <form id="formTambahBuku" action="{{ route('admin.buku.store') }}" method="POST" enctype="multipart/form-data" novalidate>
            @csrf
            {{-- Aktif hanya saat mode edit (spoofing method PUT) --}}
            <input type="hidden" name="_method" value="PUT" id="tbMethod" disabled>

            <div class="tb-grid">

                {{-- Kolom kiri: sampul --}}
                <div class="tb-cover-col">
                    <span class="tb-label">Sampul Buku</span>
                    <label class="tb-cover-drop" for="tbSampul" id="tbSampulPreview">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>
                        </svg>
                        <span>Unggah sampul</span>
                        <small>JPG / PNG / WEBP<br>maks. 2 MB</small>
                    </label>
                    <input type="file" id="tbSampul" name="sampul" accept="image/png,image/jpeg,image/webp" hidden>
                    <button type="button" class="tb-cover-remove" id="tbSampulHapus" hidden>Hapus sampul</button>
                    <p class="tb-error" data-error="sampul">@error('sampul'){{ $message }}@enderror</p>
                </div>

                {{-- Kolom kanan: data buku --}}
                <div class="tb-fields">

                    <div class="tb-field {{ $errors->has('judul') ? 'tb-invalid' : '' }}" data-field="judul">
                        <label for="tbJudul" class="tb-label">Judul Buku <span>*</span></label>
                        <input type="text" id="tbJudul" name="judul" class="tb-input" maxlength="200" placeholder="mis. Bumi Manusia" value="{{ old('judul') }}">
                        <p class="tb-error" data-error="judul">@error('judul'){{ $message }}@enderror</p>
                    </div>

                    <div class="tb-row">
                        <div class="tb-field {{ $errors->has('penulis') ? 'tb-invalid' : '' }}" data-field="penulis">
                            <label for="tbPenulis" class="tb-label">Penulis <span>*</span></label>
                            <input type="text" id="tbPenulis" name="penulis" class="tb-input" maxlength="120" placeholder="mis. Pramoedya Ananta Toer" value="{{ old('penulis') }}">
                            <p class="tb-error" data-error="penulis">@error('penulis'){{ $message }}@enderror</p>
                        </div>
                        <div class="tb-field {{ $errors->has('penerbit') ? 'tb-invalid' : '' }}" data-field="penerbit">
                            <label for="tbPenerbit" class="tb-label">Penerbit <span>*</span></label>
                            <input type="text" id="tbPenerbit" name="penerbit" class="tb-input" maxlength="120" placeholder="mis. Lentera Dipantara" value="{{ old('penerbit') }}">
                            <p class="tb-error" data-error="penerbit">@error('penerbit'){{ $message }}@enderror</p>
                        </div>
                    </div>

                    <div class="tb-row">
                        <div class="tb-field {{ $errors->has('isbn') ? 'tb-invalid' : '' }}" data-field="isbn">
                            <label for="tbIsbn" class="tb-label">ISBN-13 <span>*</span></label>
                            <input type="text" id="tbIsbn" name="isbn" class="tb-input" inputmode="numeric" maxlength="17" placeholder="978-602-424-890-1" value="{{ old('isbn') }}">
                            <p class="tb-error" data-error="isbn">@error('isbn'){{ $message }}@enderror</p>
                        </div>
                        <div class="tb-field {{ $errors->has('kategori') ? 'tb-invalid' : '' }}" data-field="kategori">
                            <label for="tbKategori" class="tb-label">Kategori <span>*</span></label>
                            <select id="tbKategori" name="kategori" class="tb-select">
                                <option value="" @selected(!old('kategori')) disabled>Pilih kategori…</option>
                                @foreach ($kategoriList as $kat)
                                    <option value="{{ $kat }}" @selected(old('kategori') === $kat)>{{ $kat }}</option>
                                @endforeach
                            </select>
                            <p class="tb-error" data-error="kategori">@error('kategori'){{ $message }}@enderror</p>
                        </div>
                    </div>

                    <div class="tb-row tb-row-3">
                        <div class="tb-field {{ $errors->has('format') ? 'tb-invalid' : '' }}" data-field="format">
                            <label for="tbFormat" class="tb-label">Format <span>*</span></label>
                            <select id="tbFormat" name="format" class="tb-select">
                                @foreach ($formatList as $fmt)
                                    <option value="{{ $fmt }}" @selected(old('format', 'Paperback') === $fmt)>{{ $fmt }}</option>
                                @endforeach
                            </select>
                            <p class="tb-error" data-error="format">@error('format'){{ $message }}@enderror</p>
                        </div>
                        <div class="tb-field {{ $errors->has('halaman') ? 'tb-invalid' : '' }}" data-field="halaman">
                            <label for="tbHalaman" class="tb-label">Jumlah Halaman</label>
                            <input type="number" id="tbHalaman" name="halaman" class="tb-input" min="1" max="10000" placeholder="mis. 340" value="{{ old('halaman') }}">
                            <p class="tb-error" data-error="halaman">@error('halaman'){{ $message }}@enderror</p>
                        </div>
                        <div class="tb-field {{ $errors->has('tahun_terbit') ? 'tb-invalid' : '' }}" data-field="tahun">
                            <label for="tbTahun" class="tb-label">Tahun Terbit</label>
                            <input type="number" id="tbTahun" name="tahun_terbit" class="tb-input" min="1000" placeholder="mis. 1980" value="{{ old('tahun_terbit') }}">
                            <p class="tb-error" data-error="tahun">@error('tahun_terbit'){{ $message }}@enderror</p>
                        </div>
                    </div>

                    <div class="tb-field {{ $errors->has('sinopsis') ? 'tb-invalid' : '' }}" data-field="sinopsis">
                        <label for="tbSinopsis" class="tb-label">Sinopsis</label>
                        <textarea id="tbSinopsis" name="sinopsis" class="tb-textarea" rows="3" maxlength="1000" placeholder="Ringkasan singkat isi buku (opsional)">{{ old('sinopsis') }}</textarea>
                        <p class="tb-error" data-error="sinopsis">@error('sinopsis'){{ $message }}@enderror</p>
                        <p class="tb-hint"><span id="tbSinopsisHitung">{{ mb_strlen(old('sinopsis', '')) }}</span>/1000 karakter</p>
                    </div>

                </div>
            </div>

            <div class="tb-actions">
                <button type="button" class="tb-btn tb-btn-batal" data-tutup-tambah>Batal</button>
<<<<<<< HEAD
                <button type="submit" class="tb-btn tb-btn-simpan" id="tbBtnSimpan">Simpan ke Katalog</button>
=======
                <button type="submit" class="tb-btn tb-btn-simpan" id="tbSimpan">Simpan ke Katalog</button>
            </div>
        </form>
    </div>
</div>

{{-- =============================================
     POP-UP KONFIRMASI HAPUS BUKU
     ============================================= --}}
<div class="tb-overlay tb-overlay-sm" id="hapusBukuModal" hidden>
    <div class="tb-backdrop" data-tutup-hapus></div>

    <div class="tb-dialog tb-dialog-sm" role="alertdialog" aria-modal="true" aria-labelledby="hapusBukuTitle" aria-describedby="hapusBukuDesc">
        <p class="tb-kicker">Hapus Buku</p>
        <h2 class="tb-title" id="hapusBukuTitle">Hapus buku ini?</h2>
        <p class="tb-confirm-text" id="hapusBukuDesc">
            Buku <strong id="hapusJudul">-</strong> akan dihapus. Tindakan ini tidak dapat dibatalkan.
        </p>

        <form id="formHapusBuku" action="" method="POST">
            @csrf
            <div class="tb-actions">
                <button type="button" class="tb-btn tb-btn-batal" id="btnHapusBatal" data-tutup-hapus>Batal</button>
                <button type="submit" class="tb-btn tb-btn-hapus">Ya, Hapus</button>
>>>>>>> Backend_Agustina
            </div>
        </form>
    </div>
</div>

{{-- Notifikasi berhasil menambah buku --}}
<div class="tb-toast" id="tbToast" role="status" aria-live="polite"></div>

@endsection


{{-- Script JS khusus validasi buku --}}
@section('scripts')
    <script src="{{ asset('js/admin-validasi-buku.js') }}?v={{ file_exists(public_path('js/admin-validasi-buku.js')) ? filemtime(public_path('js/admin-validasi-buku.js')) : time() }}"></script>

    {{-- Script pop-up Kurasi Judul Baru (Tambah Buku Manual) --}}
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal   = document.getElementById('tambahBukuModal');
        const form    = document.getElementById('formTambahBuku');
        const tombol  = document.getElementById('btnKurasiBaru');
        if (!modal || !form || !tombol) return;

        const sampulInput   = document.getElementById('tbSampul');
        const sampulPreview = document.getElementById('tbSampulPreview');
        const sampulHapus   = document.getElementById('tbSampulHapus');
        const isiPreviewAwal = sampulPreview.innerHTML;
        let sampulUrl = null;
        let previewDasar = isiPreviewAwal;   // tampilan sampul awal (placeholder atau sampul lama saat edit)
        let editId = null;                   // null = mode tambah, selain itu = id buku yang diedit

        const kickerModal  = document.getElementById('tbKicker');
        const judulModal   = document.getElementById('tambahBukuTitle');
        const descModal    = document.getElementById('tbDesc');
        const tombolSimpan = document.getElementById('tbSimpan');
        const inputMethod  = document.getElementById('tbMethod');
        const descTambah   = descModal.innerHTML;
        const actionTambah = form.getAttribute('action');

        /* ---------- Buka & tutup ---------- */
        // Isi dropdown; tambahkan opsi baru jika nilainya belum ada di daftar
        function isiSelect(sel, nilai) {
            if (!nilai) return;
            if (![...sel.options].some(o => o.value === nilai)) sel.add(new Option(nilai, nilai));
            sel.value = nilai;
        }

        // buka()      -> mode TAMBAH (form kosong)
        // buka(kartu) -> mode EDIT (form diisi data dari kartu buku)
        function buka(card) {
            const edit = !!card;
            form.reset();
            ['judul', 'penulis', 'penerbit', 'isbn', 'kategori', 'format', 'halaman', 'tahun', 'sampul']
                .forEach(n => setError(n, ''));

            editId = edit ? card.dataset.id : null;
            previewDasar = isiPreviewAwal;

            if (edit) {
                const d = card.dataset;
                document.getElementById('tbJudul').value    = d.judul || '';
                document.getElementById('tbPenulis').value  = d.penulis || '';
                document.getElementById('tbPenerbit').value = d.penerbit || '';
                document.getElementById('tbIsbn').value     = d.isbn || '';
                document.getElementById('tbHalaman').value  = d.halaman || '';
                document.getElementById('tbTahun').value    = d.tahun || '';
                document.getElementById('tbSinopsis').value = d.sinopsis || '';
                isiSelect(document.getElementById('tbKategori'), d.kategori);
                isiSelect(document.getElementById('tbFormat'), d.format);
                if (d.sampul) previewDasar = '<img src="' + esc(d.sampul) + '" alt="Sampul saat ini">';
            }
            document.getElementById('tbSinopsisHitung').textContent = document.getElementById('tbSinopsis').value.length;
            resetSampul();

            // Teks & tujuan form menyesuaikan mode
            kickerModal.textContent  = edit ? 'Edit Buku' : 'Kurasi Judul Baru';
            judulModal.textContent   = edit ? 'Edit Data Buku' : 'Tambah Buku Manual';
            descModal.innerHTML      = edit
                ? 'Ubah data buku lalu simpan. Sampul lama tetap dipakai jika tidak diganti. Kolom bertanda <span>*</span> wajib diisi.'
                : descTambah;
            tombolSimpan.textContent = edit ? 'Simpan Perubahan' : 'Simpan ke Katalog';
            sampulHapus.textContent  = edit ? 'Batalkan sampul baru' : 'Hapus sampul';
            inputMethod.disabled     = true;
            form.action              = edit
                ? '/admin/validasi-buku/' + encodeURIComponent(editId) + '/update'
                : actionTambah;

            modal.hidden = false;
            document.body.classList.add('tb-terbuka');
            modal.querySelector('.tb-dialog').scrollTop = 0;
            setTimeout(() => document.getElementById('tbJudul').focus(), 50);
        }
        function tutup() {
            modal.hidden = true;
            document.body.classList.remove('tb-terbuka');
            tombol.focus();
        }
        tombol.addEventListener('click', () => buka());
        modal.querySelectorAll('[data-tutup-tambah]').forEach(el => el.addEventListener('click', tutup));
        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') return;
            if (!modal.hidden) tutup();
            if (!hapusModal.hidden) tutupHapus();
        });


        /* ---------- Sampul ---------- */
        function resetSampul() {
            if (sampulUrl) URL.revokeObjectURL(sampulUrl);
            sampulUrl = null;
            sampulInput.value = '';
            sampulPreview.innerHTML = previewDasar;
            sampulHapus.hidden = true;
        }
        sampulInput.addEventListener('change', () => {
            setError('sampul', '');
            const file = sampulInput.files[0];
            if (!file) return;
            if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
                resetSampul();
                return setError('sampul', 'Format harus JPG, PNG, atau WEBP.');
            }
            if (file.size > 2 * 1024 * 1024) {
                resetSampul();
                return setError('sampul', 'Ukuran sampul maksimal 2 MB.');
            }
            if (sampulUrl) URL.revokeObjectURL(sampulUrl);
            sampulUrl = URL.createObjectURL(file);
            sampulPreview.innerHTML = '<img src="' + sampulUrl + '" alt="Pratinjau sampul">';
            sampulHapus.hidden = false;
        });
        sampulHapus.addEventListener('click', resetSampul);

        /* ---------- Hitung karakter sinopsis ---------- */
        const sinopsis = document.getElementById('tbSinopsis');
        sinopsis.addEventListener('input', () => {
            document.getElementById('tbSinopsisHitung').textContent = sinopsis.value.length;
        });

        /* ---------- Validasi ---------- */
        function setError(nama, pesan) {
            const p = form.querySelector('[data-error="' + nama + '"]');
            if (p) p.textContent = pesan;
            const f = form.querySelector('[data-field="' + nama + '"]');
            if (f) f.classList.toggle('tb-invalid', !!pesan);
        }

        // Hapus pesan error saat kolom diperbaiki
        form.querySelectorAll('.tb-field[data-field]').forEach(f => {
            f.addEventListener('input', () => setError(f.dataset.field, ''));
            f.addEventListener('change', () => setError(f.dataset.field, ''));
        });

        // ISBN: hanya angka & tanda hubung
        const isbnInput = document.getElementById('tbIsbn');
        isbnInput.addEventListener('input', () => {
            isbnInput.value = isbnInput.value.replace(/[^0-9-]/g, '');
        });

        function validasi() {
            const v = (id) => document.getElementById(id).value.trim();
            const tahunIni = new Date().getFullYear();
            let pertamaSalah = null;
            const cek = (nama, id, pesan) => {
                setError(nama, pesan);
                if (pesan && !pertamaSalah) pertamaSalah = document.getElementById(id);
            };

            cek('judul', 'tbJudul', v('tbJudul') ? '' : 'Judul buku wajib diisi.');
            cek('penulis', 'tbPenulis', v('tbPenulis') ? '' : 'Nama penulis wajib diisi.');
            cek('penerbit', 'tbPenerbit', v('tbPenerbit') ? '' : 'Penerbit wajib diisi.');
            cek('kategori', 'tbKategori', v('tbKategori') ? '' : 'Pilih kategori buku.');

            const angkaIsbn = v('tbIsbn').replace(/-/g, '');
            const isbnSudahAda = [...document.querySelectorAll('.book-card[data-isbn]')]
                .some(k => k.dataset.id !== editId && k.dataset.isbn.replace(/-/g, '') === angkaIsbn);
            cek('isbn', 'tbIsbn',
                !angkaIsbn ? 'ISBN wajib diisi.'
                : !/^\d{13}$/.test(angkaIsbn) ? 'ISBN-13 harus terdiri dari 13 angka.'
                : isbnSudahAda ? 'ISBN ini sudah ada di daftar.'
                : '');

            const hal = v('tbHalaman');
            cek('halaman', 'tbHalaman', hal && (!/^\d+$/.test(hal) || +hal < 1) ? 'Jumlah halaman tidak valid.' : '');

            const thn = v('tbTahun');
            cek('tahun', 'tbTahun', thn && (!/^\d{4}$/.test(thn) || +thn > tahunIni + 1) ? 'Tahun terbit tidak valid.' : '');

            if (pertamaSalah) pertamaSalah.focus();
            return !pertamaSalah;
        }

<<<<<<< HEAD
        /* ---------- Simpan ke backend ---------- */
        const btnSimpan = document.getElementById('tbBtnSimpan');
        form.addEventListener('submit', (e) => {
            if (!validasi()) {
                e.preventDefault();
                return;
            }

            if (btnSimpan) {
                btnSimpan.disabled = true;
                btnSimpan.textContent = 'Menyimpan...';
=======

         /* ---------- Simpan ---------- */
        form.addEventListener('submit', (e) => {
            if (!validasi()) {
                e.preventDefault();
>>>>>>> Backend_Agustina
            }
        });

        /* ---------- Notifikasi & state awal dari server ---------- */
        let timerToast = null;
        function tampilkanToast(pesan) {
            const t = document.getElementById('tbToast');
            t.textContent = pesan;
            t.classList.add('tampil');
            clearTimeout(timerToast);
            timerToast = setTimeout(() => t.classList.remove('tampil'), 3200);
        }

<<<<<<< HEAD
        if (!modal.hidden) {
            document.body.classList.add('tb-terbuka');
            const firstInvalid = form.querySelector('.tb-invalid .tb-input, .tb-invalid .tb-select, .tb-invalid .tb-textarea');
            if (firstInvalid) firstInvalid.focus();
        }

        @if (session('success'))
            tampilkanToast(@json(session('success')));
            const kartuBaru = document.querySelector('.book-card.tb-baru');
            if (kartuBaru) {
                kartuBaru.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        @endif
=======
        @if ($errors->any())
            buka();
            tampilkanToast(@json($errors->first()));
        @endif

        @if (session('success'))
            tampilkanToast(@json(session('success')));
        @endif

        document.querySelectorAll('.book-card').forEach((card) => {
    const id = card.dataset.id;
    const btnApprove = card.querySelector('.btn-approve');
    const btnReject  = card.querySelector('.btn-reject');

    if (btnApprove) {
        btnApprove.addEventListener('click', () => {
            const f = document.getElementById('approveForm');
            if (f && id) f.action = `/admin/validasi-buku/${id}/approve`;
        });
    }

    if (btnReject) {
        btnReject.addEventListener('click', () => {
            const f = document.getElementById('rejectForm');
            if (f && id) f.action = `/admin/validasi-buku/${id}/reject`;
        });
    }
});

               /* ---------- Hapus buku (pop-up konfirmasi) ---------- */
        const hapusModal = document.getElementById('hapusBukuModal');
        const hapusForm  = document.getElementById('formHapusBuku');

        function bukaHapus(card) {
            document.getElementById('hapusJudul').textContent = card.dataset.judul || '-';
            hapusForm.action = '/admin/validasi-buku/' + encodeURIComponent(card.dataset.id) + '/delete';
            hapusModal.hidden = false;
            document.body.classList.add('tb-terbuka');
            setTimeout(() => document.getElementById('btnHapusBatal').focus(), 50);
        }
        function tutupHapus() {
            hapusModal.hidden = true;
            document.body.classList.remove('tb-terbuka');
        }
        hapusModal.querySelectorAll('[data-tutup-hapus]').forEach(el => el.addEventListener('click', tutupHapus));

        /* ---------- Tombol Edit & Hapus pada kartu ---------- */
        document.querySelectorAll('.book-card').forEach((card) => {
            const btnEdit  = card.querySelector('.btn-edit');
            const btnHapus = card.querySelector('.btn-hapus');
            if (btnEdit)  btnEdit.addEventListener('click', () => buka(card));
            if (btnHapus) btnHapus.addEventListener('click', () => bukaHapus(card));
        });

        /* ---------- Aksi Setujui & Tolak ke Backend ---------- */
        document.querySelectorAll('.book-card').forEach((card) => {
            const id = card.dataset.id;
            const btnApprove = card.querySelector('.btn-approve');
            const btnReject  = card.querySelector('.btn-reject');

            if (btnApprove && id) {
                btnApprove.addEventListener('click', () => {
                    const f = document.getElementById('approveForm');
                    if (f) f.action = `/admin/validasi-buku/${id}/approve`;
                });
            }

            if (btnReject && id) {
                btnReject.addEventListener('click', () => {
                    const f = document.getElementById('rejectForm');
                    if (f) f.action = `/admin/validasi-buku/${id}/reject`;
                });
            }
        });

        /* ---------- Buka pop-up edit otomatis jika URL mengandung ?edit=ID ---------- */
        const editParam = new URLSearchParams(window.location.search).get('edit');
        if (editParam) {
            const kartuEdit = document.querySelector(`.book-card[data-id="${CSS.escape(editParam)}"]`);
            if (kartuEdit) buka(kartuEdit);
        }

>>>>>>> Backend_Agustina
    });
    </script>
@endsection
