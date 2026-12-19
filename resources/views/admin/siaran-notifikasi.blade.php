{{-- resources/views/admin/siaran-notifikasi.blade.php
     Halaman Kelola Notifikasi (Siaran Notifikasi) Admin TaleMark
--}}
@extends('layouts.admin')

@section('title', __('Kelola Notifikasi'))

{{-- CSS khusus halaman siaran notifikasi --}}
@section('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-siaran-notifikasi.css') }}?v={{ file_exists(public_path('css/admin-siaran-notifikasi.css')) ? filemtime(public_path('css/admin-siaran-notifikasi.css')) : time() }}">
    <style>
        /* Toast IMK: tengah bawah layar, warna semantik hijau/merah, ikon & tombol tutup */
        .imk-toast {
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
        .imk-toast.tampil {
            opacity: 1;
            transform: translate(-50%, 0);
            pointer-events: auto;
        }
        .imk-toast.imk-toast-sukses {
            border-color: #16A34A;
            background: #F0FDF4;
            color: #14532D;
        }
        .imk-toast.imk-toast-sukses .imk-toast-icon {
            background: #16A34A;
            color: #FFFFFF;
        }
        .imk-toast.imk-toast-gagal {
            border-color: #DC2626;
            background: #FEF2F2;
            color: #7F1D1D;
        }
        .imk-toast.imk-toast-gagal .imk-toast-icon {
            background: #DC2626;
            color: #FFFFFF;
        }
        .imk-toast-icon {
            flex-shrink: 0;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .imk-toast-body { flex: 1; min-width: 0; }
        .imk-toast-title { display: block; font-size: 13px; font-weight: 700; margin-bottom: 1px; }
        .imk-toast-msg { display: block; font-size: 13px; font-weight: 500; }
        .imk-toast-close {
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
        .imk-toast-close:hover { opacity: 1; background: rgba(0, 0, 0, .06); }
        .btn-cancel-edit {
            height: 44px;
            padding: 0 18px;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            background: #FFFFFF;
            color: #374151;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-right: 8px;
        }
        .btn-cancel-edit:hover { background: #F3F4F6; }
    </style>
@endsection

@section('content')

{{-- =============================================
     HEADER HALAMAN
     ============================================= --}}
<div class="notification-header">
    <h1 class="notification-title">{{ __('Kelola Notifikasi') }}</h1>
    <p class="notification-subtitle">{{ __('Kirim pengumuman langsung ke pembaca TaleMark.') }}</p>
</div>

{{-- =============================================
     GRID DUA KOLOM: Form (kiri) + Riwayat (kanan)
     ============================================= --}}
<div class="notification-layout-grid">

    {{-- =============================================
         KOLOM KIRI: KARTU FORM NOTIFIKASI
         ============================================= --}}
    <div class="notif-card">

        {{-- Header kartu: Kotak ikon + Judul --}}
        <div class="notif-card-header">
            <div class="notif-card-icon" aria-hidden="true">
                <svg viewBox="0 0 27 24" fill="currentColor"><rect x="0" y="0" width="17" height="3" rx="0.5"/><rect x="0" y="6" width="17" height="3" rx="0.5"/><rect x="0" y="12" width="11" height="3" rx="0.5"/><path d="M13.5 24V20.75L23.15 11.1Q23.75 10.5 24.35 11.1L26.4 13.15Q27 13.75 26.4 14.35L16.75 24Z"/><path d="M16.4 21.2L20.4 17.2" stroke="#fff" stroke-width="1.9" stroke-linecap="round" fill="none"/></svg>
            </div>
            <h2 class="notif-card-title" id="formCardTitle">{{ __('Form Pembuatan Notifikasi') }}</h2>
        </div>

        {{-- Form input notifikasi --}}
        <form id="formSiaranNotifikasi" method="POST" action="{{ route('admin.siaran-notifikasi.store') }}" data-store-action="{{ route('admin.siaran-notifikasi.store') }}" novalidate>
            @csrf

            {{-- Field 1: Judul Notifikasi --}}
            <div class="form-field">
                <div class="field-label-row">
                    <label for="judul" class="field-label">{{ __('Judul Notifikasi') }}</label>
                    <span id="counterJudul" class="field-hint">{{ __('Maks. 60 Karakter') }}</span>
                </div>
                <input
                    type="text"
                    id="judul"
                    name="judul"
                    class="form-input"
                    value="{{ old('judul') }}"
                    placeholder="{{ __('Hari Buku Nasional: Buka Lembaran Baru Hari Ini') }}"
                    maxlength="60"
                    autocomplete="off"
                >
                <span class="field-error" id="errorJudul" aria-live="polite"></span>
            </div>

            {{-- Field 2: Isi Pesan Editorial --}}
            <div class="form-field">
                <div class="field-label-row">
                    <label for="isi_pesan" class="field-label">{{ __('Isi Pesan Editorial') }}</label>
                    <span class="field-hint">{{ __('Format Kutipan Tersedia') }}</span>
                </div>
                <textarea
                    id="isi_pesan"
                    name="isi_pesan"
                    class="form-textarea"
                    rows="6"
                    placeholder="{{ __('Hari ini adalah Hari Membaca Nasional! Luangkan 25 menit sesi hening di pojok favoritmu dan catat progres buku terbaru.') }}"
                >{{ old('isi_pesan') }}</textarea>
                <span class="field-error" id="errorIsiPesan" aria-live="polite"></span>
            </div>

            {{-- Field 3: Jadwal Pengiriman --}}
            <div class="form-field">
                <div class="field-label-row">
                    <label for="jadwal" class="field-label">{{ __('Jadwal Pengiriman') }}</label>
                </div>
                <div class="select-wrapper">
                    <select id="jadwal" name="jadwal" class="form-select">
                        <option value="sekarang" {{ old('jadwal', 'sekarang') === 'sekarang' ? 'selected' : '' }}>{{ __('Kirim Sekarang (Segera)') }}</option>
                        <option value="jadwalkan" {{ old('jadwal') === 'jadwalkan' ? 'selected' : '' }}>{{ __('Jadwalkan Pengiriman') }}</option>
                    </select>
                    {{-- Ikon jam --}}
                    <span class="select-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </span>
                </div>
                <span class="field-error" id="errorJadwal" aria-live="polite"></span>
            </div>

            {{-- Field Tambahan: Tanggal & Waktu (muncul jika mode jadwal dipilih) --}}
            <div id="scheduleFields" class="schedule-fields" style="{{ old('jadwal') === 'jadwalkan' ? 'display: block;' : 'display: none;' }}">
                <div class="schedule-grid">
                    <div class="form-field">
                        <label for="tanggal" class="field-label">{{ __('Tanggal Pengiriman') }}</label>
                        <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal') }}" class="form-input">
                        <span class="field-error" id="errorTanggal" aria-live="polite"></span>
                    </div>
                    <div class="form-field">
                        <label for="jam" class="field-label">{{ __('Waktu Pengiriman') }}</label>
                        <input type="time" id="jam" name="jam" value="{{ old('jam') }}" class="form-input">
                        <span class="field-error" id="errorJam" aria-live="polite"></span>
                    </div>
                </div>
                <span class="field-error" id="errorWaktu" aria-live="polite"></span>
            </div>

            {{-- Tombol Aksi di Kanan Bawah --}}
            <div class="form-actions">
                <button type="button" id="btnCancelEdit" class="btn-cancel-edit" style="display: none;">{{ __('Batal Edit') }}</button>
                <button type="submit" id="btnSubmit" class="btn-send">
                    <svg viewBox="0 0 24 20.3" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M0 0L24 10L0 20.3ZM2.8 4L17.5 10L2.8 16ZM2.8 8.3L10.5 10L2.8 12Z"/></svg>
                    <span id="btnSubmitText">{{ __('Kirim Notifikasi Sekarang') }}</span>
                </button>
            </div>

        </form>

    </div>

    {{-- =============================================
         KOLOM KANAN: PANEL RIWAYAT SIARAN
         ============================================= --}}
    <aside class="broadcast-history-panel" aria-label="{{ __('Riwayat Siaran') }}">

        {{-- Header Panel --}}
        <div class="broadcast-history-header">
            <p class="history-panel-label">{{ __('ARSIP Notifikasi') }}</p>
            <h2 class="history-panel-title">{{ __('Riwayat Notifikasi') }}</h2>
        </div>

        {{-- Tab Filter Pill --}}
        <div class="history-tab-group" role="tablist" aria-label="{{ __('Filter riwayat siaran') }}">
            <button type="button" class="history-tab-btn active" data-filter="semua">{{ __('Semua') }}</button>
            <button type="button" class="history-tab-btn" data-filter="terkirim">{{ __('Terkirim') }}</button>
            <button type="button" class="history-tab-btn" data-filter="terjadwal">{{ __('Terjadwal') }}</button>
        </div>

        {{-- Daftar Item Riwayat (Scroll di dalam panel) --}}
        <div class="history-list" id="broadcastHistoryList">
            @forelse ($riwayatSiaran as $item)
                <div class="history-item"
                     data-id="{{ $item['id'] }}"
                     data-status="{{ $item['status'] }}"
                     data-tanggal="{{ $item['tanggal_raw'] ?? '' }}"
                     data-jam="{{ $item['jam_raw'] ?? '' }}">
                    <div class="history-item-top">
                        <span class="history-status-pill pill-{{ $item['status'] }}">
                            {{ __($item['label_status']) }}
                        </span>
                        <span class="history-item-time">{{ $item['waktu'] }}</span>
                    </div>

                    <h3 class="history-item-title">{{ $item['judul'] }}</h3>
                    <p class="history-item-snippet" data-full-content="{{ $item['isi'] }}">{{ $item['isi'] }}</p>

                    @if ($item['status'] === 'terkirim')
                        <div class="history-item-stats">
                            <div class="history-stat">
                                <strong>{{ $item['terjangkau'] }}</strong>
                                <span>{{ __('pembaca terjangkau') }}</span>
                            </div>
                            <div class="history-stat">
                                <strong>{{ $item['dibaca'] }}</strong>
                                <span>{{ __('dibaca') }}</span>
                            </div>
                        </div>
                    @else
                        <p class="history-scheduled-info">
                            {{ $item['jadwal_kirim'] }}
                        </p>
                    @endif

                    <div class="history-item-actions">
                        <button type="button" class="btn-history-action btn-reuse" data-id="{{ $item['id'] }}">
                            {{ __('Edit') }}
                        </button>
                        @if ($item['status'] === 'terjadwal')
                            <button type="button" class="btn-history-action btn-cancel-broadcast" data-id="{{ $item['id'] }}">
                                {{ __('Batalkan') }}
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="history-empty-state" style="display: block;">
                    {{ __('Belum ada riwayat notifikasi di database.') }}
                </div>
            @endforelse

            {{-- Pesan kosong jika tidak ada item pada kategori yang dipilih --}}
            <div class="history-empty-state" id="historyEmptyState" style="display: none;">
                {{ __('Belum ada siaran pada kategori ini.') }}
            </div>
        </div>

    </aside>

</div>

{{-- Kontainer Toast Notifikasi IMK --}}
<div id="imkToast" class="imk-toast" role="status" aria-live="polite"></div>

@endsection

{{-- Script JS khusus halaman siaran notifikasi --}}
@section('scripts')
    @php
        $notifLang = [
            'judul_wajib'      => __('Judul wajib diisi'),
            'isi_wajib'        => __('Isi pesan wajib diisi'),
            'tanggal_wajib'    => __('Tanggal wajib diisi'),
            'jam_wajib'        => __('Jam wajib diisi'),
            'waktu_setelah'    => __('Waktu pengiriman harus setelah waktu sekarang'),
            'toast_periksa'    => __('Periksa kembali kolom formulir yang masih kosong atau tidak valid.'),
            'berhasil'         => __('Berhasil'),
            'gagal'            => __('Gagal'),
            'tutup_notif'      => __('Tutup notifikasi'),
            'form_buat'        => __('Form Pembuatan Notifikasi'),
            'form_edit'        => __('Edit Notifikasi'),
            'btn_kirim'        => __('Kirim Notifikasi Sekarang'),
            'btn_jadwalkan'    => __('Jadwalkan Notifikasi'),
            'btn_simpan'       => __('Simpan Perubahan Notifikasi'),
            'maks_karakter'    => __('Maks. 60 Karakter'),
            'karakter'         => __('Karakter'),
        ];
    @endphp
    <script>
        window.NOTIF_LANG = @json($notifLang);
    </script>
    <script src="{{ asset('js/admin-siaran-notifikasi.js') }}?v={{ file_exists(public_path('js/admin-siaran-notifikasi.js')) ? filemtime(public_path('js/admin-siaran-notifikasi.js')) : time() }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            @if ($errors->any())
                window.showImkNotifToast(@json(__($errors->first())), 'gagal');
            @endif

            @if (session('error'))
                window.showImkNotifToast(@json(__(session('error'))), 'gagal');
            @endif

            @if (session('success'))
                window.showImkNotifToast(@json(__(session('success'))), 'sukses');
            @endif
        });
    </script>
@endsection
