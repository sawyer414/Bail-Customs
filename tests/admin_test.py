#!/usr/bin/env python3
"""Integration checks using PHP's development server and a temporary database."""
import http.cookiejar
from contextlib import closing
import json
import os
from pathlib import Path
import re
import socket
import sqlite3
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parent.parent


def main():
    with tempfile.TemporaryDirectory() as data_dir:
        env = {**os.environ, "BAIL_DATA_DIR": data_dir}
        bootstrap = subprocess.run(
            ["php", "create-first-admin.php"], cwd=ROOT, env=env,
            input="First Admin\nfirst-admin\ncorrect horse battery\n",
            text=True, capture_output=True,
        )
        assert bootstrap.returncode == 0, bootstrap.stderr
        duplicate_bootstrap = subprocess.run(
            ["php", "create-first-admin.php"], cwd=ROOT, env=env,
            input="Other Admin\nother-admin\nanother long password\n",
            text=True, capture_output=True,
        )
        assert duplicate_bootstrap.returncode != 0
        with closing(sqlite3.connect(Path(data_dir) / "site.sqlite")) as db:
            row = db.execute("SELECT id, name, username, password_hash, created_at FROM admins").fetchone()
            assert row[0] and row[1:3] == ("First Admin", "first-admin")
            assert row[3] != "correct horse battery" and row[3].startswith("$")
            assert row[4]
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            port = sock.getsockname()[1]
        server = subprocess.Popen(
            ["php", "-S", f"127.0.0.1:{port}"],
            cwd=ROOT, env=env,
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

            assert request("create-first-admin.php")[0] == 404
            assert "Sign in" in request("admin.php")[1]
            assert post("delete-product", id="sankaku-pro")[0] == 403
            assert post("login", username="first-admin", password="incorrect password")[0] == 401
            assert post("login", username="first-admin", password="correct horse battery")[0] == 200
            status, body = request("admin.php")
            assert status == 200 and "Signed in as First Admin" in body
            new_token = re.search(r'name="csrf" value="([a-f0-9]+)"', body).group(1)
            assert new_token != token
            token = new_token
            assert post("create-admin", name="Second Admin", username="second-admin", password="second secure password")[0] == 200
            assert post("create-admin", name="Duplicate", username="SECOND-ADMIN", password="second secure password")[0] == 422
            assert post("create-admin", name="Invalid", username="bad", password="short")[0] == 422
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
            assert post("logout")[0] == 200
            status, body = request("admin.php")
            assert "Sign in" in body and "Site administration" not in body
            token = re.search(r'name="csrf" value="([a-f0-9]+)"', body).group(1)
            assert post("delete-product", id="sankaku-pro")[0] == 403
            assert post("login", username="second-admin", password="second secure password")[0] == 200
            assert "Signed in as Second Admin" in request("admin.php")[1]
            token = re.search(r'name="csrf" value="([a-f0-9]+)"', request("admin.php")[1]).group(1)
            assert post("logout")[0] == 200
            token = re.search(r'name="csrf" value="([a-f0-9]+)"', request("admin.php")[1]).group(1)
            for _ in range(5):
                assert post("login", username="second-admin", password="wrong password")[0] == 401
            assert post("login", username="second-admin", password="second secure password")[0] == 401
            with closing(sqlite3.connect(Path(data_dir) / "site.sqlite")) as db:
                db.execute("UPDATE admin_login_attempts SET expires_at = 0")
                db.commit()
            assert post("login", username="second-admin", password="second secure password")[0] == 200
            print("Admin integration checks passed.")
        finally:
            server.terminate()
            server.wait(timeout=5)


if __name__ == "__main__":
    main()
