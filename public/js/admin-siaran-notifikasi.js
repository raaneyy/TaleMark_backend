/**
 * public/js/admin-siaran-notifikasi.js
 * Interaksi frontend untuk halaman Kelola Notifikasi TaleMark (terhubung ke database)
 */

document.addEventListener('DOMContentLoaded', () => {
    const L = window.NOTIF_LANG || {};

    const form = document.getElementById('formSiaranNotifikasi');
    const formCardTitle = document.getElementById('formCardTitle');
    const inputJudul = document.getElementById('judul');
    const counterJudul = document.getElementById('counterJudul');
    const inputIsiPesan = document.getElementById('isi_pesan');
    const selectJadwal = document.getElementById('jadwal');
    const scheduleFields = document.getElementById('scheduleFields');
    const inputTanggal = document.getElementById('tanggal');
    const inputJam = document.getElementById('jam');
    const btnSubmitText = document.getElementById('btnSubmitText');
    const btnCancelEdit = document.getElementById('btnCancelEdit');

    const errorJudul = document.getElementById('errorJudul');
    const errorIsiPesan = document.getElementById('errorIsiPesan');
    const errorTanggal = document.getElementById('errorTanggal');
    const errorJam = document.getElementById('errorJam');
    const errorWaktu = document.getElementById('errorWaktu');

    const historyTabs = document.querySelectorAll('.history-tab-btn');
    const historyList = document.getElementById('broadcastHistoryList');
    const historyEmptyState = document.getElementById('historyEmptyState');

    let editingId = null;
    const storeActionUrl = form ? (form.dataset.storeAction || '/admin/siaran-notifikasi') : '/admin/siaran-notifikasi';

    // ----------------------------------------------------------------------
    // 1. Toast Notifikasi IMK (Tengah Bawah, Hijau Berhasil / Merah Gagal)
    // ----------------------------------------------------------------------
    let toastTimer = null;
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));

    window.showImkNotifToast = function (pesan, tipe = 'sukses') {
        const t = document.getElementById('imkToast');
        if (!t) return;

        const isGagal = tipe === 'gagal';
        t.classList.remove('imk-toast-sukses', 'imk-toast-gagal');
        t.classList.add(isGagal ? 'imk-toast-gagal' : 'imk-toast-sukses');

        const ikonSvg = isGagal
            ? '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>'
            : '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';

        const judulStatus = isGagal
            ? (L.gagal || 'Gagal')
            : (L.berhasil || 'Berhasil');
        const labelTutup = esc(L.tutup_notif || 'Tutup notifikasi');

        t.innerHTML = `
            <span class="imk-toast-icon" aria-hidden="true">${ikonSvg}</span>
            <div class="imk-toast-body">
                <strong class="imk-toast-title">${esc(judulStatus)}</strong>
                <span class="imk-toast-msg">${esc(pesan)}</span>
            </div>
            <button type="button" class="imk-toast-close" aria-label="${labelTutup}">&times;</button>
        `;

        const closeBtn = t.querySelector('.imk-toast-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                t.classList.remove('tampil');
                clearTimeout(toastTimer);
            });
        }

        t.classList.add('tampil');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => t.classList.remove('tampil'), 4500);
    };

    // ----------------------------------------------------------------------
    // 2. Helper Tanggal & Error
    // ----------------------------------------------------------------------
    function setMinDateToday() {
        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0');
        const dd = String(today.getDate()).padStart(2, '0');
        if (inputTanggal) inputTanggal.min = `${yyyy}-${mm}-${dd}`;
    }

    function showError(inputEl, errorEl, message) {
        if (inputEl) inputEl.classList.add('is-invalid');
        if (errorEl) errorEl.textContent = message;
    }

    function clearError(inputEl, errorEl) {
        if (inputEl) inputEl.classList.remove('is-invalid');
        if (errorEl) errorEl.textContent = '';
    }

    function updateSubmitButtonLabel() {
        if (!btnSubmitText) return;
        const isScheduled = selectJadwal && selectJadwal.value === 'jadwalkan';
        if (editingId) {
            btnSubmitText.textContent = L.btn_simpan || 'Simpan Perubahan Notifikasi';
        } else {
            btnSubmitText.textContent = isScheduled
                ? (L.btn_jadwalkan || 'Jadwalkan Notifikasi')
                : (L.btn_kirim || 'Kirim Notifikasi Sekarang');
        }
    }

    // ----------------------------------------------------------------------
    // 3. Counter Karakter Judul & Toggle Jadwal
    // ----------------------------------------------------------------------
    if (inputJudul) {
        const syncCounter = () => {
            const len = inputJudul.value.length;
            counterJudul.textContent = len === 0
                ? (L.maks_karakter || 'Maks. 60 Karakter')
                : `${len}/60 ${L.karakter || 'Karakter'}`;
        };
        syncCounter();
        inputJudul.addEventListener('input', () => {
            syncCounter();
            clearError(inputJudul, errorJudul);
        });
    }

    function handleJadwalChange() {
        if (!selectJadwal || !scheduleFields) return;
        if (selectJadwal.value === 'jadwalkan') {
            scheduleFields.style.display = 'block';
            setMinDateToday();
        } else {
            scheduleFields.style.display = 'none';
            clearError(inputTanggal, errorTanggal);
            clearError(inputJam, errorJam);
            if (errorWaktu) errorWaktu.textContent = '';
        }
        updateSubmitButtonLabel();
    }

    if (selectJadwal) {
        selectJadwal.addEventListener('change', handleJadwalChange);
    }

    if (inputIsiPesan) {
        inputIsiPesan.addEventListener('input', () => clearError(inputIsiPesan, errorIsiPesan));
    }
    if (inputTanggal) {
        inputTanggal.addEventListener('input', () => {
            clearError(inputTanggal, errorTanggal);
            if (errorWaktu) errorWaktu.textContent = '';
        });
    }
    if (inputJam) {
        inputJam.addEventListener('input', () => {
            clearError(inputJam, errorJam);
            if (errorWaktu) errorWaktu.textContent = '';
        });
    }

    // ----------------------------------------------------------------------
    // 4. Filter Tab Riwayat
    // ----------------------------------------------------------------------
    function applyHistoryFilter(filterValue) {
        if (!historyList) return;
        const items = historyList.querySelectorAll('.history-item');
        if (items.length === 0) return;

        let visibleCount = 0;
        items.forEach((item) => {
            const itemStatus = item.getAttribute('data-status');
            const isMatch = (filterValue === 'semua') || (itemStatus === filterValue);
            item.style.display = isMatch ? 'flex' : 'none';
            if (isMatch) visibleCount++;
        });

        if (historyEmptyState) {
            historyEmptyState.style.display = (visibleCount === 0) ? 'block' : 'none';
        }
    }

    historyTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            historyTabs.forEach((t) => t.classList.remove('active'));
            tab.classList.add('active');
            applyHistoryFilter(tab.getAttribute('data-filter') || 'semua');
        });
    });

    // ----------------------------------------------------------------------
    // 5. Mode Edit & Batalkan Jadwal
    // ----------------------------------------------------------------------
    function exitEditMode() {
        editingId = null;
        if (form) {
            form.reset();
            form.action = storeActionUrl;
        }
        if (formCardTitle) formCardTitle.textContent = L.form_buat || 'Form Pembuatan Notifikasi';
        if (btnCancelEdit) btnCancelEdit.style.display = 'none';
        if (counterJudul) counterJudul.textContent = L.maks_karakter || 'Maks. 60 Karakter';
        handleJadwalChange();
    }

    if (btnCancelEdit) {
        btnCancelEdit.addEventListener('click', exitEditMode);
    }

    function enterEditMode(item) {
        if (!item || !form) return;

        editingId = item.getAttribute('data-id');
        const status = item.getAttribute('data-status');
        const tanggalRaw = item.getAttribute('data-tanggal') || '';
        const jamRaw = item.getAttribute('data-jam') || '';

        const titleEl = item.querySelector('.history-item-title');
        const snippetEl = item.querySelector('.history-item-snippet');

        inputJudul.value = titleEl ? titleEl.textContent.trim() : '';
        inputIsiPesan.value = snippetEl
            ? (snippetEl.getAttribute('data-full-content') || snippetEl.textContent.trim())
            : '';

        if (counterJudul) {
            counterJudul.textContent = `${inputJudul.value.length}/60 ${L.karakter || 'Karakter'}`;
        }

        if (status === 'terjadwal' && selectJadwal) {
            selectJadwal.value = 'jadwalkan';
            if (inputTanggal) inputTanggal.value = tanggalRaw;
            if (inputJam) inputJam.value = jamRaw;
        } else if (selectJadwal) {
            selectJadwal.value = 'sekarang';
        }

        handleJadwalChange();

        form.action = `/admin/siaran-notifikasi/${encodeURIComponent(editingId)}/update`;
        if (formCardTitle) formCardTitle.textContent = L.form_edit || 'Edit Notifikasi';
        if (btnCancelEdit) btnCancelEdit.style.display = 'inline-block';
        updateSubmitButtonLabel();

        clearError(inputJudul, errorJudul);
        clearError(inputIsiPesan, errorIsiPesan);

        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        setTimeout(() => inputJudul.focus(), 180);
    }

    function submitDeleteScheduled(notifId) {
        const csrfInput = form ? form.querySelector('input[name="_token"]') : document.querySelector('input[name="_token"]');
        const token = csrfInput ? csrfInput.value : '';

        const delForm = document.createElement('form');
        delForm.method = 'POST';
        delForm.action = `/admin/siaran-notifikasi/${encodeURIComponent(notifId)}/delete`;

        if (token) {
            const hiddenToken = document.createElement('input');
            hiddenToken.type = 'hidden';
            hiddenToken.name = '_token';
            hiddenToken.value = token;
            delForm.appendChild(hiddenToken);
        }

        document.body.appendChild(delForm);
        delForm.submit();
    }

    if (historyList) {
        historyList.addEventListener('click', (e) => {
            const reuseBtn = e.target.closest('.btn-reuse');
            if (reuseBtn) {
                const item = reuseBtn.closest('.history-item');
                if (item) enterEditMode(item);
                return;
            }

            const cancelBtn = e.target.closest('.btn-cancel-broadcast');
            if (cancelBtn) {
                const item = cancelBtn.closest('.history-item');
                const notifId = cancelBtn.getAttribute('data-id') || (item ? item.getAttribute('data-id') : '');
                if (notifId) submitDeleteScheduled(notifId);
            }
        });
    }

    // ----------------------------------------------------------------------
    // 6. Validasi Saat Submit Form ke Backend
    // ----------------------------------------------------------------------
    if (form) {
        form.addEventListener('submit', (e) => {
            let isValid = true;

            if (!inputJudul.value.trim()) {
                showError(inputJudul, errorJudul, L.judul_wajib || 'Judul wajib diisi');
                isValid = false;
            }

            if (!inputIsiPesan.value.trim()) {
                showError(inputIsiPesan, errorIsiPesan, L.isi_wajib || 'Isi pesan wajib diisi');
                isValid = false;
            }

            const isScheduled = selectJadwal.value === 'jadwalkan';
            if (isScheduled) {
                let missing = false;
                if (!inputTanggal.value) {
                    showError(inputTanggal, errorTanggal, L.tanggal_wajib || 'Tanggal wajib diisi');
                    isValid = false;
                    missing = true;
                }
                if (!inputJam.value) {
                    showError(inputJam, errorJam, L.jam_wajib || 'Jam wajib diisi');
                    isValid = false;
                    missing = true;
                }

                if (!missing) {
                    const selectedDateTime = new Date(`${inputTanggal.value}T${inputJam.value}`);
                    if (isNaN(selectedDateTime.getTime()) || selectedDateTime <= new Date()) {
                        showError(null, errorWaktu, L.waktu_setelah || 'Waktu pengiriman harus setelah waktu sekarang');
                        inputTanggal.classList.add('is-invalid');
                        inputJam.classList.add('is-invalid');
                        isValid = false;
                    }
                }
            }

            if (!isValid) {
                e.preventDefault();
                window.showImkNotifToast(
                    L.toast_periksa || 'Periksa kembali kolom formulir yang masih kosong atau tidak valid.',
                    'gagal'
                );
            }
        });
    }
});
