import pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import Select
import time

EMAIL_ADMIN = "mahtuahagustina49@gmail.com"
PASSWORD_ADMIN = "TaleMark123"

# Satu sesi browser Chrome untuk menjalankan seluruh skenario dari awal sampai logout
@pytest.fixture(scope="module")
def driver():
    driver = webdriver.Chrome()
    driver.maximize_window()
    yield driver
    driver.quit()

# 1. LUPA PASSWORD
def test_01_lupa_password(driver):
    driver.get("http://127.0.0.1:8000/admin/login")
    time.sleep(3)

    driver.find_element(By.CSS_SELECTOR, "a.link-forgot").click()
    time.sleep(3)
    assert "/lupa-password" in driver.current_url

    driver.find_element(By.NAME, "email").send_keys(EMAIL_ADMIN)
    time.sleep(3)
    driver.find_element(By.XPATH, "//button[@type='submit']").click()
    time.sleep(4)
    assert "/lupa-password" in driver.current_url

# 2. LOGIN ADMIN (Satu kali login untuk seluruh modul berikutnya)
def test_02_admin_login(driver):
    driver.get("http://127.0.0.1:8000/admin/login")
    time.sleep(3)

    driver.find_element(By.ID, "email").send_keys(EMAIL_ADMIN)
    time.sleep(2)
    driver.find_element(By.ID, "password").send_keys(PASSWORD_ADMIN)
    time.sleep(2)
    driver.find_element(By.ID, "btn-submit").click()
    time.sleep(4)

    assert "/admin/dashboard" in driver.current_url

# 3. DASHBOARD & STATISTIK (Filter Minggu/Bulan/Tahun & Detail Log Analitik)
def test_03_dashboard_statistik(driver):
    # Filter Grafik Pengguna
    for periode in ["bulan", "tahun", "minggu"]:
        driver.find_element(
            By.CSS_SELECTOR,
            f".chart-filter[data-chart='pengguna'] .chart-filter-btn[data-periode='{periode}']"
        ).click()
        time.sleep(3)

    # Detail Log Analitik Pengguna
    driver.find_element(By.CSS_SELECTOR, "a.chart-info-link[data-log='pengguna']").click()
    time.sleep(4)
    for periode in ["bulan", "tahun", "minggu"]:
        driver.find_element(
            By.CSS_SELECTOR,
            f"#logPeriode .chart-filter-btn[data-periode='{periode}']"
        ).click()
        time.sleep(3)
    driver.find_element(By.CSS_SELECTOR, "#detail-log .log-close").click()
    time.sleep(3)

    # Filter Grafik Buku
    for periode in ["bulan", "tahun", "minggu"]:
        driver.find_element(
            By.CSS_SELECTOR,
            f".chart-filter[data-chart='buku'] .chart-filter-btn[data-periode='{periode}']"
        ).click()
        time.sleep(3)

    # Detail Log Analitik Buku
    driver.find_element(By.CSS_SELECTOR, "a.chart-info-link[data-log='buku']").click()
    time.sleep(4)
    for periode in ["bulan", "tahun", "minggu"]:
        driver.find_element(
            By.CSS_SELECTOR,
            f"#logPeriode .chart-filter-btn[data-periode='{periode}']"
        ).click()
        time.sleep(3)
    driver.find_element(By.CSS_SELECTOR, "#detail-log .log-close").click()
    time.sleep(3)

# 4. VALIDASI BUKU - TAMBAH BUKU MANUAL (CREATE)
def test_04_tambah_buku_manual(driver):
    driver.find_element(By.XPATH, "//a[contains(@href, '/admin/validasi-buku')]").click()
    time.sleep(3)

    driver.find_element(By.ID, "btnKurasiBaru").click()
    time.sleep(3)

    driver.find_element(By.ID, "tbJudul").send_keys("Buku Uji Otomatis TaleMark")
    driver.find_element(By.ID, "tbPenulis").send_keys("Tim PBL TRPL314")
    driver.find_element(By.ID, "tbPenerbit").send_keys("Polibatam Press")
    driver.find_element(By.ID, "tbIsbn").send_keys("9786029998881")
    Select(driver.find_element(By.ID, "tbKategori")).select_by_value("Sains & Teknologi")
    Select(driver.find_element(By.ID, "tbFormat")).select_by_value("Paperback")
    driver.find_element(By.ID, "tbCountry").send_keys("Indonesia")
    driver.find_element(By.ID, "tbHalaman").send_keys("250")
    driver.find_element(By.ID, "tbTahun").send_keys("2026")
    driver.find_element(By.ID, "tbSinopsis").send_keys("Sinopsis buku uji coba system testing dengan Pytest dan Selenium.")
    time.sleep(4)

    driver.find_element(By.ID, "tbSimpan").click()
    time.sleep(4)
    assert "Buku Uji Otomatis TaleMark" in driver.page_source

# 5. VALIDASI BUKU - UBAH DATA BUKU (UPDATE)
def test_05_ubah_data_buku(driver):
    kartu_buku = driver.find_element(By.XPATH, "//article[@data-judul='Buku Uji Otomatis TaleMark']")
    kartu_buku.find_element(By.CSS_SELECTOR, ".btn-edit").click()
    time.sleep(3)

    judul_input = driver.find_element(By.ID, "tbJudul")
    judul_input.clear()
    judul_input.send_keys("Buku Uji Otomatis TaleMark (Edited)")
    time.sleep(3)

    halaman_input = driver.find_element(By.ID, "tbHalaman")
    halaman_input.clear()
    halaman_input.send_keys("300")
    time.sleep(3)

    driver.find_element(By.ID, "tbSimpan").click()
    time.sleep(4)
    assert "Buku Uji Otomatis TaleMark (Edited)" in driver.page_source

# 6. VALIDASI BUKU - HAPUS DATA BUKU (DELETE)
def test_06_hapus_data_buku(driver):
    kartu_buku = driver.find_element(By.XPATH, "//article[@data-judul='Buku Uji Otomatis TaleMark (Edited)']")
    kartu_buku.find_element(By.CSS_SELECTOR, ".btn-hapus").click()
    time.sleep(3)

    driver.find_element(By.CSS_SELECTOR, "#formHapusBuku .tb-btn-hapus").click()
    time.sleep(4)
    assert "Buku Uji Otomatis TaleMark (Edited)" not in driver.page_source

# 7. LAPORAN & MODERASI (Laporan Akun & Laporan Postingan)
def test_07_laporan_akun_dan_postingan(driver):
    driver.find_element(By.XPATH, "//a[contains(@href, '/admin/laporan-akun')]").click()
    time.sleep(3)
    assert "/admin/laporan-akun" in driver.current_url

    # Tab Laporan Akun
    driver.find_element(By.ID, "tabLaporanAkun").click()
    time.sleep(3)

    Select(driver.find_element(By.ID, "selectRisiko")).select_by_value("TINGGI")
    time.sleep(3)
    Select(driver.find_element(By.ID, "selectRisiko")).select_by_value("semua")
    time.sleep(3)

    tombol_warn = driver.find_elements(By.CSS_SELECTOR, "#sectionLaporanAkun .btn-warn")
    if tombol_warn:
        tombol_warn[0].click()
        time.sleep(3)
        driver.find_element(By.ID, "warnMessage").send_keys("Peringatan pelanggaran pedoman komunitas TaleMark.")
        time.sleep(3)
        driver.find_element(By.ID, "btnCancelWarn").click()
        time.sleep(3)

    tombol_ban = driver.find_elements(By.CSS_SELECTOR, "#sectionLaporanAkun .btn-ban")
    if tombol_ban:
        tombol_ban[0].click()
        time.sleep(3)
        driver.find_element(By.ID, "banDate").send_keys("31-12-2026")
        driver.find_element(By.ID, "banTime").send_keys("23:59")
        time.sleep(3)
        driver.find_element(By.ID, "banPermanent").click()
        time.sleep(3)
        driver.find_element(By.ID, "banPermanent").click()
        time.sleep(3)
        driver.find_element(By.ID, "btnBanBack").click()
        time.sleep(3)

    # Tab Laporan Postingan
    driver.find_element(By.ID, "tabLaporanPostingan").click()
    time.sleep(3)

    tombol_hide = driver.find_elements(By.CSS_SELECTOR, "#sectionLaporanPostingan .btn-hide-post")
    if tombol_hide:
        tombol_hide[0].click()
        time.sleep(3)
        driver.find_element(By.ID, "btnCancelHidePost").click()
        time.sleep(3)

    tombol_del = driver.find_elements(By.CSS_SELECTOR, "#sectionLaporanPostingan .btn-delete-post")
    if tombol_del:
        tombol_del[0].click()
        time.sleep(3)
        driver.find_element(By.ID, "btnCancelDeletePost").click()
        time.sleep(3)

# 8. SIARAN NOTIFIKASI (Kirim Sekarang & Jadwal Tanggal Tertentu)
def test_08_siaran_notifikasi(driver):
    driver.find_element(By.XPATH, "//a[contains(@href, '/admin/siaran-notifikasi')]").click()
    time.sleep(3)
    assert "/admin/siaran-notifikasi" in driver.current_url

    # Skenario 1: Kirim Sekarang
    driver.find_element(By.ID, "judul").send_keys("Info Pembaruan Katalog TaleMark")
    time.sleep(3)
    driver.find_element(By.ID, "isi_pesan").send_keys("Koleksi buku terbaru minggu ini sudah tersedia untuk dibaca.")
    time.sleep(3)
    Select(driver.find_element(By.ID, "jadwal")).select_by_value("sekarang")
    time.sleep(3)
    driver.find_element(By.ID, "btnSubmit").click()
    time.sleep(4)
    assert "Info Pembaruan Katalog TaleMark" in driver.page_source

    # Skenario 2: Jadwalkan Tanggal Tertentu
    driver.find_element(By.ID, "judul").send_keys("Pengumuman Hari Membaca Nasional")
    time.sleep(3)
    driver.find_element(By.ID, "isi_pesan").send_keys("Jangan lewatkan tantangan membaca 30 menit setiap hari!")
    time.sleep(3)
    Select(driver.find_element(By.ID, "jadwal")).select_by_value("jadwalkan")
    time.sleep(3)
    driver.execute_script("document.getElementById('tanggal').value = '2026-12-31';")
    driver.execute_script("document.getElementById('jam').value = '09:00';")
    time.sleep(3)
    driver.find_element(By.ID, "btnSubmit").click()
    time.sleep(4)
    assert "Pengumuman Hari Membaca Nasional" in driver.page_source

    # Filter Riwayat Notifikasi
    for filter_tab in ["terkirim", "terjadwal", "semua"]:
        driver.find_element(By.CSS_SELECTOR, f".history-tab-btn[data-filter='{filter_tab}']").click()
        time.sleep(3)

# 9. PENGATURAN ADMIN (Profil, Kata Sandi, Bahasa) & LOGOUT
def test_09_pengaturan_dan_logout(driver):
    driver.find_element(By.XPATH, "//a[contains(@href, '/admin/profil')]").click()
    time.sleep(3)

    # Panel Profil
    driver.find_element(By.CSS_SELECTOR, "[data-buka='profil']").click()
    time.sleep(4)
    assert driver.find_element(By.ID, "inputNama").is_displayed()
    assert driver.find_element(By.ID, "inputUsername").is_displayed()
    assert driver.find_element(By.ID, "inputEmail").is_displayed()
    driver.find_element(By.CSS_SELECTOR, "section[data-view='profil'] [data-kembali]").click()
    time.sleep(3)

    # Panel Kata Sandi
    driver.find_element(By.CSS_SELECTOR, "[data-buka='sandi']").click()
    time.sleep(3)
    driver.find_element(By.ID, "inputPasswordLama").send_keys(PASSWORD_ADMIN)
    driver.find_element(By.ID, "inputPassword").send_keys("SandiBaru123")
    driver.find_element(By.ID, "inputPasswordKonfirmasi").send_keys("SandiBaru123")
    time.sleep(4)
    driver.find_element(By.CSS_SELECTOR, "section[data-view='sandi'] [data-kembali]").click()
    time.sleep(3)

    # Panel Bahasa (English -> Bahasa Indonesia)
    driver.find_element(By.CSS_SELECTOR, "[data-buka='bahasa']").click()
    time.sleep(3)
    driver.find_element(By.XPATH, "//input[@name='bahasa' and @value='en']/parent::label").click()
    time.sleep(4)

    tombol_buka_bahasa = driver.find_element(By.CSS_SELECTOR, "[data-buka='bahasa']")
    if tombol_buka_bahasa.is_displayed():
        tombol_buka_bahasa.click()
        time.sleep(3)

    driver.find_element(By.XPATH, "//input[@name='bahasa' and @value='id']/parent::label").click()
    time.sleep(4)

    tombol_kembali_bahasa = driver.find_element(By.CSS_SELECTOR, "section[data-view='bahasa'] [data-kembali]")
    if tombol_kembali_bahasa.is_displayed():
        tombol_kembali_bahasa.click()
        time.sleep(3)

    # Keluar Akun (Logout)
    driver.find_element(By.ID, "btnLogout").click()
    time.sleep(3)
    driver.find_element(By.CSS_SELECTOR, "#modalLogout .profil-btn-keluar").click()
    time.sleep(4)

    assert "/admin/login" in driver.current_url
