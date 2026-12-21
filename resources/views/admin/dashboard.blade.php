{{-- resources/views/admin/dashboard.blade.php
     Halaman Ringkasan (Dashboard) Admin TaleMark
--}}
@extends('layouts.admin')

@section('title', __('Ringkasan'))

{{-- CSS khusus dashboard --}}
@section('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}">
    <style>
        /* Filter periode (Minggu / Bulan / Tahun) di atas grafik */
        .chart-filter {
            display: inline-flex;
            gap: 2px;
            padding: 3px;
            background: #F3F4F6;
            border: 1px solid #E5E7EB;
            border-radius: 999px;
        }
        .chart-filter-btn {
            border: 0;
            background: transparent;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 11px;
            font-weight: 500;
            color: #6B7280;
            padding: 5px 12px;
            border-radius: 999px;
            cursor: pointer;
            transition: background .15s, color .15s;
        }
        .chart-filter-btn:hover { color: #111827; }
        .chart-filter-btn.active {
            background: #111827;
            color: #FFFFFF;
        }

        /* =============================================
           RESPONSIF — konten selalu muat di lebar layar
           (tidak ada geser ke kanan)
           ============================================= */
        .main-area,
        .page-content {
            min-width: 0;
            max-width: 100%;
        }

        /* Header halaman: tombol turun ke bawah kalau tidak muat */
        .page-header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
        }
        .page-header-left {
            flex: 1 1 320px;
            min-width: 0;
        }
        .page-header-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        /* Grid utama: satu kolom penuh, anak grid boleh menyusut */
        .mid-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) !important;
            gap: 24px;
            width: 100%;
        }
        .mid-left {
            display: flex;
            flex-direction: column;
            gap: 24px;
            min-width: 0;
        }

        /* Tiga grafik: sejajar 3 kolom di layar lebar, bertumpuk di layar kecil */
        .chart-row {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .chart-card,
        .genre-card {
            min-width: 0;
            max-width: 100%;
            margin: 0;
        }
        .chart-apex-wrapper {
            width: 100%;
            min-width: 0;
        }

        /* Header kartu grafik */
        .chart-card-header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px 16px;
        }
        .chart-card-header-left { min-width: 0; }
        .chart-card-header-right {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 10px;
        }

        /* Kotak info di bawah grafik */
        .chart-info-box {
            flex-wrap: wrap;
            gap: 10px;
        }
        .chart-info-text {
            flex: 1 1 200px;
            min-width: 0;
            white-space: normal;
            overflow-wrap: anywhere;
        }
        .genre-item-info { min-width: 0; }

        /* Tablet & laptop kecil: grafik bertumpuk */
        @media (max-width: 1200px) {
            .chart-row { grid-template-columns: minmax(0, 1fr); }
        }

        /* HP */
        @media (max-width: 640px) {
            .page-title { font-size: 26px; }
            .page-header-actions { width: 100%; }
            .page-header-actions .btn {
                flex: 1 1 auto;
                justify-content: center;
            }
            .chart-card,
            .genre-card { padding: 18px; }
            .chart-card-header-right {
                align-items: flex-start;
                width: 100%;
            }
            .chart-filter { width: 100%; }
            .chart-filter-btn { flex: 1; }
            .chart-info-link { margin-left: 26px; }
        }

        /* =============================================
           DETAIL LOG ANALITIK
           ============================================= */
        .log-modal {
            position: fixed;
            inset: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .log-modal[hidden] { display: none !important; }
        .log-modal-backdrop {
            position: absolute;
            inset: 0;
            background: rgba(17, 24, 39, .45);
            backdrop-filter: blur(2px);
            animation: logFade .2s ease;
        }
        .log-modal-dialog {
            position: relative;
            width: min(1100px, 100%);
            max-height: calc(100vh - 48px);
            overflow-y: auto;
            overflow-x: hidden;
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 18px;
            box-shadow: 0 24px 60px rgba(17, 24, 39, .18);
            padding: 28px;
            animation: logMuncul .22s ease;
        }
        .log-close {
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
            z-index: 1;
        }
        .log-close:hover { background: #F3F4F6; }
        .log-modal-dialog .log-header { padding-right: 44px; }
        body.log-terbuka { overflow: hidden; }
        @keyframes logFade { from { opacity: 0; } to { opacity: 1; } }
        @keyframes logMuncul {
            from { opacity: 0; transform: translateY(12px) scale(.98); }
            to   { opacity: 1; transform: none; }
        }
        .log-header {
            display: flex;
            flex-wrap: nowrap;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 20px;
        }
        .log-header-left {
            flex: 1 1 auto;
            min-width: 0;
        }
        .log-periode-text {
            margin-top: 4px;
            font-size: 13px;
            color: #6B7280;
        }
        .log-header-right {
            display: flex;
            flex-wrap: nowrap;
            flex-shrink: 0;
            gap: 10px;
            align-items: center;
            justify-content: flex-end;
        }

        /* Ringkasan angka */
        .log-summary {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }
        .log-summary-item {
            background: #F9FAFB;
            border: 1px solid #E5E7EB;
            border-radius: 14px;
            padding: 14px 16px;
            min-width: 0;
        }
        .log-summary-label {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #9CA3AF;
        }
        .log-summary-value {
            margin-top: 6px;
            font-family: 'Newsreader', Georgia, serif;
            font-size: 28px;
            line-height: 1.1;
            color: #111827;
        }
        .log-summary-note {
            margin-top: 2px;
            font-size: 12px;
            color: #6B7280;
        }

        /* Pencarian, filter status, ekspor */
        .log-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 14px;
        }
        .log-search {
            flex: 1 1 240px;
            min-width: 0;
            position: relative;
        }
        .log-search svg {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #9CA3AF;
            pointer-events: none;
        }
        .log-input,
        .log-select {
            width: 100%;
            height: 38px;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            background: #FFFFFF;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 13px;
            color: #111827;
            padding: 0 12px;
            outline: none;
        }
        .log-input { padding-left: 34px; }
        .log-input:focus,
        .log-select:focus { border-color: #111827; }
        .log-select { width: auto; min-width: 150px; cursor: pointer; }
        .log-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 38px;
            padding: 0 14px;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            background: #FFFFFF;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 13px;
            font-weight: 500;
            color: #111827;
            cursor: pointer;
            white-space: nowrap;
        }
        .log-btn:hover { background: #F3F4F6; }

        /* Tabel */
        .log-table-wrap {
            border: 1px solid #E5E7EB;
            border-radius: 14px;
            overflow: hidden;
        }
        .log-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            table-layout: fixed;
        }
        .log-table th {
            background: #F9FAFB;
            text-align: left;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #6B7280;
            padding: 12px 16px;
            border-bottom: 1px solid #E5E7EB;
        }
        .log-table td {
            height: 64px;
            padding: 0 16px;
            border-bottom: 1px solid #F3F4F6;
            color: #374151;
            vertical-align: middle;
        }
        .log-cell,
        .log-main,
        .log-sub {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .log-table tbody tr:last-child td { border-bottom: 0; }
        .log-table tbody tr:hover { background: #FAFAFA; }
        .log-table tbody tr.log-filler:hover { background: transparent; }
        .log-table tbody tr.log-filler td { border-bottom-color: transparent; }
        .log-table td.log-empty {
            height: 64px;
            padding: 0 16px !important;
        }
        .log-cell { min-width: 0; }
        .log-main { font-weight: 600; color: #111827; line-height: 1.45; }
        .log-sub { font-size: 12px; color: #9CA3AF; line-height: 1.45; }
        .log-empty {
            text-align: center;
            padding: 36px 16px !important;
            color: #9CA3AF;
        }

        /* Label status */
        .log-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }
        .log-badge.aktif,
        .log-badge.disetujui,
        .log-badge.selesai { background: #111827; color: #FFFFFF; }
        .log-badge.nonaktif,
        .log-badge.menunggu,
        .log-badge.berlangsung { background: #F3F4F6; color: #4B5563; border: 1px solid #E5E7EB; }
        .log-badge.dibanned,
        .log-badge.ditolak   { background: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; }

        /* Halaman */
        .log-footer {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-top: 14px;
            font-size: 12px;
            color: #6B7280;
        }
        .log-pages { display: flex; flex-wrap: wrap; gap: 4px; }
        .log-page-btn {
            min-width: 32px;
            height: 32px;
            padding: 0 8px;
            border: 1px solid #E5E7EB;
            border-radius: 8px;
            background: #FFFFFF;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 12px;
            color: #374151;
            cursor: pointer;
        }
        .log-page-btn.active { background: #111827; border-color: #111827; color: #FFFFFF; }
        .log-page-btn:disabled { opacity: .4; cursor: default; }

        @media (max-width: 900px) {
            .log-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        /* HP: tabel berubah jadi kartu */
        @media (max-width: 640px) {
            .log-modal { padding: 0; }
            .log-modal-dialog {
                width: 100%;
                height: 100%;
                max-height: 100%;
                border-radius: 0;
                border: 0;
                padding: 20px 16px;
            }
            
            .log-header-right { width: 100%; justify-content: flex-start; }
            .log-header-right .chart-filter { width: 100%; }
            .log-summary-value { font-size: 24px; }
            .log-select { flex: 1 1 auto; }
            .log-btn { flex: 1 1 auto; justify-content: center; }
            .log-table-wrap { border: 0; border-radius: 0; }
            .log-table thead { display: none; }
            .log-table,
            .log-table tbody,
            .log-table tr,
            .log-table td { display: block; width: 100%; }
            .log-table tr {
                border: 1px solid #E5E7EB;
                border-radius: 12px;
                padding: 6px 0;
                margin-bottom: 10px;
                background: #FFFFFF;
            }
            .log-table td {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: 12px;
                border-bottom: 0;
                padding: 6px 14px;
                text-align: right;
            }
            .log-table td::before {
                content: attr(data-label);
                flex-shrink: 0;
                font-size: 11px;
                font-weight: 600;
                letter-spacing: .04em;
                text-transform: uppercase;
                color: #9CA3AF;
                text-align: left;
                padding-top: 2px;
            }
            .log-table td.log-empty { display: block; text-align: center; }
            .log-table tr.log-filler { display: none; }
            .log-table { table-layout: auto; }
            .log-table td { height: auto; }
            .log-cell,
            .log-main,
            .log-sub {
                white-space: normal;
                overflow: visible;
                overflow-wrap: anywhere;
            }
            .log-table td.log-empty::before { content: none; }
        }
    </style>
@endsection

@section('content')

@php
    $tanggalAcuan = $tanggalAcuan ?? now()->toDateString();
    $logPengguna  = $logPengguna ?? [];
    $logBuku      = $logBuku ?? [];
    $logMembaca   = $logMembaca ?? [];
    $genres       = $genres ?? [];
@endphp

{{-- =============================================
     HEADER HALAMAN
     ============================================= --}}
<div class="page-header">
    <div class="page-header-left">
        <h1 class="page-title">{{ __('Statistik Platform') }}</h1>
    </div>
</div>

{{-- =============================================
     BARIS TENGAH: kolom kiri (lebar) + kolom kanan (sempit)
     ============================================= --}}
<div class="mid-grid">

    {{-- =========================================
         KOLOM KIRI: grafik + moderasi
         ========================================= --}}
    <div class="mid-left">

        {{-- Baris tiga grafik (berdampingan di layar lebar) --}}
        <div class="chart-row">

        {{-- ----- KARTU GRAFIK TOTAL PENGGUNA AKTIF ----- --}}
        <div class="card chart-card">

            {{-- Header grafik --}}
            <div class="chart-card-header">
                <div class="chart-card-header-left">
                    <p class="chart-section-label">{{ __('Statistik Pengguna') }}</p>
                    <h2 class="chart-card-title">{{ __('Total Pengguna Aktif') }}</h2>
                </div>
                <div class="chart-card-header-right">
                    {{-- Legenda --}}
                    <div class="chart-legend">
                        <div class="legend-item">
                            <span class="legend-dot black"></span>
                            <span>{{ __('Pengguna Aktif') }}</span>
                        </div>
                    </div>
                    {{-- Filter periode --}}
                    <div class="chart-filter" data-chart="pengguna">
                        <button type="button" class="chart-filter-btn active" data-periode="minggu">{{ __('Minggu') }}</button>
                        <button type="button" class="chart-filter-btn" data-periode="bulan">{{ __('Bulan') }}</button>
                        <button type="button" class="chart-filter-btn" data-periode="tahun">{{ __('Tahun') }}</button>
                    </div>
                </div>
            </div>

            {{-- Grafik Garis ApexCharts --}}
            <div id="chartPengguna" class="chart-apex-wrapper"></div>

            {{-- Kotak info di bawah grafik (diisi otomatis oleh JavaScript) --}}
            <div class="chart-info-box">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                <p class="chart-info-text" id="infoPengguna"></p>
                <a href="#detail-log" class="chart-info-link" data-log="pengguna">{{ __('DETAIL LOG ANALITIK →') }}</a>
            </div>

        </div>
        {{-- /kartu grafik pengguna --}}

        {{-- ----- KARTU GRAFIK TOTAL BUKU ----- --}}
        <div class="card chart-card">

            {{-- Header grafik --}}
            <div class="chart-card-header">
                <div class="chart-card-header-left">
                    <p class="chart-section-label">{{ __('Statistik Buku') }}</p>
                    <h2 class="chart-card-title">{{ __('Total Buku') }}</h2>
                </div>
                <div class="chart-card-header-right">
                    {{-- Legenda --}}
                    <div class="chart-legend">
                        <div class="legend-item">
                            <span class="legend-dot gray"></span>
                            <span>{{ __('Total Buku') }}</span>
                        </div>
                    </div>
                    {{-- Filter periode --}}
                    <div class="chart-filter" data-chart="buku">
                        <button type="button" class="chart-filter-btn active" data-periode="minggu">{{ __('Minggu') }}</button>
                        <button type="button" class="chart-filter-btn" data-periode="bulan">{{ __('Bulan') }}</button>
                        <button type="button" class="chart-filter-btn" data-periode="tahun">{{ __('Tahun') }}</button>
                    </div>
                </div>
            </div>

            {{-- Grafik Garis ApexCharts --}}
            <div id="chartBuku" class="chart-apex-wrapper"></div>

            {{-- Kotak info di bawah grafik (diisi otomatis oleh JavaScript) --}}
            <div class="chart-info-box">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                <p class="chart-info-text" id="infoBuku"></p>
                <a href="#detail-log" class="chart-info-link" data-log="buku">{{ __('DETAIL LOG ANALITIK →') }}</a>
            </div>

        </div>
        {{-- /kartu grafik buku --}}

        {{-- ----- KARTU GRAFIK TOTAL WAKTU MEMBACA ----- --}}
        <div class="card chart-card">

            {{-- Header grafik --}}
            <div class="chart-card-header">
                <div class="chart-card-header-left">
                    <p class="chart-section-label">{{ __('Statistik Membaca') }}</p>
                    <h2 class="chart-card-title">{{ __('Total Waktu Membaca') }}</h2>
                </div>
                <div class="chart-card-header-right">
                    {{-- Legenda --}}
                    <div class="chart-legend">
                        <div class="legend-item">
                            <span class="legend-dot black"></span>
                            <span>{{ __('Durasi Membaca (Menit)') }}</span>
                        </div>
                    </div>
                    {{-- Filter periode --}}
                    <div class="chart-filter" data-chart="membaca">
                        <button type="button" class="chart-filter-btn active" data-periode="minggu">{{ __('Minggu') }}</button>
                        <button type="button" class="chart-filter-btn" data-periode="bulan">{{ __('Bulan') }}</button>
                        <button type="button" class="chart-filter-btn" data-periode="tahun">{{ __('Tahun') }}</button>
                    </div>
                </div>
            </div>

            {{-- Grafik Garis ApexCharts --}}
            <div id="chartMembaca" class="chart-apex-wrapper"></div>

            {{-- Kotak info di bawah grafik --}}
            <div class="chart-info-box">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                <p class="chart-info-text" id="infoMembaca"></p>
                <a href="#detail-log" class="chart-info-link" data-log="membaca">{{ __('DETAIL LOG ANALITIK →') }}</a>
            </div>

        </div>
        {{-- /kartu grafik waktu membaca --}}

        </div>
        {{-- /chart-row --}}

        {{-- ----- KARTU DISTRIBUSI GENRE ----- --}}
        <div class="card genre-card">
            <div class="genre-card-header">
                <div>
                    <p class="genre-section-label">{{ __('Genre Paling Banyak Dibaca') }}</p>
                    <h2 class="genre-card-title">{{ __('Genre Terpopuler') }}</h2>
                </div>
                <span class="genre-period">{{ __('Bulan Ini') }}</span>
            </div>

            {{-- Bar segmen horizontal --}}
            <div class="genre-bar">
                @foreach ($genres as $genre)
                    <div class="genre-bar-segment" style="width: {{ $genre['pct'] }}%; background: {{ $genre['color'] }};"></div>
                @endforeach
            </div>

            {{-- Daftar genre --}}
            <div class="genre-list">
                @foreach ($genres as $genre)
                    <div class="genre-item">
                        <span class="genre-dot" style="background: {{ $genre['color'] }};"></span>
                        <div class="genre-item-info">
                            <p class="genre-item-name">{{ __($genre['name']) }}</p>
                            <p class="genre-item-meta">{{ $genre['count'] }} {{ __('judul') }}</p>
                        </div>
                        <span class="genre-item-pct">{{ $genre['pct'] }}%</span>
                    </div>
                @endforeach
            </div>
        </div>
        {{-- /kartu genre --}}

       </div>
    {{-- /mid-right --}}

</div>
{{-- /mid-grid --}}

@endsection

@push('modals')
{{-- =============================================
     POP-UP DETAIL LOG ANALITIK
     Muncul hanya saat tombol "DETAIL LOG ANALITIK" ditekan
     ============================================= --}}
<div class="log-modal" id="detail-log" hidden>
    <div class="log-modal-backdrop" data-tutup-log></div>

    <div class="log-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="logJudul">

            {{-- Tombol tutup --}}
            <button type="button" class="log-close" data-tutup-log aria-label="{{ __('Tutup detail log') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>

            {{-- Header --}}
            <div class="log-header">
                <div class="log-header-left">
                    <p class="chart-section-label">{{ __('Detail Log Analitik') }}</p>
                    <h2 class="chart-card-title" id="logJudul">{{ __('Riwayat Pengguna') }}</h2>
                    <p class="log-periode-text" id="logPeriodeText"></p>
                </div>
                <div class="log-header-right">
                    {{-- Filter periode --}}
                    <div class="chart-filter" id="logPeriode">
                        <button type="button" class="chart-filter-btn active" data-periode="minggu">{{ __('Minggu') }}</button>
                        <button type="button" class="chart-filter-btn" data-periode="bulan">{{ __('Bulan') }}</button>
                        <button type="button" class="chart-filter-btn" data-periode="tahun">{{ __('Tahun') }}</button>
                    </div>
                </div>
            </div>

            {{-- Ringkasan angka (diisi JavaScript) --}}
            <div class="log-summary" id="logSummary"></div>

            {{-- Pencarian, filter status, ekspor --}}
            <div class="log-toolbar">
                <label class="log-search">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                    <input type="search" class="log-input" id="logCari" placeholder="{{ __('Cari…') }}" aria-label="{{ __('Cari data log') }}">
                </label>
                <select class="log-select" id="logStatus" aria-label="{{ __('Filter status') }}"></select>
                <button type="button" class="log-btn" id="logEkspor">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    {{ __('Ekspor CSV') }}
                </button>
            </div>

            {{-- Tabel log --}}
            <div class="log-table-wrap">
                <table class="log-table">
                    <colgroup id="logCols"></colgroup>
                    <thead id="logHead"></thead>
                    <tbody id="logBody"></tbody>
                </table>
            </div>

            {{-- Info jumlah & halaman --}}
            <div class="log-footer">
                <span id="logInfo"></span>
                <div class="log-pages" id="logPages"></div>
            </div>

    </div>
</div>
{{-- /pop-up detail log --}}
@endpush

@push('scripts')
{{-- Library ApexCharts via CDN jsdelivr --}}
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const statistik = @json($statistik);

        @php
            $langDashboard = [
                'locale'            => app()->getLocale() === 'en' ? 'en-US' : 'id-ID',
                'minggu'            => __('minggu ini'),
                'bulan'             => __('bulan ini'),
                'tahun'             => __('tahun ini'),
                'pengguna_aktif'    => __('Pengguna Aktif'),
                'satuan_pengguna'   => __('pengguna aktif'),
                'total_buku'        => __('Total Buku'),
                'satuan_buku'       => __('judul buku'),
                'waktu_membaca'     => __('Waktu Membaca'),
                'satuan_membaca'    => __('menit'),
                'bertambah'         => __('bertambah'),
                'berkurang'         => __('berkurang'),
                'total_saat_ini'    => __('Total saat ini'),
                'dalam'             => __('dalam'),
                'riwayat_pengguna'  => __('Riwayat Pengguna'),
                'riwayat_buku'      => __('Riwayat Buku'),
                'riwayat_membaca'   => __('Riwayat Waktu Membaca'),
                'cari_pengguna'     => __('Cari nama atau username…'),
                'cari_buku'         => __('Cari judul, penulis, atau pengaju…'),
                'cari_membaca'      => __('Cari nama atau username pembaca…'),
                'semua_status'      => __('Semua status'),
                'periode'           => __('Periode'),
                'kosong'            => __('Tidak ada data pada periode atau filter ini.'),
                'menampilkan'       => __('Menampilkan'),
                'dari'              => __('dari'),
                'data'              => __('data'),
                'sebelumnya'        => __('Sebelumnya'),
                'berikutnya'        => __('Berikutnya'),
                'kol_pengguna'      => __('Pengguna'),
                'kol_daftar'        => __('Tanggal Daftar'),
                'kol_aktif'         => __('Aktif Terakhir'),
                'kol_status'        => __('Status'),
                'kol_judul'         => __('Judul Buku'),
                'kol_genre'         => __('Genre'),
                'kol_pengaju'       => __('Pengaju'),
                'kol_masuk'         => __('Tanggal Masuk'),
                'kol_durasi'        => __('Durasi'),
                'kol_mulai'         => __('Waktu Mulai'),
                'kol_selesai'       => __('Waktu Selesai'),
                'ring_pendaftar'    => __('Pendaftar Baru'),
                'cat_terdaftar'     => __('akun terdaftar'),
                'ring_total_aktif'  => __('Total Pengguna Aktif'),
                'cat_platform'      => __('seluruh platform'),
                'ring_nonaktif'     => __('Nonaktif'),
                'cat_nonaktif'      => __('tidak aktif > 30 hari'),
                'ring_dibanned'     => __('Dibanned'),
                'cat_dibanned'      => __('akun diblokir'),
                'ring_semua_buku'   => __('Total Semua Buku'),
                'ring_disetujui'    => __('Disetujui'),
                'cat_katalog'       => __('masuk katalog'),
                'ring_menunggu'     => __('Menunggu Validasi'),
                'cat_periksa'       => __('belum diperiksa'),
                'ring_ditolak'      => __('Ditolak'),
                'cat_kurasi'        => __('tidak lolos kurasi'),
                'ring_total_menit'  => __('Total Waktu (Periode)'),
                'cat_menit_periode' => __('akumulasi menit baca'),
                'ring_sesi_baca'    => __('Jumlah Sesi Baca'),
                'cat_sesi_tercatat' => __('sesi timer tercatat'),
                'ring_rata_sesi'    => __('Rata-rata per Sesi'),
                'cat_menit_sesi'    => __('menit per sesi'),
                'ring_semua_menit'  => __('Total Seluruh Waktu'),
                'cat_semua_waktu'   => __('menit sepanjang waktu'),
                'status_map'        => [
                    'aktif'       => __('Aktif'),
                    'nonaktif'    => __('Nonaktif'),
                    'dibanned'    => __('Dibanned'),
                    'disetujui'   => __('Disetujui'),
                    'menunggu'    => __('Menunggu'),
                    'ditolak'     => __('Ditolak'),
                    'selesai'     => __('Selesai'),
                    'berlangsung' => __('Berlangsung'),
                ],
            ];
        @endphp
        const L = @json($langDashboard);

        const formatAngka = (val) => (val === null || val === undefined)
            ? '-'
            : new Intl.NumberFormat(L.locale).format(Math.round(val));

        const teksPeriode = { minggu: L.minggu, bulan: L.bulan, tahun: L.tahun };

        // Pengaturan tiap grafik
        const daftarGrafik = {
            pengguna: { selector: '#chartPengguna', info: '#infoPengguna', nama: L.pengguna_aktif, satuan: L.satuan_pengguna, warna: '#111827' },
            buku:     { selector: '#chartBuku',     info: '#infoBuku',     nama: L.total_buku,     satuan: L.satuan_buku,     warna: '#9CA3AF' },
            membaca:  { selector: '#chartMembaca',  info: '#infoMembaca',  nama: L.waktu_membaca,  satuan: L.satuan_membaca,  warna: '#111827' },
        };

        // Isi kotak info: total terakhir + perubahan dalam periode
        function perbaruiInfo(kunci, periode) {
            const cfg  = daftarGrafik[kunci];
            const el   = document.querySelector(cfg.info);
            const data = (statistik[kunci] && statistik[kunci][periode] && statistik[kunci][periode].data || []).filter(v => v !== null);
            if (!el || data.length === 0) return;

            const total   = data[data.length - 1];
            const selisih = total - data[0];
            const arah    = selisih >= 0 ? L.bertambah : L.berkurang;

            el.innerHTML = L.total_saat_ini + ' <strong>' + formatAngka(total) + ' ' + cfg.satuan + '</strong>, '
                + arah + ' <strong>' + formatAngka(Math.abs(selisih)) + '</strong> ' + L.dalam + ' ' + teksPeriode[periode] + '.';
        }

        // Membuat satu grafik garis
        function buatGrafik(kunci) {
            const cfg = daftarGrafik[kunci];
            const chartElement = document.querySelector(cfg.selector);
            if (!chartElement || !statistik[kunci]) return null;

            const awal = statistik[kunci].minggu;

            const options = {
                chart: {
                    type: 'line',
                    height: 260,
                    fontFamily: 'Inter, system-ui, sans-serif',
                    toolbar: { show: false },
                    animations: {
                        enabled: true,
                        easing: 'easeinout',
                        speed: 900,
                        animateGradually: { enabled: true, delay: 150 },
                        dynamicAnimation: { enabled: true, speed: 450 }
                    },
                    zoom: { enabled: false },
                    redrawOnParentResize: true,
                    redrawOnWindowResize: true
                },
                responsive: [
                    {
                        breakpoint: 640,
                        options: {
                            chart: { height: 220 },
                            markers: { size: 3 },
                            xaxis: {
                                labels: {
                                    rotate: -45,
                                    hideOverlappingLabels: true
                                }
                            }
                        }
                    }
                ],
                series: [{ name: cfg.nama, data: awal.data }],
                xaxis: {
                    categories: awal.labels,
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                    labels: {
                        style: {
                            colors: '#9CA3AF',
                            fontSize: '11px',
                            fontFamily: 'Inter, system-ui, sans-serif'
                        }
                    }
                },
                yaxis: {
                    min: 0,
                    forceNiceScale: true,
                    tickAmount: 5,
                    labels: {
                        style: {
                            colors: '#9CA3AF',
                            fontSize: '11px',
                            fontFamily: 'Inter, system-ui, sans-serif'
                        },
                        formatter: formatAngka
                    }
                },
                colors: [cfg.warna],
                stroke: { curve: 'smooth', width: 2.5 },
                markers: {
                    size: 4,
                    colors: [cfg.warna],
                    strokeColors: '#FFFFFF',
                    strokeWidth: 2,
                    hover: { size: 6 }
                },
                dataLabels: { enabled: false },
                grid: {
                    borderColor: '#E5E7EB',
                    strokeDashArray: 4,
                    padding: { top: 0, right: 8, bottom: 0, left: 8 }
                },
                legend: { show: false },
                tooltip: {
                    theme: 'light',
                    x: { show: true },
                    y: { formatter: formatAngka },
                    style: {
                        fontSize: '12px',
                        fontFamily: 'Inter, system-ui, sans-serif'
                    }
                }
            };

            const chart = new ApexCharts(chartElement, options);
            chart.render();
            perbaruiInfo(kunci, 'minggu');
            return chart;
        }

        const chartAktif = {
            pengguna: buatGrafik('pengguna'),
            buku:     buatGrafik('buku'),
            membaca:  buatGrafik('membaca'),
        };

        // Klik filter Minggu / Bulan / Tahun
        document.querySelectorAll('.chart-filter').forEach(function (grup) {
            const kunci = grup.dataset.chart;
            if (!kunci) return;

            grup.querySelectorAll('.chart-filter-btn').forEach(function (tombol) {
                tombol.addEventListener('click', function () {
                    const periode = tombol.dataset.periode;
                    const sumber  = statistik[kunci] && statistik[kunci][periode];
                    if (!chartAktif[kunci] || !sumber) return;

                    grup.querySelectorAll('.chart-filter-btn').forEach(b => b.classList.remove('active'));
                    tombol.classList.add('active');

                    chartAktif[kunci].updateOptions({
                        xaxis: { categories: sumber.labels },
                        series: [{ name: daftarGrafik[kunci].nama, data: sumber.data }]
                    });

                    perbaruiInfo(kunci, periode);
                });
            });
        });

        /* =============================================
           DETAIL LOG ANALITIK
           ============================================= */
        const logData = {
            pengguna: @json(array_values($logPengguna)),
            buku:     @json(array_values($logBuku)),
            membaca:  @json(array_values($logMembaca)),
        };
        const tanggalAcuan = new Date(@json($tanggalAcuan) + 'T00:00:00');
        const PER_HALAMAN = 8;

        const logState = { tab: 'pengguna', periode: 'minggu', cari: '', status: 'semua', halaman: 1 };

        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        const keTanggal = (s) => new Date(String(s).replace(' ', 'T') + (String(s).length <= 10 ? 'T00:00:00' : ''));
        const fmtTanggal = (s) => keTanggal(s).toLocaleDateString(L.locale, { day: 'numeric', month: 'short', year: 'numeric' });
        const fmtWaktu = (s) => {
            const d = keTanggal(s);
            return d.toLocaleDateString(L.locale, { day: 'numeric', month: 'short' }) + ', '
                + d.toLocaleTimeString(L.locale, { hour: '2-digit', minute: '2-digit' });
        };
        const labelStatus = (s) => L.status_map[s] || (s.charAt(0).toUpperCase() + s.slice(1));
        const badge = (status) => '<span class="log-badge ' + esc(status) + '">' + esc(labelStatus(status)) + '</span>';

        const logConfig = {
            pengguna: {
                judul: L.riwayat_pengguna,
                kolomTanggal: 'daftar',
                placeholder: L.cari_pengguna,
                status: ['aktif', 'nonaktif', 'dibanned'],
                lebar: ['34%', '22%', '26%', '18%'],
                kolom: [
                    { label: L.kol_pengguna, isi: r => '<div class="log-main" title="' + esc(r.nama) + '">' + esc(r.nama) + '</div><div class="log-sub" title="@' + esc(r.username) + '">@' + esc(r.username) + '</div>' },
                    { label: L.kol_daftar,   isi: r => fmtTanggal(r.daftar) },
                    { label: L.kol_aktif,    isi: r => fmtWaktu(r.login) },
                    { label: L.kol_status,   isi: r => badge(r.status) },
                ],
                cari: r => (r.nama + ' ' + r.username).toLowerCase(),
                csv: { header: [L.kol_pengguna, 'Username', L.kol_daftar, L.kol_aktif, L.kol_status], baris: r => [r.nama, r.username, r.daftar, r.login, labelStatus(r.status)] },
                ringkasan: (rows) => [
                    { label: L.ring_pendaftar,   nilai: rows.length, catatan: L.cat_terdaftar },
                    { label: L.ring_total_aktif, nilai: logData.pengguna.filter(r => r.status === 'aktif').length, catatan: L.cat_platform },
                    { label: L.ring_nonaktif,    nilai: logData.pengguna.filter(r => r.status === 'nonaktif').length, catatan: L.cat_nonaktif },
                    { label: L.ring_dibanned,    nilai: logData.pengguna.filter(r => r.status === 'dibanned').length, catatan: L.cat_dibanned },
                ],
            },
            buku: {
                judul: L.riwayat_buku,
                kolomTanggal: 'tanggal',
                placeholder: L.cari_buku,
                status: ['disetujui', 'menunggu', 'ditolak'],
                lebar: ['32%', '23%', '17%', '15%', '13%'],
                kolom: [
                    { label: L.kol_judul,   isi: r => '<div class="log-main" title="' + esc(r.judul) + '">' + esc(r.judul) + '</div><div class="log-sub" title="' + esc(r.penulis) + '">' + esc(r.penulis) + '</div>' },
                    { label: L.kol_genre,   isi: r => '<span title="' + esc(r.genre) + '">' + esc(r.genre) + '</span>' },
                    { label: L.kol_pengaju, isi: r => '@' + esc(r.pengaju) },
                    { label: L.kol_masuk,   isi: r => fmtTanggal(r.tanggal) },
                    { label: L.kol_status,  isi: r => badge(r.status) },
                ],
                cari: r => (r.judul + ' ' + r.penulis + ' ' + r.pengaju).toLowerCase(),
                csv: { header: [L.kol_judul, 'Author', L.kol_genre, L.kol_pengaju, L.kol_masuk, L.kol_status], baris: r => [r.judul, r.penulis, r.genre, r.pengaju, r.tanggal, labelStatus(r.status)] },
                ringkasan: (rows) => [
                    { label: L.ring_semua_buku, nilai: logData.buku.length, catatan: L.cat_platform },
                    { label: L.ring_disetujui,  nilai: rows.filter(r => r.status === 'disetujui').length, catatan: L.cat_katalog },
                    { label: L.ring_menunggu,   nilai: rows.filter(r => r.status === 'menunggu').length, catatan: L.cat_periksa },
                    { label: L.ring_ditolak,    nilai: rows.filter(r => r.status === 'ditolak').length, catatan: L.cat_kurasi },
                ],
            },
            membaca: {
                judul: L.riwayat_membaca,
                kolomTanggal: 'mulai',
                placeholder: L.cari_membaca,
                status: ['selesai', 'berlangsung'],
                lebar: ['30%', '16%', '20%', '20%', '14%'],
                kolom: [
                    { label: L.kol_pengguna, isi: r => '<div class="log-main" title="' + esc(r.nama) + '">' + esc(r.nama) + '</div><div class="log-sub" title="@' + esc(r.username) + '">@' + esc(r.username) + '</div>' },
                    { label: L.kol_durasi,   isi: r => '<strong>' + formatAngka(r.durasi) + ' ' + esc(L.satuan_membaca) + '</strong>' },
                    { label: L.kol_mulai,    isi: r => fmtWaktu(r.mulai) },
                    { label: L.kol_selesai,  isi: r => r.selesai === '-' ? '-' : fmtWaktu(r.selesai) },
                    { label: L.kol_status,   isi: r => badge(r.status) },
                ],
                cari: r => (r.nama + ' ' + r.username).toLowerCase(),
                csv: { header: [L.kol_pengguna, 'Username', L.kol_durasi, L.kol_mulai, L.kol_selesai, L.kol_status], baris: r => [r.nama, r.username, r.durasi + ' ' + L.satuan_membaca, r.mulai, r.selesai, labelStatus(r.status)] },
                ringkasan: (rows) => {
                    const totalPeriode = rows.reduce((acc, r) => acc + (Number(r.durasi) || 0), 0);
                    const totalSemua   = logData.membaca.reduce((acc, r) => acc + (Number(r.durasi) || 0), 0);
                    const rataRata     = rows.length ? Math.round(totalPeriode / rows.length) : 0;
                    return [
                        { label: L.ring_total_menit, nilai: totalPeriode, catatan: L.cat_menit_periode },
                        { label: L.ring_sesi_baca,   nilai: rows.length,  catatan: L.cat_sesi_tercatat },
                        { label: L.ring_rata_sesi,   nilai: rataRata,     catatan: L.cat_menit_sesi },
                        { label: L.ring_semua_menit, nilai: totalSemua,   catatan: L.cat_semua_waktu },
                    ];
                },
            },
        };

        function rentangPeriode(periode) {
            const a = new Date(tanggalAcuan);
            let mulai, akhir;
            if (periode === 'minggu') {
                const geser = (a.getDay() + 6) % 7;
                mulai = new Date(a.getFullYear(), a.getMonth(), a.getDate() - geser);
                akhir = new Date(mulai.getFullYear(), mulai.getMonth(), mulai.getDate() + 6, 23, 59, 59);
            } else if (periode === 'bulan') {
                mulai = new Date(a.getFullYear(), a.getMonth(), 1);
                akhir = new Date(a.getFullYear(), a.getMonth() + 1, 0, 23, 59, 59);
            } else {
                mulai = new Date(a.getFullYear(), 0, 1);
                akhir = new Date(a.getFullYear(), 11, 31, 23, 59, 59);
            }
            return { mulai, akhir };
        }

        function teksRentang(periode) {
            const { mulai, akhir } = rentangPeriode(periode);
            const f = (d) => d.toLocaleDateString(L.locale, { day: 'numeric', month: 'long', year: 'numeric' });
            return L.periode + ' ' + f(mulai) + ' – ' + f(akhir);
        }

        function dataPeriode() {
            const cfg = logConfig[logState.tab];
            const { mulai, akhir } = rentangPeriode(logState.periode);
            return logData[logState.tab]
                .filter(r => { const d = keTanggal(r[cfg.kolomTanggal]); return d >= mulai && d <= akhir; })
                .sort((x, y) => keTanggal(y[cfg.kolomTanggal]) - keTanggal(x[cfg.kolomTanggal]));
        }

        function dataTersaring() {
            const cfg = logConfig[logState.tab];
            const kata = logState.cari.trim().toLowerCase();
            return dataPeriode().filter(r =>
                (logState.status === 'semua' || r.status === logState.status) &&
                (!kata || cfg.cari(r).includes(kata))
            );
        }

        function isiStatusSelect() {
            const cfg = logConfig[logState.tab];
            const sel = document.getElementById('logStatus');
            sel.innerHTML = '<option value="semua">' + esc(L.semua_status) + '</option>'
                + cfg.status.map(s => '<option value="' + s + '">' + esc(labelStatus(s)) + '</option>').join('');
            sel.value = logState.status;
            document.getElementById('logCari').placeholder = cfg.placeholder;
        }

        function aktifkanTombol(grupId, attr, nilai) {
            document.querySelectorAll('#' + grupId + ' .chart-filter-btn').forEach(b => {
                b.classList.toggle('active', b.dataset[attr] === nilai);
            });
        }

        function renderLog() {
            const cfg = logConfig[logState.tab];

            document.getElementById('logPeriodeText').textContent = teksRentang(logState.periode);

            document.getElementById('logSummary').innerHTML = cfg.ringkasan(dataPeriode()).map(s =>
                '<div class="log-summary-item">'
                + '<p class="log-summary-label">' + esc(s.label) + '</p>'
                + '<p class="log-summary-value">' + formatAngka(s.nilai) + '</p>'
                + '<p class="log-summary-note">' + esc(s.catatan) + '</p>'
                + '</div>'
            ).join('');

            document.getElementById('logCols').innerHTML =
                cfg.lebar.map(w => '<col style="width:' + w + '">').join('');

            document.getElementById('logHead').innerHTML =
                '<tr>' + cfg.kolom.map(k => '<th>' + esc(k.label) + '</th>').join('') + '</tr>';

            const rows = dataTersaring();
            const totalHalaman = Math.max(1, Math.ceil(rows.length / PER_HALAMAN));
            logState.halaman = Math.min(logState.halaman, totalHalaman);
            const awal = (logState.halaman - 1) * PER_HALAMAN;
            const tampil = rows.slice(awal, awal + PER_HALAMAN);

            let isiTabel = tampil.length
                ? tampil.map(r => '<tr>' + cfg.kolom.map(k => '<td data-label="' + esc(k.label) + '"><div class="log-cell">' + k.isi(r) + '</div></td>').join('') + '</tr>').join('')
                : '<tr><td class="log-empty" colspan="' + cfg.kolom.length + '">' + esc(L.kosong) + '</td></tr>';

            const sisa = PER_HALAMAN - Math.max(tampil.length, 1);
            const barisKosong = '<tr class="log-filler" aria-hidden="true">'
                + '<td><div class="log-cell"><div class="log-main">&nbsp;</div><div class="log-sub">&nbsp;</div></div></td>'
                + '<td></td>'.repeat(cfg.kolom.length - 1)
                + '</tr>';
            isiTabel += barisKosong.repeat(Math.max(0, sisa));

            document.getElementById('logBody').innerHTML = isiTabel;

            document.getElementById('logInfo').textContent = rows.length
                ? L.menampilkan + ' ' + (awal + 1) + '–' + (awal + tampil.length) + ' ' + L.dari + ' ' + rows.length + ' ' + L.data
                : '0 ' + L.data;

            let tombol = '<button type="button" class="log-page-btn" data-halaman="' + (logState.halaman - 1) + '" ' + (logState.halaman === 1 ? 'disabled' : '') + ' aria-label="' + esc(L.sebelumnya) + '">&lsaquo;</button>';
            for (let i = 1; i <= totalHalaman; i++) {
                tombol += '<button type="button" class="log-page-btn ' + (i === logState.halaman ? 'active' : '') + '" data-halaman="' + i + '">' + i + '</button>';
            }
            tombol += '<button type="button" class="log-page-btn" data-halaman="' + (logState.halaman + 1) + '" ' + (logState.halaman === totalHalaman ? 'disabled' : '') + ' aria-label="' + esc(L.berikutnya) + '">&rsaquo;</button>';
            document.getElementById('logPages').innerHTML = tombol;
        }

        function gantiTab(tab) {
            logState.tab = tab;
            logState.status = 'semua';
            logState.cari = '';
            logState.halaman = 1;
            document.getElementById('logCari').value = '';
            document.getElementById('logJudul').textContent = logConfig[tab].judul;
            isiStatusSelect();
            renderLog();
        }

        function gantiPeriode(periode) {
            logState.periode = periode;
            logState.halaman = 1;
            aktifkanTombol('logPeriode', 'periode', periode);
            renderLog();
        }

        let pemicuLog = null;
        function bukaLog(pemicu) {
            const modal = document.getElementById('detail-log');
            pemicuLog = pemicu || null;
            modal.hidden = false;
            document.body.classList.add('log-terbuka');
            modal.querySelector('.log-modal-dialog').scrollTop = 0;
            modal.querySelector('.log-close').focus();
        }
        function tutupLog() {
            document.getElementById('detail-log').hidden = true;
            document.body.classList.remove('log-terbuka');
            if (pemicuLog) pemicuLog.focus();
        }

        if (document.getElementById('detail-log')) {
            document.querySelectorAll('#logPeriode .chart-filter-btn').forEach(b =>
                b.addEventListener('click', () => gantiPeriode(b.dataset.periode)));

            document.getElementById('logCari').addEventListener('input', (e) => {
                logState.cari = e.target.value;
                logState.halaman = 1;
                renderLog();
            });

            document.getElementById('logStatus').addEventListener('change', (e) => {
                logState.status = e.target.value;
                logState.halaman = 1;
                renderLog();
            });

            document.getElementById('logPages').addEventListener('click', (e) => {
                const b = e.target.closest('.log-page-btn');
                if (!b || b.disabled) return;
                logState.halaman = parseInt(b.dataset.halaman, 10);
                renderLog();
            });

            document.getElementById('logEkspor').addEventListener('click', () => {
                const cfg = logConfig[logState.tab];
                const sel = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
                const isi = [cfg.csv.header, ...dataTersaring().map(cfg.csv.baris)]
                    .map(baris => baris.map(sel).join(','))
                    .join('\r\n');
                const blob = new Blob(['\uFEFF' + isi], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'log-' + logState.tab + '-' + logState.periode + '.csv';
                document.body.appendChild(a);
                a.click();
                a.remove();
                URL.revokeObjectURL(url);
            });

            document.querySelectorAll('.chart-info-link[data-log]').forEach(link => {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    const tab = link.dataset.log;
                    const aktif = document.querySelector('.chart-filter[data-chart="' + tab + '"] .chart-filter-btn.active');
                    gantiTab(tab);
                    gantiPeriode(aktif ? aktif.dataset.periode : 'minggu');
                    bukaLog(link);
                });
            });

            document.querySelectorAll('[data-tutup-log]').forEach(el =>
                el.addEventListener('click', tutupLog));

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !document.getElementById('detail-log').hidden) tutupLog();
            });

            isiStatusSelect();
            renderLog();
        }
    });
</script>
@endpush
