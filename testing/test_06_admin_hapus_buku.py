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

def test_06_hapus_data_buku(driver):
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

    # 3. Klik tombol Hapus pada buku uji hasil edit
    kartu_buku = driver.find_element(By.XPATH, "//article[@data-judul='Buku Uji Otomatis TaleMark (Edited)']")
    kartu_buku.find_element(By.CSS_SELECTOR, ".btn-hapus").click()
    time.sleep(3)

    # 4. Konfirmasi hapus
    driver.find_element(By.CSS_SELECTOR, "#formHapusBuku .tb-btn-hapus").click()
    time.sleep(4)

    assert "Buku Uji Otomatis TaleMark (Edited)" not in driver.page_source
