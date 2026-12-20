import pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import Select
import time

EMAIL_ADMIN = "mahtuahagustina49@gmail.com"
PASSWORD_ADMIN = "TaleMark123"

@pytest.fixture(scope="module")
def driver():
    driver = webdriver.Chrome()
    driver.maximize_window()
    yield driver
    driver.quit()

def test_07_laporan_akun_dan_postingan(driver):
    # 1. Login Admin
    driver.get("http://127.0.0.1:8000/admin/login")
    time.sleep(2)
    driver.find_element(By.ID, "email").send_keys(EMAIL_ADMIN)
    driver.find_element(By.ID, "password").send_keys(PASSWORD_ADMIN)
    driver.find_element(By.ID, "btn-submit").click()
    time.sleep(3)

    # 2. Buka halaman Laporan Akun & Tinjau Komunitas
    driver.get("http://127.0.0.1:8000/admin/laporan-akun")
    time.sleep(3)
    assert "/admin/laporan-akun" in driver.current_url

    # 3. Tab Laporan Akun: Filter risiko, modal Warning, dan modal Banned (sementara & permanen)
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

    # 4. Tab Laporan Postingan: Modal Sembunyikan & Hapus Postingan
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
