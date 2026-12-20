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

def test_02_admin_login(driver):
    # 1. Buka halaman login admin
    driver.get("http://127.0.0.1:8000/admin/login")
    time.sleep(3)

    # 2. Isi email & password admin
    driver.find_element(By.ID, "email").send_keys(EMAIL_ADMIN)
    time.sleep(3)
    driver.find_element(By.ID, "password").send_keys(PASSWORD_ADMIN)
    time.sleep(3)

    # 3. Klik tombol Masuk
    driver.find_element(By.ID, "btn-submit").click()
    time.sleep(4)

    assert "/admin/dashboard" in driver.current_url, f"Login gagal! URL: {driver.current_url}"
