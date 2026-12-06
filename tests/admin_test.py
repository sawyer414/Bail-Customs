#!/usr/bin/env python3
"""Integration checks using PHP's development server and a temporary database."""
import http.cookiejar
import json
import os
from pathlib import Path
import re
import socket
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parent.parent


def main():
    with tempfile.TemporaryDirectory() as data_dir:
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            port = sock.getsockname()[1]
        server = subprocess.Popen(
            ["php", "-S", f"127.0.0.1:{port}"],
            cwd=ROOT, env={**os.environ, "BAIL_DATA_DIR": data_dir},
            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
        )
        try:
            opener = urllib.request.build_opener(
                urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar())
            )
            base = f"http://127.0.0.1:{port}/"

            def request(path, fields=None):
                body = None if fields is None else urllib.parse.urlencode(fields).encode()
                try:
                    with opener.open(base + path, data=body, timeout=3) as response:
                        return response.status, response.read().decode()
                except urllib.error.HTTPError as error:
                    return error.code, error.read().decode()

            for attempt in range(50):
                try:
                    status, body = request("site-data.php")
                    break
                except urllib.error.URLError:
                    if attempt == 49:
                        raise
                    time.sleep(0.1)
            assert status == 200
            assert len(json.loads(body)["products"]) == 2
            token = re.search(r'name="csrf" value="([a-f0-9]+)"', request("admin.php")[1]).group(1)

            def post(action, **fields):
                return request("admin.php", {"csrf": token, "action": action, **fields})

            assert request("admin.php", {"csrf": "bad", "action": "delete-product", "id": "sankaku-pro"})[0] == 403
            product = dict(id="", name="Example <test>", series="Test", description="Hello",
                           image="images/../bad", price="12.34")
            assert post("save-product", **product)[0] == 422
            product["image"] = "images/MiniLogo.JPG"
            product["price"] = "12.345"
            assert post("save-product", **product)[0] == 422
            product["price"] = "12.34"
            assert post("save-product", **product)[0] == 200
            item = json.loads(request("site-data.php")[1])["products"][-1]
            assert item["price_text"] == "$12.34"
            assert "Example &lt;test&gt;" in request(item["url"])[1]
            product.update(id=item["id"], name="Changed", price="0")
            assert post("save-product", **product)[0] == 200
            assert json.loads(request("site-data.php")[1])["products"][-1]["price_text"] == "$0.00"

            assert post("save-page", id="", title="About", content="<script>bad</script>")[0] == 200
            page = json.loads(request("site-data.php")[1])["pages"][0]
            page_url = "page.php?id=" + page["id"]
            assert "&lt;script&gt;bad&lt;/script&gt;" in request(page_url)[1]
            assert post("delete-page", id=page["id"])[0] == 200
            assert request(page_url)[0] == 404
            assert post("delete-product", id=item["id"])[0] == 200
            assert request(item["url"])[0] == 404
            assert post("delete-product", id="carbon-honey")[0] == 200
            assert [p["id"] for p in json.loads(request("site-data.php")[1])["products"]] == ["sankaku-pro"]
            print("Admin integration checks passed.")
        finally:
            server.terminate()
            server.wait(timeout=5)


if __name__ == "__main__":
    main()
