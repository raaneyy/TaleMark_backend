{{-- resources/views/admin/validasi-buku.blade.php
     Halaman Validasi & Kurasi Buku Manual Admin TaleMark
--}}
@extends('layouts.admin')

@section('title', __('Validasi & Tambah Buku Manual'))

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
        
        .select-all-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .btn-bulk-hapus {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 34px;
            padding: 0 14px;
            border: 1px solid #FECACA;
            border-radius: 9px;
            background: #FEF2F2;
            color: #B91C1C;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s, border-color .15s;
        }
        .btn-bulk-hapus:hover { background: #FEE2E2; border-color: #FCA5A5; }
        .btn-bulk-hapus[hidden] { display: none; }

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

{{-- Kolom pencarian di Topbar --}}
@section('topbar_search')
    <div class="topbar-search">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="7.5"></circle>
            <line x1="16.5" y1="16.5" x2="21.5" y2="21.5"></line>
        </svg>
        <input type="text" placeholder="{{ __('Cari ISBN, judul, kurator...') }}" class="topbar-search-input" aria-label="{{ __('Cari ISBN, judul, kurator') }}">
    </div>
@endsection

@section('content')

{{-- =============================================
     HEADER HALAMAN
     ============================================= --}}
<div class="curation-header">
    <h1 class="curation-title">{{ __('Validasi & Tambah Buku Manual') }}</h1>

    <button type="button" class="btn-kurasi" id="btnKurasiBaru">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        {{ __('Penambahan Buku') }}
    </button>
</div>

{{-- =============================================
     BAR TAB DAN PENCARIAN
     ============================================= --}}
<div class="filter-bar">
    <div class="tab-group" role="tablist" aria-label="{{ __('Filter status pengajuan') }}">
        <button type="button" class="tab-btn active" data-status="all" role="tab" aria-selected="true">
            <span>{{ __('Semua') }}</span>
        </button>

        <button type="button" class="tab-btn" data-status="menunggu" role="tab" aria-selected="false">
            <span>{{ __('Menunggu Review') }}</span>
            <span class="tab-badge">{{ $jumlahMenunggu }}</span>
        </button>

        <button type="button" class="tab-btn" data-status="disetujui" role="tab" aria-selected="false">
            <span>{{ __('Disetujui') }}</span>
            <span class="tab-badge">{{ $jumlahDisetujui }}</span>
        </button>
    </div>

    <div class="filter-search-box">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="7.5"></circle>
            <line x1="16.5" y1="16.5" x2="21.5" y2="21.5"></line>
        </svg>
        <input type="text" id="searchBookTitle" class="filter-search-input" placeholder="{{ __('Cari berdasarkan judul') }}" aria-label="{{ __('Cari berdasarkan judul') }}">
    </div>
</div>

{{-- =============================================
     BARIS PILIH SEMUA + HAPUS MASSAL
     ============================================= --}}
<div class="select-all-bar">
    <label class="select-all-left" for="selectAllCheckbox">
        <input type="checkbox" id="selectAllCheckbox" class="card-checkbox" aria-label="{{ __('Pilih semua') }}">
        <span class="select-all-text">{{ __('PILIH SEMUA') }}</span>
    </label>

    <button type="button" class="btn-bulk-hapus" id="btnBulkHapus" disabled>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="3 6 5 6 21 6"></polyline>
            <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
            <path d="M10 11v6M14 11v6"></path>
            <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
        </svg>
        <span id="btnBulkHapusText">{{ __('Hapus Buku (0)') }}</span>
    </button>
</div>

{{-- =============================================
     DAFTAR KARTU PENGAJUAN BUKU
     ============================================= --}}
<div class="book-cards-list" id="bookCardsContainer">

    @foreach ($bukuPengajuan as $buku)
        <article class="book-card"
                 data-id="{{ $buku['id'] }}"
                 data-status="{{ $buku['status'] }}"
                 data-judul="{{ $buku['judul'] }}"
                 data-penulis="{{ $buku['penulis'] }}"
                 data-isbn="{{ $buku['isbn'] }}"
                 data-pengaju="{{ $buku['pengaju'] }}"
                 data-penerbit="{{ $buku['penerbit'] ?? '' }}"
                 data-kategori="{{ $buku['kategori'] ?? '' }}"
                 data-format="{{ $buku['format'] ?? '' }}"
                 data-halaman="{{ $buku['halaman'] ?? '' }}"
                 data-tahun="{{ $buku['tahun_terbit'] ?? ($buku['tahun'] ?? '') }}"
                 data-sinopsis="{{ $buku['sinopsis'] ?? '' }}"
                 data-sampul="{{ !empty($buku['sampul']) ? asset($buku['sampul']) : '' }}">

            <div class="card-select-wrapper">
                <input type="checkbox" class="card-checkbox item-checkbox" value="{{ $buku['id'] }}" aria-label="{{ __('Pilih buku') }} {{ $buku['judul'] }}">
            </div>

            <div class="book-cover book-cover-{{ $buku['id'] }}">
                @if (!empty($buku['sampul']))
                    <img src="{{ asset($buku['sampul']) }}" alt="{{ __('Sampul') }} {{ $buku['judul'] }}" class="book-cover-img">
                @else
                    <div class="cover-inner">
                        <span class="cover-mock-title">{{ $buku['judul'] }}</span>
                        <span class="cover-mock-deco"></span>
                    </div>
                @endif

                <span class="cover-chip">{{ $buku['format'] }}</span>
            </div>

            <div class="book-content">

                <div class="book-meta-top">
                    <span class="book-category">{{ strtoupper(__($buku['kategori'])) }} &bull; {{ strtoupper($buku['penerbit']) }}</span>
                    <span class="status-pill">{{ __($buku['badge']) }}</span>
                </div>

                <h2 class="book-title">{{ $buku['judul'] }}</h2>
                <p class="book-author">{{ $buku['penulis'] }}</p>

                <div class="book-info-box">
                    <div class="info-col">
                        <span class="info-label">ISBN </span>
                        <span class="info-value info-isbn">{{ $buku['isbn'] }}</span>
                    </div>
                    <div class="info-col">
                        <span class="info-label">{{ __('PENGAJU') }}</span>
                        <span class="info-value">{{ $buku['pengaju'] }}</span>
                    </div>
                    <div class="info-col">
                        <span class="info-label">{{ __('TANGGAL PENGAJUAN') }}</span>
                        <span class="info-value">{{ $buku['tanggal'] }}</span>
                    </div>
                </div>

                <div class="book-actions">
                    <div class="action-manage">
                        <button type="button" class="btn-manage btn-edit" aria-label="{{ __('Edit buku') }} {{ $buku['judul'] }}">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"></path>
                            </svg>
                            {{ __('Edit') }}
                        </button>
                        <button type="button" class="btn-manage btn-manage-hapus btn-hapus" aria-label="{{ __('Hapus buku') }} {{ $buku['judul'] }}">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="3 6 5 6 21 6"></polyline>
                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                <path d="M10 11v6M14 11v6"></path>
                                <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
                            </svg>
                            {{ __('Hapus') }}
                        </button>
                    </div>

                    <div class="action-right">
                        @if ($buku['is_approved'])
                            <span class="text-approved">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                                {{ __('Sudah ditambahkan ke katalog') }}
                            </span>
                        @elseif ($buku['status'] === 'ditolak')
                            <span class="text-rejected">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="15" y1="9" x2="9" y2="15"></line>
                                    <line x1="9" y1="9" x2="15" y2="15"></line>
                                </svg>
                                {{ __('Pengajuan ditolak') }}
                            </span>
                        @else
                            <button type="button" class="btn-reject">
                                {{ __('Tolak') }}
                            </button>

                            <button type="button" class="btn-approve">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M8 7H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-2"></path>
                                    <rect x="8" y="2" width="13" height="15" rx="2"></rect>
                                    <line x1="14.5" y1="6.5" x2="14.5" y2="12.5"></line>
                                    <line x1="11.5" y1="9.5" x2="17.5" y2="9.5"></line>
                                </svg>
                                <span class="btn-approve-text">{{ __('Setujui & Tambah ke Katalog') }}</span>
                            </button>
                        @endif
                    </div>
                </div>

            </div>

        </article>
    @endforeach

    <div id="emptyState" class="empty-state">
        <p class="empty-state-title">{{ __('Data buku tidak ditemukan') }}</p>
        <p>{{ __('Belum ada data buku yang tersedia pada kategori atau pencarian ini.') }}</p>
    </div>

</div>

@endsection

@section('modals')

{{-- =============================================
     POP-UP SETUJUI & TAMBAH KE KATALOG
     ============================================= --}}
<div class="book-modal-overlay" id="approveModalOverlay" role="dialog" aria-modal="true" aria-labelledby="approveModalTitle" aria-hidden="true">
    <div class="book-modal" id="approveModal" data-id="">
        <button type="button" class="book-modal-back" id="btnApproveBack" aria-label="{{ __('Tutup pop-up persetujuan') }}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </button>

        <h2 class="book-modal-title" id="approveModalTitle">{{ __('Tambah ke Katalog') }}</h2>

        <div class="book-summary-box">
            <div class="book-summary-cover" id="approveSummaryCover"></div>
            <div class="book-summary-details">
                <h3 class="book-summary-title" id="approveSummaryTitle">-</h3>
                <p class="book-summary-author" id="approveSummaryAuthor">-</p>
                <div class="book-summary-meta">
                    <span>ISBN: <strong id="approveSummaryIsbn">-</strong></span>
                    <span>&bull;</span>
                    <span>{{ __('Pengaju:') }} <strong id="approveSummaryPengaju">-</strong></span>
                </div>
            </div>
        </div>

        <p class="book-modal-desc">
            {{ __('Buku akan masuk ke katalog resmi dan bisa dicari oleh semua pembaca.') }}
        </p>

        <form id="approveForm" method="POST" action="">
            @csrf
            <div class="book-modal-actions">
                <button type="button" class="btn-modal-cancel" id="btnApproveCancel">
                    {{ __('Batal') }}
                </button>
                <button type="submit" class="btn-modal-confirm" id="btnApproveConfirm">
                    {{ __('Ya, Tambahkan') }}
                </button>
            </div>
        </form>

    </div>
</div>

{{-- =============================================
     POP-UP KONFIRMASI HAPUS BUKU MASSAL
     ============================================= --}}
<div class="tb-overlay tb-overlay-sm" id="bulkHapusModal" hidden>
    <div class="tb-backdrop" data-tutup-bulk-hapus></div>

    <div class="tb-dialog tb-dialog-sm" role="alertdialog" aria-modal="true" aria-labelledby="bulkHapusTitle" aria-describedby="bulkHapusDesc">
        <p class="tb-kicker">{{ __('Hapus Beberapa Buku') }}</p>
        <h2 class="tb-title" id="bulkHapusTitle">{{ __('Hapus') }} <span id="bulkHapusCount">0</span> {{ __('buku terpilih?') }}</h2>
        <p class="tb-confirm-text" id="bulkHapusDesc">
            {{ __('Semua buku yang Anda centang akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan.') }}
        </p>

        <form id="formBulkHapus" action="{{ route('admin.buku.bulk-destroy') }}" method="POST">
            @csrf
            <div id="bulkHapusInputs"></div>
            <div class="tb-actions">
                <button type="button" class="tb-btn tb-btn-batal" id="btnBulkHapusBatal" data-tutup-bulk-hapus>{{ __('Batal') }}</button>
                <button type="submit" class="tb-btn tb-btn-hapus">{{ __('Ya, Hapus Semua') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- =============================================
     POP-UP TOLAK PENGAJUAN
     ============================================= --}}
<div class="book-modal-overlay" id="rejectModalOverlay" role="dialog" aria-modal="true" aria-labelledby="rejectModalTitle" aria-hidden="true">
    <div class="book-modal" id="rejectModal" data-id="">
        <button type="button" class="book-modal-back" id="btnRejectBack" aria-label="{{ __('Tutup pop-up penolakan') }}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </button>

        <h2 class="book-modal-title" id="rejectModalTitle">{{ __('Tolak Pengajuan') }}</h2>

        <div class="book-summary-box book-summary-box--compact">
            <div class="book-summary-details">
                <h3 class="book-summary-title" id="rejectSummaryTitle">-</h3>
                <p class="book-summary-meta">
                    {{ __('Pengaju:') }} <strong id="rejectSummaryPengaju">-</strong>
                </p>
            </div>
        </div>

        <form class="book-modal-form" id="rejectForm" method="POST" action="" novalidate>
            @csrf
            <div class="book-modal-field">
                <label for="rejectReason" class="book-modal-label">{{ __('Alasan Penolakan') }}</label>
                <select id="rejectReason" name="alasan" class="book-modal-select" required>
                    <option value="" disabled selected>{{ __('Pilih alasan...') }}</option>
                    <option value="Buku sudah ada di katalog (duplikat)">{{ __('Buku sudah ada di katalog (duplikat)') }}</option>
                    <option value="Data buku tidak lengkap">{{ __('Data buku tidak lengkap') }}</option>
                    <option value="ISBN tidak valid">{{ __('ISBN tidak valid') }}</option>
                    <option value="Lainnya">{{ __('Lainnya') }}</option>
                </select>
                <p class="field-error" id="rejectReasonError" role="alert"></p>
            </div>

            <div class="book-modal-field">
                <label for="rejectNotes" class="book-modal-label">{{ __('Catatan untuk Pengaju (opsional)') }}</label>
                <textarea id="rejectNotes" name="catatan" class="book-modal-textarea" rows="3" placeholder="{{ __('Tambahkan penjelasan singkat...') }}"></textarea>
            </div>

            <div class="book-modal-actions">
                <button type="button" class="btn-modal-cancel" id="btnRejectCancel">
                    {{ __('Batal') }}
                </button>
                <button type="submit" class="btn-modal-danger" id="btnRejectConfirm">
                    {{ __('Tolak Pengajuan') }}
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
     ============================================= --}}
<div class="tb-overlay" id="tambahBukuModal" hidden>
    <div class="tb-backdrop" data-tutup-tambah></div>

    <div class="tb-dialog" role="dialog" aria-modal="true" aria-labelledby="tambahBukuTitle">

        <button type="button" class="tb-close" data-tutup-tambah aria-label="{{ __('Tutup pop-up tambah buku') }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
        </button>

        <p class="tb-kicker" id="tbKicker">{{ __('Kurasi Judul Baru') }}</p>
        <h2 class="tb-title" id="tambahBukuTitle">{{ __('Tambah Buku Manual') }}</h2>
        <p class="tb-desc" id="tbDesc">{{ __('Buku yang ditambahkan admin langsung masuk ke katalog. Kolom bertanda') }} <span>*</span> {{ __('wajib diisi.') }}</p>

        <form id="formTambahBuku" action="{{ route('admin.buku.store') }}" method="POST" enctype="multipart/form-data" novalidate>
            @csrf
            <input type="hidden" name="_method" value="PUT" id="tbMethod" disabled>

            <div class="tb-grid">

                {{-- Kolom kiri: sampul --}}
                <div class="tb-cover-col">
                    <span class="tb-label">{{ __('Sampul Buku') }}</span>
                    <label class="tb-cover-drop" for="tbSampul" id="tbSampulPreview">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>
                        </svg>
                        <span>{{ __('Unggah sampul') }}</span>
                        <small>JPG / PNG / WEBP<br>{{ __('maks. 2 MB') }}</small>
                    </label>
                    <input type="file" id="tbSampul" name="sampul" accept="image/png,image/jpeg,image/webp" hidden>
                    <button type="button" class="tb-cover-remove" id="tbSampulHapus" hidden>{{ __('Hapus sampul') }}</button>
                    <p class="tb-error" data-error="sampul"></p>
                </div>

                {{-- Kolom kanan: data buku --}}
                <div class="tb-fields">

                    <div class="tb-field" data-field="judul">
                        <label for="tbJudul" class="tb-label">{{ __('Judul Buku') }} <span>*</span></label>
                        <input type="text" id="tbJudul" name="judul" class="tb-input" maxlength="200" placeholder="mis. Bumi Manusia">
                        <p class="tb-error" data-error="judul"></p>
                    </div>

                    <div class="tb-row">
                        <div class="tb-field" data-field="penulis">
                            <label for="tbPenulis" class="tb-label">{{ __('Penulis') }} <span>*</span></label>
                            <input type="text" id="tbPenulis" name="penulis" class="tb-input" maxlength="120" placeholder="mis. Pramoedya Ananta Toer">
                            <p class="tb-error" data-error="penulis"></p>
                        </div>
                        <div class="tb-field" data-field="penerbit">
                            <label for="tbPenerbit" class="tb-label">{{ __('Penerbit') }} <span>*</span></label>
                            <input type="text" id="tbPenerbit" name="penerbit" class="tb-input" maxlength="120" placeholder="mis. Lentera Dipantara">
                            <p class="tb-error" data-error="penerbit"></p>
                        </div>
                    </div>

                    <div class="tb-row">
                        <div class="tb-field" data-field="isbn">
                            <label for="tbIsbn" class="tb-label">ISBN <span>*</span></label>
                            <input type="text" id="tbIsbn" name="isbn" class="tb-input" inputmode="numeric" maxlength="17" placeholder="978-602-424-890-1">
                            <p class="tb-error" data-error="isbn"></p>
                        </div>
                        <div class="tb-field" data-field="kategori">
                            <label for="tbKategori" class="tb-label">{{ __('Kategori') }} <span>*</span></label>
                            <select id="tbKategori" name="kategori" class="tb-select">
                                <option value="" selected disabled>{{ __('Pilih kategori…') }}</option>
                                
                                <optgroup label="{{ __('Fiksi & Sastra') }}">
                                    <option value="Sastra Klasik & Kanon">{{ __('Sastra Klasik & Kanon') }}</option>
                                    <option value="Fiksi Sastra">{{ __('Fiksi Sastra') }}</option>
                                    <option value="Fiksi Filsafat & Realisme">{{ __('Fiksi Filsafat & Realisme') }}</option>
                                    <option value="Fiksi Sejarah">{{ __('Fiksi Sejarah') }}</option>
                                    <option value="Fantasi & Fiksi Ilmiah">{{ __('Fantasi & Fiksi Ilmiah') }}</option>
                                    <option value="Romansa">{{ __('Romansa') }}</option>
                                    <option value="Misteri, Thriller & Horor">{{ __('Misteri, Thriller & Horor') }}</option>
                                    <option value="Remaja & Anak">{{ __('Remaja & Anak') }}</option>
                                    <option value="Antologi Puisi & Sajak">{{ __('Antologi Puisi & Sajak') }}</option>
                                    <option value="Komik & Novel Grafis">{{ __('Komik & Novel Grafis') }}</option>
                                </optgroup>

                                <optgroup label="{{ __('Nonfiksi & Referensi') }}">
                                    <option value="Esai & Kritik Sastra">{{ __('Esai & Kritik Sastra') }}</option>
                                    <option value="Humaniora & Filsafat">{{ __('Humaniora & Filsafat') }}</option>
                                    <option value="Sejarah">{{ __('Sejarah') }}</option>
                                    <option value="Biografi & Memoar">{{ __('Biografi & Memoar') }}</option>
                                    <option value="Pengembangan Diri">{{ __('Pengembangan Diri') }}</option>
                                    <option value="Bisnis & Ekonomi">{{ __('Bisnis & Ekonomi') }}</option>
                                    <option value="Sains & Teknologi">{{ __('Sains & Teknologi') }}</option>
                                    <option value="Sosial, Politik & Hukum">{{ __('Sosial, Politik & Hukum') }}</option>
                                    <option value="Agama & Spiritualitas">{{ __('Agama & Spiritualitas') }}</option>
                                    <option value="Seni, Desain & Gaya Hidup">{{ __('Seni, Desain & Gaya Hidup') }}</option>
                                    <option value="Pendidikan & Referensi">{{ __('Pendidikan & Referensi') }}</option>
                                </optgroup>
                            </select>
                            <p class="tb-error" data-error="kategori"></p>
                        </div>
                    </div>

                    <div class="tb-row tb-row-2">
                        <div class="tb-field" data-field="format">
                            <label for="tbFormat" class="tb-label">{{ __('Format') }} <span>*</span></label>
                            <select id="tbFormat" name="format" class="tb-select">
                                <option value="Paperback" selected>Paperback</option>
                                <option value="Hardcover">Hardcover</option>
                                <option value="E-book">E-book</option>
                            </select>
                            <p class="tb-error" data-error="format"></p>
                        </div>
                        <div class="tb-field" data-field="country">
                            <label for="tbCountry" class="tb-label">{{ __('Negara') }}</label>
                            <input type="text" id="tbCountry" name="country" class="tb-input" placeholder="mis. Indonesia">
                            <p class="tb-error" data-error="country"></p>
                        </div>
                    </div>

                    <div class="tb-row tb-row-2">
                        <div class="tb-field" data-field="halaman">
                            <label for="tbHalaman" class="tb-label">{{ __('Jumlah Halaman') }}</label>
                            <input type="number" id="tbHalaman" name="halaman" class="tb-input" min="1" max="10000" placeholder="mis. 340">
                            <p class="tb-error" data-error="halaman"></p>
                        </div>
                        <div class="tb-field" data-field="tahun">
                            <label for="tbTahun" class="tb-label">{{ __('Tahun Terbit') }}</label>
                            <input type="number" id="tbTahun" name="tahun_terbit" class="tb-input" min="1000" placeholder="mis. 1980">
                            <p class="tb-error" data-error="tahun"></p>
                        </div>
                    </div>

                    <div class="tb-field" data-field="sinopsis">
                        <label for="tbSinopsis" class="tb-label">{{ __('Sinopsis') }}</label>
                        <textarea id="tbSinopsis" name="sinopsis" class="tb-textarea" rows="3" maxlength="1000" placeholder="{{ __('Ringkasan singkat isi buku (opsional)') }}"></textarea>
                        <p class="tb-hint"><span id="tbSinopsisHitung">0</span>/1000 {{ __('karakter') }}</p>
                    </div>

                </div>
            </div>

            <div class="tb-actions">
                <button type="button" class="tb-btn tb-btn-batal" data-tutup-tambah>{{ __('Batal') }}</button>
                <button type="submit" class="tb-btn tb-btn-simpan" id="tbSimpan">{{ __('Simpan ke Katalog') }}</button>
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
        <p class="tb-kicker">{{ __('Hapus Buku') }}</p>
        <h2 class="tb-title" id="hapusBukuTitle">{{ __('Hapus buku ini?') }}</h2>
        <p class="tb-confirm-text" id="hapusBukuDesc">
            {{ __('Buku') }} <strong id="hapusJudul">-</strong> {{ __('akan dihapus. Tindakan ini tidak dapat dibatalkan.') }}
        </p>

        <form id="formHapusBuku" action="" method="POST">
            @csrf
            <div class="tb-actions">
                <button type="button" class="tb-btn tb-btn-batal" id="btnHapusBatal" data-tutup-hapus>{{ __('Batal') }}</button>
                <button type="submit" class="tb-btn tb-btn-hapus">{{ __('Ya, Hapus') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Notifikasi berhasil menambah buku --}}
<div class="tb-toast" id="tbToast" role="status" aria-live="polite"></div>

@endsection

{{-- Script JS khusus validasi buku --}}
@section('scripts')
    <script>
        window.BUKU_LANG = {
            hapus_buku: @json(__('Hapus Buku')),
            alasan_wajib: @json(__('Pilih alasan penolakan terlebih dahulu.')),
            sudah_katalog: @json(__('Sudah ditambahkan ke katalog')),
            pengajuan_ditolak: @json(__('Pengajuan ditolak')),
            disetujui: @json(__('DISETUJUI')),
            ditolak: @json(__('DITOLAK'))
        };
    </script>
    <script src="{{ asset('js/admin-validasi-buku.js') }}?v={{ file_exists(public_path('js/admin-validasi-buku.js')) ? filemtime(public_path('js/admin-validasi-buku.js')) : time() }}"></script>

    @php
        $langBuku = [
            'kicker_edit'      => __('Edit Buku'),
            'kicker_tambah'    => __('Kurasi Judul Baru'),
            'title_edit'       => __('Edit Data Buku'),
            'title_tambah'     => __('Tambah Buku Manual'),
            'desc_edit_prefix' => __('Ubah data buku lalu simpan. Sampul lama tetap dipakai jika tidak diganti. Kolom bertanda'),
            'wajib_diisi'      => __('wajib diisi.'),
            'btn_simpan_edit'  => __('Simpan Perubahan'),
            'btn_simpan_add'   => __('Simpan ke Katalog'),
            'hapus_sampul_new' => __('Batalkan sampul baru'),
            'hapus_sampul_old' => __('Hapus sampul'),
            'err_format'       => __('Format harus JPG, PNG, atau WEBP.'),
            'err_ukuran'       => __('Ukuran sampul maksimal 2 MB.'),
            'err_judul'        => __('Judul buku wajib diisi.'),
            'err_penulis'      => __('Nama penulis wajib diisi.'),
            'err_penerbit'     => __('Penerbit wajib diisi.'),
            'err_kategori'     => __('Pilih kategori buku.'),
            'err_isbn_wajib'   => __('ISBN wajib diisi.'),
            'err_isbn_13'      => __('ISBN-13 harus terdiri dari 13 angka.'),
            'err_isbn_ada'     => __('ISBN ini sudah ada di daftar.'),
            'err_halaman'      => __('Jumlah halaman tidak valid.'),
            'err_tahun'        => __('Tahun terbit tidak valid.'),
        ];
    @endphp

    {{-- Script pop-up Kurasi Judul Baru (Tambah Buku Manual) --}}
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const LB      = @json($langBuku);
        const modal   = document.getElementById('tambahBukuModal');
        const form    = document.getElementById('formTambahBuku');
        const tombol  = document.getElementById('btnKurasiBaru');
        if (!modal || !form || !tombol) return;

        const sampulInput   = document.getElementById('tbSampul');
        const sampulPreview = document.getElementById('tbSampulPreview');
        const sampulHapus   = document.getElementById('tbSampulHapus');
        const isiPreviewAwal = sampulPreview.innerHTML;
        let sampulUrl = null;
        let previewDasar = isiPreviewAwal;
        let editId = null;

        const kickerModal  = document.getElementById('tbKicker');
        const judulModal   = document.getElementById('tambahBukuTitle');
        const descModal    = document.getElementById('tbDesc');
        const tombolSimpan = document.getElementById('tbSimpan');
        const inputMethod  = document.getElementById('tbMethod');
        const descTambah   = descModal.innerHTML;
        const actionTambah = form.getAttribute('action');

        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        function isiSelect(sel, nilai) {
            if (!nilai) return;
            if (![...sel.options].some(o => o.value === nilai)) sel.add(new Option(nilai, nilai));
            sel.value = nilai;
        }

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
                if (d.sampul) previewDasar = '<img src="' + esc(d.sampul) + '" alt="Current cover">';
            }
            document.getElementById('tbSinopsisHitung').textContent = document.getElementById('tbSinopsis').value.length;
            resetSampul();

            kickerModal.textContent  = edit ? LB.kicker_edit : LB.kicker_tambah;
            judulModal.textContent   = edit ? LB.title_edit : LB.title_tambah;
            descModal.innerHTML      = edit
                ? esc(LB.desc_edit_prefix) + ' <span>*</span> ' + esc(LB.wajib_diisi)
                : descTambah;
            tombolSimpan.textContent = edit ? LB.btn_simpan_edit : LB.btn_simpan_add;
            sampulHapus.textContent  = edit ? LB.hapus_sampul_new : LB.hapus_sampul_old;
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
                return setError('sampul', LB.err_format);
            }
            if (file.size > 2 * 1024 * 1024) {
                resetSampul();
                return setError('sampul', LB.err_ukuran);
            }
            if (sampulUrl) URL.revokeObjectURL(sampulUrl);
            sampulUrl = URL.createObjectURL(file);
            sampulPreview.innerHTML = '<img src="' + sampulUrl + '" alt="Cover preview">';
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

        form.querySelectorAll('.tb-field[data-field]').forEach(f => {
            f.addEventListener('input', () => setError(f.dataset.field, ''));
            f.addEventListener('change', () => setError(f.dataset.field, ''));
        });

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

            cek('judul', 'tbJudul', v('tbJudul') ? '' : LB.err_judul);
            cek('penulis', 'tbPenulis', v('tbPenulis') ? '' : LB.err_penulis);
            cek('penerbit', 'tbPenerbit', v('tbPenerbit') ? '' : LB.err_penerbit);
            cek('kategori', 'tbKategori', v('tbKategori') ? '' : LB.err_kategori);

            const angkaIsbn = v('tbIsbn').replace(/-/g, '');
            const isbnSudahAda = [...document.querySelectorAll('.book-card[data-isbn]')]
                .some(k => k.dataset.id !== editId && k.dataset.isbn.replace(/-/g, '') === angkaIsbn);
            cek('isbn', 'tbIsbn',
                !angkaIsbn ? LB.err_isbn_wajib
                : !/^\d{13}$/.test(angkaIsbn) ? LB.err_isbn_13
                : isbnSudahAda ? LB.err_isbn_ada
                : '');

            const hal = v('tbHalaman');
            cek('halaman', 'tbHalaman', hal && (!/^\d+$/.test(hal) || +hal < 1) ? LB.err_halaman : '');

            const thn = v('tbTahun');
            cek('tahun', 'tbTahun', thn && (!/^\d{4}$/.test(thn) || +thn > tahunIni + 1) ? LB.err_tahun : '');

            if (pertamaSalah) pertamaSalah.focus();
            return !pertamaSalah;
        }

        /* ---------- Simpan ---------- */
        form.addEventListener('submit', (e) => {
            if (!validasi()) {
                e.preventDefault();
            }
        });

        /* ---------- Notifikasi ---------- */
        let timerToast = null;
        function tampilkanToast(pesan) {
            const t = document.getElementById('tbToast');
            t.textContent = pesan;
            t.classList.add('tampil');
            clearTimeout(timerToast);
            timerToast = setTimeout(() => t.classList.remove('tampil'), 3200);
        }

        @if ($errors->any())
            buka();
            tampilkanToast(@json(__($errors->first())));
        @endif

        @if (session('success'))
            tampilkanToast(@json(__(session('success'))));
        @endif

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
    });
    </script>
@endsection
