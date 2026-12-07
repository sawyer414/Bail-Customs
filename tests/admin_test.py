#!/usr/bin/env python3
"""Integration checks using PHP and two dedicated, empty MySQL databases."""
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
    generated = subprocess.run(
        ["php", "hash-password.php"], cwd=ROOT, input="example test password\n",
        text=True, capture_output=True,
    )
    assert generated.returncode == 0 and generated.stdout.strip().startswith("$")
    verified = subprocess.run(
        ["php", "-r", 'exit(password_verify("example test password", trim(stream_get_contents(STDIN))) ? 0 : 1);'],
        cwd=ROOT, input=generated.stdout, text=True, capture_output=True,
    )
    assert verified.returncode == 0
    invalid = subprocess.run(
        ["php", "hash-password.php"], cwd=ROOT, input="short\n",
        text=True, capture_output=True,
    )
    assert invalid.returncode != 0 and not invalid.stdout
    test_db = os.environ.get("BAIL_TEST_DB_NAME")
    migration_db = os.environ.get("BAIL_TEST_MIGRATION_DB_NAME")
    if not test_db or not migration_db or test_db == migration_db:
        raise RuntimeError("Set distinct BAIL_TEST_DB_NAME and BAIL_TEST_MIGRATION_DB_NAME to empty test databases.")
    env = {**os.environ, "BAIL_DB_NAME": test_db}
    migration_env = {**env, "BAIL_DB_NAME": migration_db}

    def sql(code, environment):
        result = subprocess.run(
            ["php", "-r", "require 'db_connect.php'; $db = database(false); " + code],
            cwd=ROOT, env=environment, text=True, capture_output=True,
        )
        assert result.returncode == 0, result.stderr
        return result.stdout

    for db_env in (env, migration_env):
        count = sql('echo $db->query("SELECT (SELECT COUNT(*) FROM site_meta WHERE name = \'site-initialized\') + (SELECT COUNT(*) FROM products) + (SELECT COUNT(*) FROM pages) + (SELECT COUNT(*) FROM admins) + (SELECT COUNT(*) FROM admin_login_attempts)")->fetchColumn();', db_env)
        if count != "0":
            raise RuntimeError("Test databases must be empty and not previously initialized.")
    with tempfile.TemporaryDirectory() as data_dir:
        invalid_source = Path(data_dir) / "invalid.sqlite"
        with closing(sqlite3.connect(invalid_source)) as db:
            db.execute("CREATE TABLE products (id TEXT)")
            db.commit()
        failed_migration = subprocess.run(
            ["php", "migrate-sqlite-to-mysql.php", str(invalid_source)], cwd=ROOT, env=env,
            text=True, capture_output=True,
        )
        assert failed_migration.returncode != 0
        assert sql('echo $db->query("SELECT COUNT(*) FROM site_meta WHERE name = \'site-initialized\'")->fetchColumn();', env) == "0"
        source = Path(data_dir) / "site.sqlite"
        hashed = subprocess.run(
            ["php", "-r", "echo password_hash('migrated test password', PASSWORD_DEFAULT);"],
            cwd=ROOT, env=env, text=True, capture_output=True, check=True,
        ).stdout
        with closing(sqlite3.connect(source)) as db:
            db.executescript("""
                CREATE TABLE products (id TEXT PRIMARY KEY, name TEXT, series TEXT, description TEXT, image TEXT, price_cents INTEGER);
                CREATE TABLE pages (id TEXT PRIMARY KEY, title TEXT, content TEXT);
                CREATE TABLE admins (id INTEGER PRIMARY KEY, name TEXT, username TEXT, password_hash TEXT, created_at TEXT);
                INSERT INTO products VALUES ('old-product', 'Old product', 'Old', 'Description', '', 1250);
                INSERT INTO pages VALUES ('old-page', 'Old page', 'Content');
            """)
            db.execute("INSERT INTO admins VALUES (?, ?, ?, ?, ?)", (7, "Old admin", "old-admin", hashed, "2024-01-02 03:04:05"))
            db.commit()
        migration = subprocess.run(
            ["php", "migrate-sqlite-to-mysql.php", str(source)], cwd=ROOT, env=migration_env,
            text=True, capture_output=True,
        )
        assert migration.returncode == 0, migration.stderr
        migrated = json.loads(sql('echo json_encode([$db->query("SELECT id, name FROM products")->fetchAll(), $db->query("SELECT id, title FROM pages")->fetchAll(), $db->query("SELECT id, username, password_hash, created_at FROM admins")->fetchAll()]);', migration_env))
        assert migrated[0][0]["id"] == "old-product"
        assert migrated[1][0]["id"] == "old-page"
        assert int(migrated[2][0]["id"]) == 7 and migrated[2][0]["password_hash"] == hashed
        assert migrated[2][0]["created_at"] == "2024-01-02 03:04:05"
        assert sql('require "auth.php"; echo loginAdmin($db, "old-admin", "migrated test password", "test-address");', migration_env) == "7"
        assert subprocess.run(["php", "migrate-sqlite-to-mysql.php", str(source)], cwd=ROOT, env=migration_env, capture_output=True).returncode != 0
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
        row = json.loads(sql('echo json_encode($db->query("SELECT id, name, username, password_hash, created_at FROM admins")->fetch());', env))
        assert row["id"] and row["name"] == "First Admin" and row["username"] == "first-admin"
        assert row["password_hash"] != "correct horse battery" and row["password_hash"].startswith("$")
        assert row["created_at"]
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
            assert request("hash-password.php")[0] == 404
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
            assert post("delete-product", id="carbon-honey-thin")[0] == 200
            assert post("delete-product", id="carbon-honey-medium")[0] == 200
            assert post("delete-product", id="carbon-honey-thick")[0] == 200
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
            sql('$db->exec("UPDATE admin_login_attempts SET expires_at = 0");', env)
            assert post("login", username="second-admin", password="second secure password")[0] == 200
            print("Admin integration checks passed.")
        finally:
            server.terminate()
            server.wait(timeout=5)


if __name__ == "__main__":
    main()
