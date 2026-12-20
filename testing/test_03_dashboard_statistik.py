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

def test_03_dashboard_statistik(driver):
    # 1. Login sebagai Admin
    driver.get("http://127.0.0.1:8000/admin/login")
    time.sleep(2)
    driver.find_element(By.ID, "email").send_keys(EMAIL_ADMIN)
    driver.find_element(By.ID, "password").send_keys(PASSWORD_ADMIN)
    driver.find_element(By.ID, "btn-submit").click()
    time.sleep(3)
    assert "/admin/dashboard" in driver.current_url

    # 2. Filter Grafik Pengguna (Bulan -> Tahun -> Minggu)
    for periode in ["bulan", "tahun", "minggu"]:
        driver.find_element(
            By.CSS_SELECTOR,
            f".chart-filter[data-chart='pengguna'] .chart-filter-btn[data-periode='{periode}']"
        ).click()
        time.sleep(3)

    # 3. Buka Detail Log Analitik Pengguna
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

    # 4. Filter Grafik Buku (Bulan -> Tahun -> Minggu)
    for periode in ["bulan", "tahun", "minggu"]:
        driver.find_element(
            By.CSS_SELECTOR,
            f".chart-filter[data-chart='buku'] .chart-filter-btn[data-periode='{periode}']"
        ).click()
        time.sleep(3)

    # 5. Buka Detail Log Analitik Buku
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
