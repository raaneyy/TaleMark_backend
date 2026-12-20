import pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
import time

EMAIL_ADMIN = "mahtuahagustina49@gmail.com"
PASSWORD_ADMIN = "TaleMark123"

@pytest.fixture(scope="module")
def driver():
    driver = webdriver.Chrome()
    driver.maximize_window()
    yield driver
    driver.quit()

def test_05_ubah_data_buku(driver):
    # 1. Login sebagai Admin
    driver.get("http://127.0.0.1:8000/admin/login")
    time.sleep(2)
    driver.find_element(By.ID, "email").send_keys(EMAIL_ADMIN)
    driver.find_element(By.ID, "password").send_keys(PASSWORD_ADMIN)
    driver.find_element(By.ID, "btn-submit").click()
    time.sleep(3)

    # 2. Buka halaman Validasi Buku
    driver.get("http://127.0.0.1:8000/admin/validasi-buku")
    time.sleep(3)

    # 3. Klik tombol Edit pada buku uji
    kartu_buku = driver.find_element(By.XPATH, "//article[@data-judul='Buku Uji Otomatis TaleMark']")
    kartu_buku.find_element(By.CSS_SELECTOR, ".btn-edit").click()
    time.sleep(3)

    # 4. Ubah judul dan jumlah halaman
    judul_input = driver.find_element(By.ID, "tbJudul")
    judul_input.clear()
    judul_input.send_keys("Buku Uji Otomatis TaleMark (Edited)")
    time.sleep(3)

    halaman_input = driver.find_element(By.ID, "tbHalaman")
    halaman_input.clear()
    halaman_input.send_keys("300")
    time.sleep(3)

    # 5. Simpan perubahan
    driver.find_element(By.ID, "tbSimpan").click()
    time.sleep(4)

    assert "Buku Uji Otomatis TaleMark (Edited)" in driver.page_source
