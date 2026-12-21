/**
 * public/js/admin-laporan-akun.js
 * Logika frontend untuk halaman Laporan Akun & Tinjau Komunitas TaleMark
 */

document.addEventListener('DOMContentLoaded', () => {
    // --------------------------------------------------------------------------
    // 1. Elemen DOM Utama
    // --------------------------------------------------------------------------
    const tabLaporanAkun = document.getElementById('tabLaporanAkun');
    const tabLaporanPostingan = document.getElementById('tabLaporanPostingan');
    const sectionLaporanAkun = document.getElementById('sectionLaporanAkun');
    const sectionLaporanPostingan = document.getElementById('sectionLaporanPostingan');

    const selectStatus = document.getElementById('selectStatus');
    const selectRisiko = document.getElementById('selectRisiko');
    const selectKanal = document.getElementById('selectKanal');
    const emptyState = document.getElementById('reportEmptyState');

    const filterBar = document.getElementById('reportFilterBar');
    const reportFooter = document.getElementById('reportFooter');
    const filterKategoriAkun = document.getElementById('filterKategoriAkun');
    const filterKategoriPostingan = document.getElementById('filterKategoriPostingan');
    const selectKategoriAkun = document.getElementById('selectKategoriAkun');
    const selectKategoriPostingan = document.getElementById('selectKategoriPostingan');

    // Helper kirim request POST + CSRF ke Laravel
    const getBaseUrl = () => (window.LAPORAN_CONFIG && window.LAPORAN_CONFIG.baseUrl)
        ? window.LAPORAN_CONFIG.baseUrl
        : '/admin/laporan-akun';

    const getCsrfToken = () => {
        if (window.LAPORAN_CONFIG && window.LAPORAN_CONFIG.csrfToken) {
            return window.LAPORAN_CONFIG.csrfToken;
        }
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        const csrfInput = document.querySelector('input[name="_token"]');
        return csrfMeta ? csrfMeta.getAttribute('content') : (csrfInput ? csrfInput.value : '');
    };

    const submitPostAction = (actionUrl, extraFields = {}) => {
        const token = getCsrfToken();
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = actionUrl;

        if (token) {
            const tokenField = document.createElement('input');
            tokenField.type = 'hidden';
            tokenField.name = '_token';
            tokenField.value = token;
            form.appendChild(tokenField);
        }

        Object.entries(extraFields).forEach(([key, val]) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = val;
            form.appendChild(input);
        });

        document.body.appendChild(form);
        form.submit();
    };

    // Elemen Pop-up Banned Duration
    const banOverlay = document.getElementById('banOverlay');
    const banModal = document.getElementById('banModal');
    const btnBanBack = document.getElementById('btnBanBack');
    const banForm = document.getElementById('banForm');
    const banDate = document.getElementById('banDate');
    const banTime = document.getElementById('banTime');
    const banPermanent = document.getElementById('banPermanent');
    const banFieldsGrid = document.getElementById('banFieldsGrid');
    const dateError = document.getElementById('dateError');
    const timeError = document.getElementById('timeError');

    // Elemen Pop-up Konfirmasi Buka Blokir
    const unbanOverlay = document.getElementById('unbanOverlay');
    const unbanModal = document.getElementById('unbanModal');
    const unbanTargetUsername = document.getElementById('unbanTargetUsername');
    const btnUnbanBack = document.getElementById('btnUnbanBack');
    const btnCancelUnban = document.getElementById('btnCancelUnban');
    const btnConfirmUnban = document.getElementById('btnConfirmUnban');

    // Elemen Pop-up Kirim Peringatan (Kasih Warning)
    const warnOverlay = document.getElementById('warnOverlay');
    const warnModal = document.getElementById('warnModal');
    const warnTargetUsername = document.getElementById('warnTargetUsername');
    const btnWarnBack = document.getElementById('btnWarnBack');
    const btnCancelWarn = document.getElementById('btnCancelWarn');
    const warnForm = document.getElementById('warnForm');
    const warnMessage = document.getElementById('warnMessage');
    const warnMessageError = document.getElementById('warnMessageError');

    // --------------------------------------------------------------------------
    // 2. Fungsi Filter Kartu (Status, Kategori, dan Tingkat Risiko)
    // --------------------------------------------------------------------------
    const applyStatusFilter = () => {
        const isAkunActive = tabLaporanAkun && tabLaporanAkun.classList.contains('is-active');
        const isPostActive = tabLaporanPostingan && tabLaporanPostingan.classList.contains('is-active');
        const activeContainer = isAkunActive ? sectionLaporanAkun : (isPostActive ? sectionLaporanPostingan : null);

        if (!activeContainer) return;

        const selectedValue = selectStatus ? selectStatus.value : 'semua';
        const activeKategoriSelect = isAkunActive ? selectKategoriAkun : selectKategoriPostingan;
        const selectedKategori = activeKategoriSelect ? activeKategoriSelect.value : 'semua';
        const selectedRisiko = selectRisiko ? selectRisiko.value.toUpperCase() : 'SEMUA';

        const cards = activeContainer.querySelectorAll('.report-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const cardStatus = card.getAttribute('data-status');
            const cardKategori = card.getAttribute('data-kategori');
            const cardRisiko = (card.getAttribute('data-risiko') || '').toUpperCase();
            let isMatch = false;

            if (selectedValue === 'semua') {
                isMatch = true;
            } else if (selectedValue === 'baru') {
                isMatch = (cardStatus === 'baru');
            } else if (selectedValue === 'banned') {
                isMatch = (cardStatus === 'banned');
            } else if (selectedValue === 'selesai') {
                isMatch = (cardStatus === 'selesai');
            }

            if (isMatch && selectedKategori !== 'semua') {
                isMatch = (cardKategori === selectedKategori);
            }

            if (isMatch && selectedRisiko !== 'SEMUA') {
                isMatch = (cardRisiko === selectedRisiko);
            }

            if (isMatch) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        if (emptyState) {
            emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
        }
    };

    if (selectStatus) selectStatus.addEventListener('change', applyStatusFilter);
    if (selectKategoriAkun) selectKategoriAkun.addEventListener('change', applyStatusFilter);
    if (selectKategoriPostingan) selectKategoriPostingan.addEventListener('change', applyStatusFilter);
    if (selectRisiko) selectRisiko.addEventListener('change', applyStatusFilter);

    // --------------------------------------------------------------------------
    // 3. Pengalihan Dua Kartu Pemilih (Laporan Akun & Laporan Postingan)
    // --------------------------------------------------------------------------
    const switchTab = (targetTab) => {
        if (!tabLaporanAkun || !tabLaporanPostingan) return;

        if (filterBar) filterBar.style.display = 'flex';
        if (reportFooter) reportFooter.style.display = 'flex';

        if (targetTab === 'akun') {
            tabLaporanAkun.classList.add('is-active');
            tabLaporanAkun.setAttribute('aria-selected', 'true');
            tabLaporanPostingan.classList.remove('is-active');
            tabLaporanPostingan.setAttribute('aria-selected', 'false');

            if (sectionLaporanAkun) sectionLaporanAkun.style.display = 'flex';
            if (sectionLaporanPostingan) sectionLaporanPostingan.style.display = 'none';
            if (filterKategoriAkun) filterKategoriAkun.style.display = 'flex';
            if (filterKategoriPostingan) filterKategoriPostingan.style.display = 'none';
        } else {
            tabLaporanPostingan.classList.add('is-active');
            tabLaporanPostingan.setAttribute('aria-selected', 'true');
            tabLaporanAkun.classList.remove('is-active');
            tabLaporanAkun.setAttribute('aria-selected', 'false');

            if (sectionLaporanPostingan) sectionLaporanPostingan.style.display = 'flex';
            if (sectionLaporanAkun) sectionLaporanAkun.style.display = 'none';
            if (filterKategoriPostingan) filterKategoriPostingan.style.display = 'flex';
            if (filterKategoriAkun) filterKategoriAkun.style.display = 'none';
        }

        applyStatusFilter();
    };

        if (tabLaporanAkun) tabLaporanAkun.addEventListener('click', () => switchTab('akun'));
    if (tabLaporanPostingan) tabLaporanPostingan.addEventListener('click', () => switchTab('postingan'));

    // Aktifkan tab Laporan Akun secara default saat halaman dimuat
    switchTab('akun');

    // --------------------------------------------------------------------------
    // 4. Pop-up Banned Duration
    // --------------------------------------------------------------------------
    const clearBanErrors = () => {
        if (dateError) dateError.textContent = '';
        if (timeError) timeError.textContent = '';
        if (banDate) banDate.style.boxShadow = '';
        if (banTime) banTime.style.boxShadow = '';
    };

    const openBanModal = (id, username) => {
        if (!banOverlay || !banModal) return;

        banModal.setAttribute('data-id', id || '');
        banModal.setAttribute('data-username', username || '');

        if (banDate) {
            banDate.value = '';
            banDate.disabled = false;
        }
        if (banTime) {
            banTime.value = '';
            banTime.disabled = false;
        }
        if (banPermanent) banPermanent.checked = false;
        if (banFieldsGrid) banFieldsGrid.classList.remove('is-disabled');
        clearBanErrors();

        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        if (banDate) banDate.min = `${year}-${month}-${day}`;

        banOverlay.classList.add('is-active');
        banOverlay.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        setTimeout(() => {
            if (banDate) banDate.focus();
        }, 60);
    };

    const closeBanModal = () => {
        if (!banOverlay) return;
        banOverlay.classList.remove('is-active');
        banOverlay.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        clearBanErrors();
    };

    if (banPermanent) {
        banPermanent.addEventListener('change', () => {
            const isPermanent = banPermanent.checked;
            clearBanErrors();
            if (banDate) banDate.disabled = isPermanent;
            if (banTime) banTime.disabled = isPermanent;
            if (banFieldsGrid) {
                banFieldsGrid.classList.toggle('is-disabled', isPermanent);
            }
        });
    }

    document.querySelectorAll('.btn-ban').forEach(btn => {
        btn.addEventListener('click', () => {
            const card = btn.closest('.report-card');
            const laporanId = btn.getAttribute('data-id') || (card ? card.getAttribute('data-id') : '');
            const username = btn.getAttribute('data-username') || (card ? card.getAttribute('data-username') : '');
            openBanModal(laporanId, username);
        });
    });

    if (btnBanBack) btnBanBack.addEventListener('click', closeBanModal);
    if (banOverlay) {
        banOverlay.addEventListener('click', (e) => {
            if (e.target === banOverlay) closeBanModal();
        });
    }

    if (banDate) {
        banDate.addEventListener('input', () => {
            if (dateError) dateError.textContent = '';
            banDate.style.boxShadow = '';
            if (timeError && timeError.textContent.includes('setelah')) {
                timeError.textContent = '';
                if (banTime) banTime.style.boxShadow = '';
            }
        });
    }

    if (banTime) {
        banTime.addEventListener('input', () => {
            if (timeError) timeError.textContent = '';
            banTime.style.boxShadow = '';
        });
    }

    if (banForm) {
        banForm.addEventListener('submit', (e) => {
            e.preventDefault();
            clearBanErrors();

            const isPermanent = banPermanent && banPermanent.checked;
            const dateValue = banDate ? banDate.value.trim() : '';
            const timeValue = banTime ? banTime.value.trim() : '';
            const targetLaporanId = banModal.getAttribute('data-id');

            if (!isPermanent) {
                let hasError = false;

                if (!dateValue) {
                    if (dateError) dateError.textContent = 'Tanggal wajib diisi';
                    if (banDate) banDate.style.boxShadow = '0 0 0 2px var(--color-danger)';
                    hasError = true;
                }

                if (!timeValue) {
                    if (timeError) timeError.textContent = 'Jam wajib diisi';
                    if (banTime) banTime.style.boxShadow = '0 0 0 2px var(--color-danger)';
                    hasError = true;
                }

                if (hasError) return;

                const targetDateTime = new Date(`${dateValue}T${timeValue}`);
                const currentDateTime = new Date();

                if (isNaN(targetDateTime.getTime()) || targetDateTime <= currentDateTime) {
                    if (timeError) timeError.textContent = 'Waktu banned harus setelah waktu sekarang';
                    if (banTime) banTime.style.boxShadow = '0 0 0 2px var(--color-danger)';
                    return;
                }
            }

            if (targetLaporanId) {
                banForm.action = `${getBaseUrl()}/${targetLaporanId}/ban`;
                HTMLFormElement.prototype.submit.call(banForm);
            }
        });
    }

    // --------------------------------------------------------------------------
    // 5. Pop-up Kirim Peringatan (Kasih Warning)
    // --------------------------------------------------------------------------
    const clearWarnErrors = () => {
        if (warnMessageError) warnMessageError.textContent = '';
        if (warnMessage) warnMessage.style.boxShadow = '';
    };

    const openWarnModal = (id, username) => {
        if (!warnOverlay || !warnModal) return;

        warnModal.setAttribute('data-id', id || '');
        warnModal.setAttribute('data-username', username || '');

        const formattedUsername = username ? (username.startsWith('@') ? username : `@${username}`) : '@pengguna';
        if (warnTargetUsername) warnTargetUsername.textContent = formattedUsername;

        if (warnMessage) warnMessage.value = '';
        clearWarnErrors();

        warnOverlay.classList.add('is-active');
        warnOverlay.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        setTimeout(() => {
            if (warnMessage) warnMessage.focus();
        }, 60);
    };

    const closeWarnModal = () => {
        if (!warnOverlay) return;
        warnOverlay.classList.remove('is-active');
        warnOverlay.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        clearWarnErrors();
    };

    document.querySelectorAll('#sectionLaporanAkun .btn-warn').forEach(btn => {
        btn.addEventListener('click', () => {
            const card = btn.closest('.report-card');
            const laporanId = btn.getAttribute('data-id') || (card ? card.getAttribute('data-id') : '');
            const username = btn.getAttribute('data-username') || (card ? card.getAttribute('data-username') : '');
            openWarnModal(laporanId, username);
        });
    });

    if (btnWarnBack) btnWarnBack.addEventListener('click', closeWarnModal);
    if (btnCancelWarn) btnCancelWarn.addEventListener('click', closeWarnModal);
    if (warnOverlay) {
        warnOverlay.addEventListener('click', (e) => {
            if (e.target === warnOverlay) closeWarnModal();
        });
    }
    if (warnMessage) warnMessage.addEventListener('input', clearWarnErrors);

    if (warnForm) {
        warnForm.addEventListener('submit', (e) => {
            e.preventDefault();
            clearWarnErrors();

            const messageValue = warnMessage ? warnMessage.value.trim() : '';
            if (!messageValue) {
                if (warnMessageError) warnMessageError.textContent = 'Pesan peringatan wajib diisi';
                if (warnMessage) {
                    warnMessage.style.boxShadow = '0 0 0 2px var(--color-danger)';
                    warnMessage.focus();
                }
                return;
            }

            const targetLaporanId = warnModal.getAttribute('data-id');
            if (targetLaporanId) {
                submitPostAction(`${getBaseUrl()}/${targetLaporanId}/warning`, {
                    warn_message: messageValue
                });
            }
        });
    }

    // --------------------------------------------------------------------------
    // 6. Pop-up Konfirmasi Buka Blokir (Unban)
    // --------------------------------------------------------------------------
    const openUnbanModal = (laporanId, username) => {
        if (!unbanOverlay || !unbanModal) return;

        unbanModal.setAttribute('data-id', laporanId || '');
        unbanModal.setAttribute('data-username', username || '');

        const formattedUsername = username ? (username.startsWith('@') ? username : `@${username}`) : '@pengguna';
        if (unbanTargetUsername) unbanTargetUsername.textContent = formattedUsername;

        unbanOverlay.classList.add('is-active');
        unbanOverlay.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        setTimeout(() => {
            if (btnCancelUnban) btnCancelUnban.focus();
        }, 60);
    };

    const closeUnbanModal = () => {
        if (!unbanOverlay) return;
        unbanOverlay.classList.remove('is-active');
        unbanOverlay.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    document.querySelectorAll('.btn-unban').forEach(btn => {
        btn.addEventListener('click', () => {
            const card = btn.closest('.report-card');
            const laporanId = btn.getAttribute('data-id') || (card ? card.getAttribute('data-id') : '');
            const username = btn.getAttribute('data-username') || (card ? card.getAttribute('data-username') : '');
            openUnbanModal(laporanId, username);
        });
    });

    if (btnUnbanBack) btnUnbanBack.addEventListener('click', closeUnbanModal);
    if (btnCancelUnban) btnCancelUnban.addEventListener('click', closeUnbanModal);
    if (unbanOverlay) {
        unbanOverlay.addEventListener('click', (e) => {
            if (e.target === unbanOverlay) closeUnbanModal();
        });
    }

    if (btnConfirmUnban) {
        btnConfirmUnban.addEventListener('click', () => {
            const targetLaporanId = unbanModal.getAttribute('data-id');
            if (targetLaporanId) {
                submitPostAction(`${getBaseUrl()}/${targetLaporanId}/unban`);
            }
        });
    }

    // --------------------------------------------------------------------------
    // 7. Pop-up Konfirmasi Sembunyikan Postingan
    // --------------------------------------------------------------------------
    const hidePostOverlay = document.getElementById('hidePostOverlay');
    const hidePostModal = document.getElementById('hidePostModal');
    const hidePostTargetId = document.getElementById('hidePostTargetId');
    const hidePostTargetAuthor = document.getElementById('hidePostTargetAuthor');
    const btnHidePostBack = document.getElementById('btnHidePostBack');
    const btnCancelHidePost = document.getElementById('btnCancelHidePost');
    const btnConfirmHidePost = document.getElementById('btnConfirmHidePost');

    const openHidePostModal = (laporanId, author) => {
        if (!hidePostOverlay || !hidePostModal) return;

        hidePostModal.setAttribute('data-post-id', laporanId || '');
        hidePostModal.setAttribute('data-author', author || '');

        if (hidePostTargetId) {
            hidePostTargetId.textContent = laporanId ? (laporanId.startsWith('#') ? laporanId : `#${laporanId}`) : '#PST';
        }
        if (hidePostTargetAuthor) {
            hidePostTargetAuthor.textContent = author || '@penulis';
        }

        hidePostOverlay.classList.add('is-active');
        hidePostOverlay.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        setTimeout(() => {
            if (btnCancelHidePost) btnCancelHidePost.focus();
        }, 60);
    };

    const closeHidePostModal = () => {
        if (!hidePostOverlay) return;
        hidePostOverlay.classList.remove('is-active');
        hidePostOverlay.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    document.querySelectorAll('.btn-hide-post').forEach(btn => {
        btn.addEventListener('click', () => {
            const card = btn.closest('.report-card');
            const laporanId = card ? card.getAttribute('data-id') : btn.getAttribute('data-post-id');
            const author = btn.getAttribute('data-author') || (card ? card.getAttribute('data-username') : '');
            openHidePostModal(laporanId, author);
        });
    });

    if (btnHidePostBack) btnHidePostBack.addEventListener('click', closeHidePostModal);
    if (btnCancelHidePost) btnCancelHidePost.addEventListener('click', closeHidePostModal);
    if (hidePostOverlay) {
        hidePostOverlay.addEventListener('click', (e) => {
            if (e.target === hidePostOverlay) closeHidePostModal();
        });
    }

    if (btnConfirmHidePost) {
        btnConfirmHidePost.addEventListener('click', () => {
            const targetLaporanId = hidePostModal.getAttribute('data-post-id');
            if (targetLaporanId) {
                submitPostAction(`${getBaseUrl()}/${targetLaporanId}/hide-post`);
            }
        });
    }

    // --------------------------------------------------------------------------
    // 8. Pop-up Konfirmasi Hapus Postingan
    // --------------------------------------------------------------------------
    const deletePostOverlay = document.getElementById('deletePostOverlay');
    const deletePostModal = document.getElementById('deletePostModal');
    const deletePostTargetId = document.getElementById('deletePostTargetId');
    const deletePostTargetAuthor = document.getElementById('deletePostTargetAuthor');
    const btnDeletePostBack = document.getElementById('btnDeletePostBack');
    const btnCancelDeletePost = document.getElementById('btnCancelDeletePost');
    const btnConfirmDeletePost = document.getElementById('btnConfirmDeletePost');

    const openDeletePostModal = (laporanId, author) => {
        if (!deletePostOverlay || !deletePostModal) return;

        deletePostModal.setAttribute('data-post-id', laporanId || '');
        deletePostModal.setAttribute('data-author', author || '');

        if (deletePostTargetId) {
            deletePostTargetId.textContent = laporanId ? (laporanId.startsWith('#') ? laporanId : `#${laporanId}`) : '#PST';
        }
        if (deletePostTargetAuthor) {
            deletePostTargetAuthor.textContent = author || '@penulis';
        }

        deletePostOverlay.classList.add('is-active');
        deletePostOverlay.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        setTimeout(() => {
            if (btnCancelDeletePost) btnCancelDeletePost.focus();
        }, 60);
    };

    const closeDeletePostModal = () => {
        if (!deletePostOverlay) return;
        deletePostOverlay.classList.remove('is-active');
        deletePostOverlay.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    document.querySelectorAll('.btn-delete-post').forEach(btn => {
        btn.addEventListener('click', () => {
            const card = btn.closest('.report-card');
            const laporanId = card ? card.getAttribute('data-id') : btn.getAttribute('data-post-id');
            const author = btn.getAttribute('data-author') || (card ? card.getAttribute('data-username') : '');
            openDeletePostModal(laporanId, author);
        });
    });

    if (btnDeletePostBack) btnDeletePostBack.addEventListener('click', closeDeletePostModal);
    if (btnCancelDeletePost) btnCancelDeletePost.addEventListener('click', closeDeletePostModal);
    if (deletePostOverlay) {
        deletePostOverlay.addEventListener('click', (e) => {
            if (e.target === deletePostOverlay) closeDeletePostModal();
        });
    }

    if (btnConfirmDeletePost) {
        btnConfirmDeletePost.addEventListener('click', () => {
            const targetLaporanId = deletePostModal.getAttribute('data-post-id');
            if (targetLaporanId) {
                submitPostAction(`${getBaseUrl()}/${targetLaporanId}/delete-post`);
            }
        });
    }

    // --------------------------------------------------------------------------
    // 9. Tombol Abaikan Laporan (Akun & Postingan)
    // --------------------------------------------------------------------------
    document.querySelectorAll('#sectionLaporanAkun .btn-ignore:not(.btn-unban)').forEach(btn => {
        btn.addEventListener('click', () => {
            const card = btn.closest('.report-card');
            const laporanId = btn.getAttribute('data-id') || (card ? card.getAttribute('data-id') : '');
            if (laporanId) {
                submitPostAction(`${getBaseUrl()}/${laporanId}/ignore`);
            }
        });
    });

    document.querySelectorAll('.btn-ignore-post').forEach(btn => {
        btn.addEventListener('click', () => {
            const card = btn.closest('.report-card');
            const laporanId = card ? card.getAttribute('data-id') : btn.getAttribute('data-post-id');
            if (laporanId) {
                submitPostAction(`${getBaseUrl()}/${laporanId}/ignore`);
            }
        });
    });

    // --------------------------------------------------------------------------
    // 10. Aksesibilitas Keyboard Global (Esc)
    // --------------------------------------------------------------------------
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (banOverlay && banOverlay.classList.contains('is-active')) closeBanModal();
            if (unbanOverlay && unbanOverlay.classList.contains('is-active')) closeUnbanModal();
            if (warnOverlay && warnOverlay.classList.contains('is-active')) closeWarnModal();
            if (hidePostOverlay && hidePostOverlay.classList.contains('is-active')) closeHidePostModal();
            if (deletePostOverlay && deletePostOverlay.classList.contains('is-active')) closeDeletePostModal();
        }
    });
});
