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

def test_08_siaran_notifikasi(driver):
    # 1. Login sebagai Admin
    driver.get("http://127.0.0.1:8000/admin/login")
    time.sleep(2)
    driver.find_element(By.ID, "email").send_keys(EMAIL_ADMIN)
    driver.find_element(By.ID, "password").send_keys(PASSWORD_ADMIN)
    driver.find_element(By.ID, "btn-submit").click()
    time.sleep(3)

    # 2. Buka halaman Siaran Notifikasi
    driver.get("http://127.0.0.1:8000/admin/siaran-notifikasi")
    time.sleep(3)
    assert "/admin/siaran-notifikasi" in driver.current_url

    # 3. Skenario 1: Kirim Notifikasi Sekarang
    driver.find_element(By.ID, "judul").send_keys("Info Pembaruan Katalog TaleMark")
    time.sleep(3)
    driver.find_element(By.ID, "isi_pesan").send_keys("Koleksi buku terbaru minggu ini sudah tersedia untuk dibaca.")
    time.sleep(3)
    Select(driver.find_element(By.ID, "jadwal")).select_by_value("sekarang")
    time.sleep(3)
    driver.find_element(By.ID, "btnSubmit").click()
    time.sleep(4)
    assert "Info Pembaruan Katalog TaleMark" in driver.page_source

    # 4. Skenario 2: Jadwalkan Pengiriman pada Tanggal Tertentu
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

    # 5. Uji filter Riwayat Notifikasi
    for filter_tab in ["terkirim", "terjadwal", "semua"]:
        driver.find_element(By.CSS_SELECTOR, f".history-tab-btn[data-filter='{filter_tab}']").click()
        time.sleep(3)
