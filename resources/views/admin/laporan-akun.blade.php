{{-- resources/views/admin/laporan-akun.blade.php
     Halaman Laporan Akun & Tinjau Komunitas Admin TaleMark
--}}
@extends('layouts.admin')

@section('title', __('Laporan Akun & Tinjau Komunitas'))

{{-- CSS khusus halaman laporan akun --}}
@section('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-laporan-akun.css') }}?v={{ file_exists(public_path('css/admin-laporan-akun.css')) ? filemtime(public_path('css/admin-laporan-akun.css')) : time() }}">
@endsection

@section('content')

{{-- =============================================
     DUA KARTU PEMILIH (LAPORAN AKUN & LAPORAN POSTINGAN)
     ============================================= --}}
<div class="report-stats-grid" role="tablist" aria-label="{{ __('Pemilih jenis laporan') }}">

    {{-- Kartu Pemilih 1: Laporan Akun (Aktif secara default) --}}
    <button type="button" class="stat-card selector-card is-active" id="tabLaporanAkun" role="tab" aria-selected="true" aria-controls="sectionLaporanAkun" tabindex="0">
        <span class="stat-card-label">{{ __('LAPORAN AKUN') }}</span>
        <span class="stat-card-number">{{ $jumlahLaporanAkun ?? 0 }}</span>
        <h3 class="stat-card-title">{{ __('Laporan Akun Membutuhkan Review') }}</h3>
        <span class="stat-card-more">
            {{ __('Selengkapnya') }}
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
        </span>
    </button>

    {{-- Kartu Pemilih 2: Laporan Postingan --}}
    <button type="button" class="stat-card selector-card" id="tabLaporanPostingan" role="tab" aria-selected="false" aria-controls="sectionLaporanPostingan" tabindex="0">
        <span class="stat-card-label">{{ __('LAPORAN POSTINGAN') }}</span>
        <span class="stat-card-number">{{ $jumlahLaporanPostingan ?? 0 }}</span>
        <h3 class="stat-card-title">{{ __('Laporan Postingan Membutuhkan Review') }}</h3>
        <span class="stat-card-more">
            {{ __('Selengkapnya') }}
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
        </span>
    </button>

</div>


{{-- =============================================
     BARIS FILTER (RATA KIRI, TEPAT DI BAWAH KARTU PEMILIH)
     ============================================= --}}
<div class="report-filter-bar" id="reportFilterBar" style="display: none;">
    <div class="report-filter-controls">
        {{-- Filter kategori laporan AKUN --}}
        <div class="select-btn-wrapper" id="filterKategoriAkun" style="display: none;">
            <svg class="select-btn-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M6 12h12M10 18h4"/></svg>
            <select class="select-btn" id="selectKategoriAkun" aria-label="{{ __('Kategori laporan akun') }}">
                <option value="semua">{{ __('Semua Kategori') }}</option>
                <option value="spam">{{ __('Spam & Promosi') }}</option>
                <option value="sara">{{ __('SARA') }}</option>
                <option value="pelecehan">{{ __('Pelecehan / Perundungan') }}</option>
                <option value="penipuan">{{ __('Penipuan / Phishing') }}</option>
                <option value="akun_palsu">{{ __('Akun Palsu / Bot') }}</option>
                <option value="plagiarisme">{{ __('Plagiarisme / Pembajakan') }}</option>
            </select>
        </div>

        {{-- Filter kategori laporan POSTINGAN --}}
        <div class="select-btn-wrapper" id="filterKategoriPostingan" style="display: none;">
            <svg class="select-btn-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M6 12h12M10 18h4"/></svg>
            <select class="select-btn" id="selectKategoriPostingan" aria-label="{{ __('Kategori laporan postingan') }}">
                <option value="semua">{{ __('Semua Kategori') }}</option>
                <option value="sara">{{ __('SARA') }}</option>
                <option value="ujaran_kebencian">{{ __('Ujaran Kebencian') }}</option>
                <option value="pornografi">{{ __('Pornografi / Konten Dewasa') }}</option>
                <option value="kekerasan">{{ __('Kekerasan / Ancaman') }}</option>
                <option value="judi">{{ __('Judi Online') }}</option>
                <option value="spam">{{ __('Spam / Promosi') }}</option>
                <option value="hoaks">{{ __('Hoaks / Misinformasi') }}</option>
                <option value="plagiarisme">{{ __('Plagiarisme / Hak Cipta') }}</option>
            </select>
        </div>

        <div class="select-btn-wrapper">
            <svg class="select-btn-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M3 12h13M3 18h6"/></svg>
            <select class="select-btn" id="selectRisiko" aria-label="{{ __('Filter Tingkat Risiko') }}">
                <option value="semua">{{ __('Semua Tingkat Risiko') }}</option>
                <option value="TINGGI">{{ __('Risiko: Tinggi') }}</option>
                <option value="SEDANG">{{ __('Risiko: Sedang') }}</option>
                <option value="RENDAH">{{ __('Risiko: Rendah') }}</option>
            </select>
        </div>
    </div>
</div>

{{-- =============================================
     DAFTAR KARTU LAPORAN AKUN (TAB 1)
     ============================================= --}}
<div class="report-cards-list" id="sectionLaporanAkun" style="display: none;">

    @foreach ($laporanAkun as $item)
        @php
            $isBaru = ($item['status'] === 'baru');
            $risiko = strtoupper($item['tingkat_risiko'] ?? '');
            $isHighRiskNew = ($isBaru && $risiko === 'TINGGI');
        @endphp
        <div class="report-card {{ $item['status'] === 'banned' ? 'report-card--banned' : '' }}"
             data-id="{{ $item['id'] }}"
             data-kategori="{{ $item['kategori'] }}"
             data-status="{{ $item['status'] }}"
             data-risiko="{{ $risiko }}"
             data-username="{{ $item['username'] }}">

            {{-- Baris atas kartu: avatar, info akun, badge risiko, & pill jumlah pelapor --}}
            <div class="report-card-top">
                <div class="report-user-info">
                    <div class="report-avatar {{ $isHighRiskNew ? 'avatar-danger' : 'avatar-neutral' }}">
                        {{ $item['inisial'] }}
                    </div>

                    <div class="report-user-meta">
                        <div class="report-user-row">
                            <span class="report-username">{{ $item['username'] }}</span>

                            @if (!empty($risiko))
                                @if ($risiko === 'TINGGI')
                                    <span class="risk-badge risk-tinggi">{{ __('TINGKAT RISIKO: TINGGI') }}</span>
                                @elseif ($risiko === 'SEDANG')
                                    <span class="risk-badge risk-sedang">{{ __('TINGKAT RISIKO: SEDANG') }}</span>
                                @else
                                    <span class="risk-badge risk-rendah">{{ __('TINGKAT RISIKO: RENDAH') }}</span>
                                @endif
                            @endif
                        </div>

                        <p class="report-user-sub">
                            {{ __('Terdaftar:') }} {{ $item['terdaftar'] }} &bull; ID: #{{ $item['id'] }}
                        </p>
                    </div>
                </div>

                <div class="report-reporter-pill">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path>
                        <line x1="4" y1="22" x2="4" y2="15"></line>
                    </svg>
                    <span>{{ $item['pelapor_count'] }} {{ __('Pembaca Melaporkan') }}</span>
                </div>
            </div>

            {{-- Kotak abu muda: Alasan pokok & bukti snapshot --}}
            <div class="report-reason-box">
                <p class="report-reason-label">{{ __('ALASAN PELAPORAN POKOK') }}</p>
                <blockquote class="report-reason-quote">
                    &ldquo;{{ $item['alasan'] }}&rdquo;
                </blockquote>
                <div class="report-evidence-row">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        <circle cx="12" cy="10" r="1"></circle>
                    </svg>
                    <span class="report-evidence-text">
                        <strong>{{ __('Bukti / Snapshot:') }}</strong> {{ $item['bukti'] }}
                    </span>
                </div>
            </div>

            {{-- Baris aksi tombol --}}
            <div class="report-actions-row">
                @if ($item['status'] === 'selesai')
                    @php
                        $tindakan = strtoupper($item['tindakan'] ?? 'WARNING');
                        $tglDitutup = $item['tanggal_ditutup'] ?? '-';
                        $petugas = $item['ditangani_oleh'] ?? 'Admin';
                    @endphp
                    <div class="report-completed-row">
                        <span class="report-completed-badge report-badge--selesai">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                            {{ __('SELESAI') }}
                        </span>
                        <span class="report-completed-meta">
                            @if ($tindakan === 'DIABAIKAN')
                                {{ __('Laporan diabaikan pada') }} <b>{{ $tglDitutup }}</b> {{ __('oleh') }} <b>{{ $petugas }}</b>
                            @elseif ($tindakan === 'UNBAN')
                                {{ __('Blokir akun dibuka pada') }} <b>{{ $tglDitutup }}</b> {{ __('oleh') }} <b>{{ $petugas }}</b>
                            @elseif ($tindakan === 'BANNED')
                                {{ __('Akun di-banned pada') }} <b>{{ $tglDitutup }}</b> {{ __('oleh') }} <b>{{ $petugas }}</b>
                            @else
                                {{ __('Akun sudah diberi warning pada') }} <b>{{ $tglDitutup }}</b> {{ __('oleh') }} <b>{{ $petugas }}</b>
                            @endif
                        </span>
                    </div>
                @elseif ($item['status'] === 'banned')
                    @php
                        $isPermanen = (($item['banned_until'] ?? '') === 'Permanen');
                    @endphp
                    <div class="report-banned-container">
                        <div class="report-banned-text">
                            <span class="report-banned-badge">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                                {{ $isPermanen ? __('BANNED PERMANEN') : __('BANNED SEMENTARA') }}
                            </span>
                            @if ($isPermanen)
                                <span>{{ __('Akses akun dibekukan secara') }} <strong>{{ __('Permanen') }}</strong></span>
                            @else
                                <span>{{ __('Akses dibekukan hingga:') }} <strong>{{ $item['banned_until'] }}</strong></span>
                            @endif
                        </div>
                        <button type="button" class="btn-action btn-ignore btn-unban" data-id="{{ $item['id'] }}" data-username="{{ $item['username'] }}" title="{{ __('Buka penangguhan akun ini') }}">
                            {{ __('Buka Blokir') }}
                        </button>
                    </div>
                @else
                    <div class="report-btn-group">
                        <button type="button" class="btn-action btn-ignore" data-id="{{ $item['id'] }}">
                            {{ __('Abaikan Laporan') }}
                        </button>

                        <button type="button" class="btn-action btn-warn" data-id="{{ $item['id'] }}" data-username="{{ $item['username'] }}">
                            {{ __('Kasih warning') }}
                        </button>

                        <button type="button" class="btn-action btn-ban" data-id="{{ $item['id'] }}" data-username="{{ $item['username'] }}">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
                            </svg>
                            {{ __('Banned (durasi)') }}
                        </button>
                    </div>
                @endif
            </div>

        </div>
    @endforeach

</div>


{{-- =============================================
     DAFTAR KARTU LAPORAN POSTINGAN (TAB 2)
     ============================================= --}}
<div class="report-cards-list" id="sectionLaporanPostingan" style="display: none;">

    @foreach ($laporanPostingan as $post)
        @php
            $isBaru = ($post['status'] === 'baru');
            $risiko = strtoupper($post['tingkat_risiko'] ?? '');
            $isHighRiskNew = ($isBaru && $risiko === 'TINGGI');
        @endphp
        <div class="report-card"
             data-id="{{ $post['id'] }}"
             data-kategori="{{ $post['kategori'] }}"
             data-status="{{ $post['status'] }}"
             data-risiko="{{ $risiko }}"
             data-username="{{ $post['penulis'] }}">

            {{-- Baris atas kartu postingan --}}
            <div class="report-card-top">
                <div class="report-user-info">
                    <div class="report-avatar {{ $isHighRiskNew ? 'avatar-danger' : 'avatar-neutral' }}">
                        {{ $post['inisial'] }}
                    </div>

                    <div class="report-user-meta">
                        <div class="report-user-row">
                            <span class="report-username">{{ $post['penulis'] }}</span>

                            @if (!empty($risiko))
                                @if ($risiko === 'TINGGI')
                                    <span class="risk-badge risk-tinggi">{{ __('TINGKAT RISIKO: TINGGI') }}</span>
                                @elseif ($risiko === 'SEDANG')
                                    <span class="risk-badge risk-sedang">{{ __('TINGKAT RISIKO: SEDANG') }}</span>
                                @else
                                    <span class="risk-badge risk-rendah">{{ __('TINGKAT RISIKO: RENDAH') }}</span>
                                @endif
                            @endif
                        </div>

                        <p class="report-user-sub">
                            {{ __('Postingan') }} &bull; {{ $post['waktu'] }} &bull; ID: #{{ $post['id'] }}
                        </p>
                    </div>
                </div>

                <div class="report-reporter-pill">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path>
                        <line x1="4" y1="22" x2="4" y2="15"></line>
                    </svg>
                    <span>{{ $post['pelapor_count'] }} {{ __('Pembaca Melaporkan') }}</span>
                </div>
            </div>

            {{-- Kotak abu: Alasan pokok & cuplikan postingan --}}
            <div class="report-reason-box">
                <p class="report-reason-label">{{ __('ALASAN PELAPORAN POKOK') }}</p>
                <blockquote class="report-reason-quote">
                    &ldquo;{{ $post['alasan'] }}&rdquo;
                </blockquote>
                <div class="report-post-snippet-row">
                    <strong>{{ __('Cuplikan Postingan:') }}</strong>
                    <span class="report-post-snippet-text">&ldquo;<em>{{ $post['cuplikan'] }}</em>&rdquo;</span>
                </div>
            </div>

            {{-- Baris aksi tombol postingan --}}
            <div class="report-actions-row">
                @if ($post['status'] === 'selesai')
                    @php
                        $tindakanPost = strtoupper($post['tindakan'] ?? 'SEMBUNYIKAN');
                        $tglDitutupPost = $post['tanggal_ditutup'] ?? '-';
                        $petugasPost = $post['ditangani_oleh'] ?? 'Admin';
                    @endphp
                    <div class="report-completed-row">
                        <span class="report-completed-badge report-badge--selesai">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                            {{ __('SELESAI') }}
                        </span>
                        <span class="report-completed-meta">
                            @if ($tindakanPost === 'DIABAIKAN')
                                {{ __('Laporan postingan diabaikan pada') }} <b>{{ $tglDitutupPost }}</b> {{ __('oleh') }} <b>{{ $petugasPost }}</b>
                            @elseif ($tindakanPost === 'HAPUS')
                                {{ __('Postingan dihapus permanen pada') }} <b>{{ $tglDitutupPost }}</b> {{ __('oleh') }} <b>{{ $petugasPost }}</b>
                            @else
                                {{ __('Postingan disembunyikan pada') }} <b>{{ $tglDitutupPost }}</b> {{ __('oleh') }} <b>{{ $petugasPost }}</b>
                            @endif
                        </span>
                    </div>
                @else
                    <div class="report-btn-group">
                        <button type="button" class="btn-action btn-ignore btn-ignore-post" data-post-id="{{ $post['id'] }}">
                            {{ __('Abaikan Laporan') }}
                        </button>

                        <button type="button" class="btn-action btn-warn btn-hide-post" data-post-id="{{ $post['id'] }}" data-author="{{ $post['penulis'] }}">
                            {{ __('Sembunyikan Postingan') }}
                        </button>

                        <button type="button" class="btn-action btn-delete-post" data-post-id="{{ $post['id'] }}" data-author="{{ $post['penulis'] }}">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="3 6 5 6 21 6"></polyline>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                            </svg>
                            {{ __('Hapus Postingan') }}
                        </button>
                    </div>
                @endif
            </div>

        </div>
    @endforeach

</div>

{{-- POP-UP BANNED DURATION (MODAL) --}}
<div class="ban-overlay" id="banOverlay" role="dialog" aria-modal="true" aria-labelledby="banModalTitle" aria-hidden="true">
    <div class="ban-modal" id="banModal" data-id="" data-username="">
        <button type="button" class="ban-modal-back" id="btnBanBack" aria-label="{{ __('Tutup pop-up banned') }}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </button>

        <h2 class="ban-modal-title" id="banModalTitle">{{ __('Banned Duration') }}</h2>

        <form class="ban-form" id="banForm" method="POST" novalidate>
            @csrf
            <div class="ban-fields-grid" id="banFieldsGrid">
                <div class="ban-field">
                    <label for="banDate" class="ban-field-label">{{ __('Tanggal Selesai') }}</label>
                    <input type="date" class="ban-field-input" id="banDate" name="ban_date">
                    <p class="field-error" id="dateError" role="alert"></p>
                </div>

                <div class="ban-field">
                    <label for="banTime" class="ban-field-label">{{ __('Jam Selesai') }}</label>
                    <input type="time" class="ban-field-input" id="banTime" name="ban_time">
                    <p class="field-error" id="timeError" role="alert"></p>
                </div>
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 22px; gap: 12px;">
                <label class="ban-permanent-row" for="banPermanent" style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer; font-size: 14px; font-weight: 500; color: #374151; margin: 0;">
                    <input type="checkbox" id="banPermanent" name="ban_permanent" value="1" style="width: 16px; height: 16px; accent-color: #b91c1c; cursor: pointer;">
                    <span>{{ __('Banned Permanen') }}</span>
                </label>

                <button type="submit" class="btn-danger-confirm" id="btnSubmitBan" style="padding: 10px 22px; border-radius: 999px; font-weight: 600;">
                    {{ __('Banned Akun') }}
                </button>
            </div>
        </form>

    </div>
</div>


{{-- POP-UP KONFIRMASI BUKA BLOKIR (MODAL) --}}
<div class="unban-overlay" id="unbanOverlay" role="dialog" aria-modal="true" aria-labelledby="unbanModalTitle" aria-hidden="true">
    <div class="unban-modal" id="unbanModal" data-id="" data-username="">
        <button type="button" class="unban-modal-back ban-modal-back" id="btnUnbanBack" aria-label="{{ __('Tutup pop-up buka blokir') }}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </button>

        <h2 class="unban-modal-title" id="unbanModalTitle">{{ __('Buka Blokir Akun') }}</h2>
        <p class="unban-modal-desc" id="unbanModalDesc">
            {{ __('Akun') }} <strong id="unbanTargetUsername">@username</strong> {{ __('akan bisa masuk kembali ke TaleMark.') }}
        </p>
        <div class="unban-modal-actions">
            <button type="button" class="btn-unban-cancel" id="btnCancelUnban">
                {{ __('Batal') }}
            </button>
            <button type="button" class="btn-unban-confirm" id="btnConfirmUnban">
                {{ __('Ya, Buka Blokir') }}
            </button>
        </div>
    </div>
</div>

{{-- POP-UP KIRIM PERINGATAN (KASIH WARNING) --}}
<div class="warn-overlay" id="warnOverlay" role="dialog" aria-modal="true" aria-labelledby="warnModalTitle" aria-hidden="true">
    <div class="warn-modal" id="warnModal" data-id="" data-username="">
        <button type="button" class="warn-modal-back" id="btnWarnBack" aria-label="{{ __('Tutup pop-up peringatan') }}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </button>

        <h2 class="warn-modal-title" id="warnModalTitle">{{ __('Kirim Peringatan') }}</h2>
        <p class="warn-modal-desc" id="warnModalDesc">
            {{ __('Peringatan akan dicatat di akun') }} <strong id="warnTargetUsername">@username</strong> {{ __('dan dikirim sebagai notifikasi.') }}
        </p>

        <form class="warn-form" id="warnForm" novalidate>
            <div class="warn-field">
                <label for="warnMessage" class="warn-field-label">{{ __('Pesan Peringatan') }}</label>
                <textarea class="warn-field-textarea" id="warnMessage" name="warn_message" rows="4" placeholder="{{ __('Jelaskan pelanggaran yang dilakukan...') }}"></textarea>
                <p class="field-error" id="warnMessageError" role="alert"></p>
            </div>

            <div class="warn-modal-actions">
                <button type="button" class="btn-warn-cancel" id="btnCancelWarn">
                    {{ __('Batal') }}
                </button>
                <button type="submit" class="btn-warn-confirm" id="btnConfirmWarn">
                    {{ __('Kirim Peringatan') }}
                </button>
            </div>
        </form>
    </div>
</div>

{{-- POP-UP KONFIRMASI SEMBUNYIKAN POSTINGAN (MODAL) --}}
<div class="unban-overlay" id="hidePostOverlay" role="dialog" aria-modal="true" aria-labelledby="hidePostModalTitle" aria-hidden="true">
    <div class="unban-modal" id="hidePostModal" data-post-id="" data-author="">
        <button type="button" class="unban-modal-back ban-modal-back" id="btnHidePostBack" aria-label="{{ __('Tutup pop-up sembunyikan postingan') }}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </button>

        <h2 class="unban-modal-title" id="hidePostModalTitle">{{ __('Sembunyikan Postingan') }}</h2>
        <p class="unban-modal-desc" id="hidePostModalDesc">
            {{ __('Postingan') }} <strong id="hidePostTargetId">#PST-1042</strong> {{ __('oleh') }} <strong id="hidePostTargetAuthor">@penulis</strong> {{ __('tidak akan ditampilkan lagi kepada pembaca di feed publik.') }}
        </p>
        <div class="unban-modal-actions">
            <button type="button" class="btn-unban-cancel" id="btnCancelHidePost">
                {{ __('Batal') }}
            </button>
            <button type="button" class="btn-warning-confirm" id="btnConfirmHidePost">
                {{ __('Ya, Sembunyikan') }}
            </button>
        </div>
    </div>
</div>

{{-- POP-UP KONFIRMASI HAPUS POSTINGAN (MODAL) --}}
<div class="unban-overlay" id="deletePostOverlay" role="dialog" aria-modal="true" aria-labelledby="deletePostModalTitle" aria-hidden="true">
    <div class="unban-modal" id="deletePostModal" data-post-id="" data-author="">
        <button type="button" class="unban-modal-back ban-modal-back" id="btnDeletePostBack" aria-label="{{ __('Tutup pop-up hapus postingan') }}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </button>

        <h2 class="unban-modal-title" id="deletePostModalTitle">{{ __('Hapus Postingan') }}</h2>
        <p class="unban-modal-desc" id="deletePostModalDesc">
            {{ __('Postingan') }} <strong id="deletePostTargetId">#PST-1042</strong> {{ __('oleh') }} <strong id="deletePostTargetAuthor">@penulis</strong> {{ __('akan dihapus secara permanen dari sistem. Tindakan ini tidak dapat dibatalkan.') }}
        </p>
        <div class="unban-modal-actions">
            <button type="button" class="btn-unban-cancel" id="btnCancelDeletePost">
                {{ __('Batal') }}
            </button>
            <button type="button" class="btn-danger-confirm" id="btnConfirmDeletePost">
                {{ __('Ya, Hapus Postingan') }}
            </button>
        </div>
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
@endsection

@section('scripts')
    <script>
        window.LAPORAN_CONFIG = {
            csrfToken: '{{ csrf_token() }}',
            baseUrl: '{{ url('/admin/laporan-akun') }}'
        };
    </script>
    <script src="{{ asset('js/admin-laporan-akun.js') }}?v={{ file_exists(public_path('js/admin-laporan-akun.js')) ? filemtime(public_path('js/admin-laporan-akun.js')) : time() }}"></script>
@endsection
