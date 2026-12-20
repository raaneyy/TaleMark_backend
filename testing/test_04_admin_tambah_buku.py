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

def test_04_tambah_buku_manual(driver):
    # 1. Login sebagai Admin
    driver.get("http://127.0.0.1:8000/admin/login")
    time.sleep(2)
    driver.find_element(By.ID, "email").send_keys(EMAIL_ADMIN)
    driver.find_element(By.ID, "password").send_keys(PASSWORD_ADMIN)
    driver.find_element(By.ID, "btn-submit").click()
    time.sleep(3)

    # 2. Buka halaman Validasi & Tambah Buku Manual
    driver.get("http://127.0.0.1:8000/admin/validasi-buku")
    time.sleep(3)

    # 3. Buka modal Penambahan Buku
    driver.find_element(By.ID, "btnKurasiBaru").click()
    time.sleep(3)

    # 4. Isi form buku baru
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

    # 5. Simpan ke katalog
    driver.find_element(By.ID, "tbSimpan").click()
    time.sleep(4)

    assert "Buku Uji Otomatis TaleMark" in driver.page_source
