"""Integration checks. Only run with a dedicated disposable database."""
import base64
import http.cookiejar
import os
import re
import secrets
import subprocess
import unittest
import urllib.error
import urllib.parse
import urllib.request

BASE = os.environ.get("PG_TEST_URL", "http://127.0.0.1:8000").rstrip("/")
PASSWORD = "test-" + secrets.token_hex(16)


class Client:
    def __init__(self):
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))

    def request(self, path, data=None, body=None, content_type=None):
        if data is not None:
            body = urllib.parse.urlencode(data).encode()
        headers = {"Content-Type": content_type} if content_type else {}
        req = urllib.request.Request(BASE + "/" + path.lstrip("/"), data=body, headers=headers)
        try:
            with self.opener.open(req, timeout=10) as res:
                return res.status, res.geturl(), res.read(), res.headers
        except urllib.error.HTTPError as res:
            return res.code, res.geturl(), res.read(), res.headers

    def token(self, page):
        status, _, body, _ = self.request(page)
        assert status == 200, (page, status)
        match = re.search(rb'name="csrf_token" value="([0-9a-f]{64})"', body)
        assert match, f"No CSRF token at {page}"
        return match.group(1).decode()

    def session(self):
        return next(c.value for c in self.jar if c.name == "pg_session")

    def register(self, name):
        token = self.token("register.php")
        old_session = self.session()
        response = self.request("register.php", {
            "csrf_token": token, "username": name, "name": name,
            "email": name + "@example.invalid", "password": PASSWORD,
            "confirm_password": PASSWORD,
        })
        assert response[0] == 200 and "dashboard.php" in response[1], response[:2]
        assert self.session() != old_session, "Session was not rotated"
        return response


class Smoke(unittest.TestCase):
    def test_end_to_end(self):
        self.assertEqual(os.environ.get("PG_TEST_DISPOSABLE"), "1", "Confirm disposable DB")
        prefix = "test_" + secrets.token_hex(5)
        citizen, stranger, admin = Client(), Client(), Client()
        guest = Client()
        status, url, _, _ = guest.request("dashboard.php")
        self.assertEqual(status, 200)
        self.assertIn("login.php", url)
        self.assertEqual(guest.request("config.php")[0], 404)
        self.assertEqual(guest.request("grievance_tracker.sql")[0], 404)
        self.assertEqual(guest.request("login.php", {"username": "nobody", "password": PASSWORD})[0], 403)

        citizen.register(prefix)
        stranger.register(prefix + "_other")
        self.assertEqual(citizen.request("dashboard.php?tab=admin")[0], 403)

        token = citizen.token("dashboard.php?tab=file-grievance")
        grievance = {"category": "road", "description": "Synthetic integration test", "location": prefix,
                     "submit_grievance": "1"}
        self.assertEqual(citizen.request("dashboard.php?tab=file-grievance", grievance)[0], 403)
        grievance["csrf_token"] = token
        # Invalid form submissions preserve safe text and do not insert a case.
        invalid = dict(grievance, category="invalid", description="Draft <test>", location="Draft location")
        status, _, body, _ = citizen.request("dashboard.php?tab=file-grievance", invalid)
        self.assertEqual(status, 200)
        self.assertIn(b"Enter a valid category", body)
        self.assertIn(b"Draft &lt;test&gt;", body)
        self.assertIn(b'value="Draft location"', body)
        self.assertNotIn(b"Draft location", citizen.request("dashboard.php?tab=my-grievances")[2])
        grievance["csrf_token"] = citizen.token("dashboard.php?tab=file-grievance")
        # Exercise real multipart evidence uploads with a tiny synthetic PNG.
        png = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X1BoAAAAASUVORK5CYII=")
        boundary = "test-boundary-" + secrets.token_hex(8)
        parts = []
        for key, value in grievance.items():
            parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode())
        parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="image"; filename="sample.png"\r\nContent-Type: image/png\r\n\r\n'.encode() + png + b"\r\n")
        parts.append(f'--{boundary}--\r\n'.encode())
        status, _, body, _ = citizen.request("dashboard.php?tab=file-grievance", body=b"".join(parts),
                                               content_type="multipart/form-data; boundary=" + boundary)
        self.assertEqual(status, 200)
        self.assertIn(b"submitted successfully", body)
        _, _, body, _ = citizen.request("dashboard.php?tab=my-grievances")
        link = re.search(rb'view-grievance\.php\?id=(\d+)', body)
        self.assertIsNotNone(link)
        case_id = link.group(1).decode()
        detail = "view-grievance.php?id=" + case_id
        evidence = "evidence.php?id=" + case_id
        link_bytes = detail.encode()
        listing = "dashboard.php?tab=my-grievances"
        self.assertIn(b'Apply filters', citizen.request(listing)[2])
        self.assertIn(link_bytes, citizen.request(listing + "&status=pending&category=road&search=" + prefix)[2])
        self.assertNotIn(link_bytes, citizen.request(listing + "&status=resolved")[2])
        self.assertNotIn(link_bytes, citizen.request(listing + "&category=water")[2])
        self.assertIn(link_bytes, citizen.request(listing + "&status=unknown")[2])
        self.assertNotIn(link_bytes, stranger.request(listing)[2])
        self.assertEqual(stranger.request(detail)[0], 404)
        self.assertEqual(stranger.request(evidence)[0], 404)
        self.assertEqual(citizen.request(evidence)[0], 200)
        self.assertEqual(citizen.request(detail, {
            "csrf_token": citizen.token(detail), "comment": "unauthorized",
            "status": "resolved", "department": "other"})[0], 403)

        # Provision an administrator via the actual CLI command.
        admin_command = ["php"]
        if os.environ.get("PG_TEST_ADMIN_VIA_COMPOSE") == "1":
            admin_command = ["docker", "compose", "exec", "-T", "app", "php"]
        subprocess.run(admin_command + ["scripts/create-admin.php", prefix + "_admin",
                        prefix + "_admin@example.invalid"], input=PASSWORD + "\n", text=True, check=True)
        token = admin.token("login.php")
        status, url, _, _ = admin.request("login.php", {
            "csrf_token": token, "username": prefix + "_admin", "password": PASSWORD})
        self.assertEqual(status, 200)
        self.assertIn("dashboard.php", url)
        admin_list = admin.request("dashboard.php?tab=admin")
        self.assertEqual(admin_list[0], 200)
        self.assertIn(link_bytes, admin_list[2])
        self.assertNotIn(link_bytes, admin.request("dashboard.php?tab=my-grievances")[2])
        self.assertNotIn(link_bytes, admin.request("dashboard.php?tab=overview")[2])
        self.assertEqual(admin.request(evidence)[0], 200)
        token = admin.token(detail)
        status, _, body, _ = admin.request(detail, {
            "csrf_token": token, "comment": "Synthetic resolution", "status": "resolved",
            "department": "public-works"})
        self.assertEqual(status, 200)
        self.assertIn(b"Synthetic resolution", body)
        self.assertIn(b"Synthetic resolution", citizen.request(detail)[2])

        self.assertEqual(citizen.request("logout.php")[0], 405)
        self.assertEqual(citizen.request("logout.php", {})[0], 403)
        token = citizen.token("dashboard.php")
        status, url, _, _ = citizen.request("logout.php", {"csrf_token": token})
        self.assertEqual(status, 200)
        self.assertIn("login.php", url)
        self.assertIn("login.php", citizen.request("dashboard.php")[1])

        token = citizen.token("login.php")
        _, _, body, _ = citizen.request("login.php", {
            "csrf_token": token, "username": prefix, "password": "wrong-password"})
        self.assertIn(b"Invalid username or password", body)
        status, url, _, _ = citizen.request("login.php", {
            "csrf_token": token, "username": prefix, "password": PASSWORD})
        self.assertEqual(status, 200)
        self.assertIn("dashboard.php", url)


if __name__ == "__main__":
    unittest.main(verbosity=2)
