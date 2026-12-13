import os
import time
import pytest
from PIL import Image
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.remote.file_detector import LocalFileDetector

APP = os.environ.get("APP_URL", "http://localhost")
SEL = os.environ.get("SELENIUM_URL", "http://localhost:4444")
HERE = os.path.dirname(os.path.abspath(__file__))


@pytest.fixture
def driver():
    opts = webdriver.ChromeOptions()
    opts.add_argument("--no-sandbox")
    opts.add_argument("--disable-dev-shm-usage")
    d = None
    for _ in range(10):
        try:
            d = webdriver.Remote(command_executor=SEL, options=opts)
            break
        except Exception:
            time.sleep(5)
    assert d is not None, "Could not connect to Selenium"
    d.file_detector = LocalFileDetector()
    d.set_window_size(1280, 1600)
    d.implicitly_wait(5)
    d.set_page_load_timeout(60)
    yield d
    d.quit()


def upload(driver, path):
    driver.get(APP + "/index.php")
    el = driver.find_element(By.ID, "leaf")
    driver.execute_script("arguments[0].classList.remove('d-none')", el)
    el.send_keys(path)
    driver.execute_script("document.getElementById('uploadForm').submit()")


def test_home_page_loads(driver):
    driver.get(APP + "/index.php")
    print("URL:", driver.current_url)
    print("SOURCE:", driver.page_source[:500])
    assert "Plant Disease Detector" in driver.title


def test_compare_page_shows_models(driver):
    driver.get(APP + "/compare.php")
    body = driver.find_element(By.TAG_NAME, "body").text
    assert "Model Accuracy Comparison" in body
    assert "CNN" in body


def test_leaf_upload_gives_result(driver):
    upload(driver, os.path.join(HERE, "leaf.jpg"))
    WebDriverWait(driver, 90).until(lambda d: "result.php" in d.current_url)
    body = driver.find_element(By.TAG_NAME, "body").text
    assert "Detected Disease" in body


def test_non_leaf_is_rejected(driver, tmp_path):
    fake = tmp_path / "fake.png"
    Image.new("RGB", (300, 300), (128, 128, 128)).save(fake)
    upload(driver, str(fake))
    WebDriverWait(driver, 60).until(
        lambda d: "Invalid" in d.find_element(By.TAG_NAME, "body").text
    )
    assert "result.php" not in driver.current_url


def test_history_page_loads(driver):
    driver.get(APP + "/history.php")
    assert "Scan History" in driver.find_element(By.TAG_NAME, "body").text


