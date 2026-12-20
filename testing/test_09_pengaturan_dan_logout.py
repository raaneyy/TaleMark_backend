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

def test_09_pengaturan_dan_logout(driver):
    # 1. Login sebagai Admin
    driver.get("http://127.0.0.1:8000/admin/login")
    time.sleep(2)
    driver.find_element(By.ID, "email").send_keys(EMAIL_ADMIN)
    driver.find_element(By.ID, "password").send_keys(PASSWORD_ADMIN)
    driver.find_element(By.ID, "btn-submit").click()
    time.sleep(3)

    # 2. Buka halaman Pengaturan Admin (/admin/profil)
    driver.get("http://127.0.0.1:8000/admin/profil")
    time.sleep(3)

    # 3. Panel Profil (Nama, Foto Profil, Nama Pengguna, Email)
    driver.find_element(By.CSS_SELECTOR, "[data-buka='profil']").click()
    time.sleep(4)
    assert driver.find_element(By.ID, "inputNama").is_displayed()
    assert driver.find_element(By.ID, "inputUsername").is_displayed()
    assert driver.find_element(By.ID, "inputEmail").is_displayed()
    driver.find_element(By.CSS_SELECTOR, "section[data-view='profil'] [data-kembali]").click()
    time.sleep(3)

    # 4. Panel Kata Sandi (Sandi Lama, Sandi Baru, Konfirmasi)
    driver.find_element(By.CSS_SELECTOR, "[data-buka='sandi']").click()
    time.sleep(3)
    driver.find_element(By.ID, "inputPasswordLama").send_keys(PASSWORD_ADMIN)
    driver.find_element(By.ID, "inputPassword").send_keys("SandiBaru123")
    driver.find_element(By.ID, "inputPasswordKonfirmasi").send_keys("SandiBaru123")
    time.sleep(4)
    driver.find_element(By.CSS_SELECTOR, "section[data-view='sandi'] [data-kembali]").click()
    time.sleep(3)

    # 5. Panel Bahasa (English -> Bahasa Indonesia)
    driver.find_element(By.CSS_SELECTOR, "[data-buka='bahasa']").click()
    time.sleep(3)
    driver.find_element(By.XPATH, "//input[@name='bahasa' and @value='en']/parent::label").click()
    time.sleep(4)

    # Jika halaman reload ke menu utama setelah ganti bahasa, buka panel bahasa lagi; jika masih terbuka, langsung klik ID
    tombol_buka_bahasa = driver.find_element(By.CSS_SELECTOR, "[data-buka='bahasa']")
    if tombol_buka_bahasa.is_displayed():
        tombol_buka_bahasa.click()
        time.sleep(3)

    driver.find_element(By.XPATH, "//input[@name='bahasa' and @value='id']/parent::label").click()
    time.sleep(4)

    # Kembali ke menu utama pengaturan jika panel bahasa masih terbuka
    tombol_kembali_bahasa = driver.find_element(By.CSS_SELECTOR, "section[data-view='bahasa'] [data-kembali]")
    if tombol_kembali_bahasa.is_displayed():
        tombol_kembali_bahasa.click()
        time.sleep(3)

    # 6. Keluar Akun (Logout)
    driver.find_element(By.ID, "btnLogout").click()
    time.sleep(3)
    driver.find_element(By.CSS_SELECTOR, "#modalLogout .profil-btn-keluar").click()
    time.sleep(4)

    assert "/admin/login" in driver.current_url
