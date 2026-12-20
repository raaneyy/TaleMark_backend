import pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
import time

EMAIL_ADMIN = "mahtuahagustina49@gmail.com"

@pytest.fixture(scope="module")
def driver():
    driver = webdriver.Chrome()
    driver.maximize_window()
    yield driver
    driver.quit()

def test_01_lupa_password(driver):
    # 1. Buka halaman login admin
    driver.get("http://127.0.0.1:8000/admin/login")
    time.sleep(3)

    # 2. Klik tautan "Lupa?"
    driver.find_element(By.CSS_SELECTOR, "a.link-forgot").click()
    time.sleep(3)
    assert "/lupa-password" in driver.current_url

    # 3. Isi email admin & kirim tautan reset
    driver.find_element(By.NAME, "email").send_keys(EMAIL_ADMIN)
    time.sleep(3)
    driver.find_element(By.XPATH, "//button[@type='submit']").click()
    time.sleep(4)

    assert "/lupa-password" in driver.current_url
