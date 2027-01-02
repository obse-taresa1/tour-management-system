"""HTTP integration checks. Run only against an empty, disposable database."""
import http.cookiejar
import json
import os
import secrets
import subprocess
import sys
import urllib.error
import urllib.request

if os.environ.get("AUTH_TEST_DISPOSABLE") != "1":
    sys.exit("Set AUTH_TEST_DISPOSABLE=1 only for an isolated, disposable database.")

base = (sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1:8000").rstrip("/")
php = os.environ.get("PHP_BINARY_PATH")
if not php:
    sys.exit("Set PHP_BINARY_PATH to the PHP executable used by the test server.")

class Client:
    def __init__(self):
        self.cookies = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.cookies))
        self.token = None

    def request(self, method, path, body=None, token=True, expected=200):
        headers = {"Accept": "application/json"}
        if token and self.token:
            headers["X-CSRF-Token"] = self.token
        data = None
        if body is not None:
            data = json.dumps(body).encode()
            headers["Content-Type"] = "application/json"
        req = urllib.request.Request(base + path, data=data, headers=headers, method=method)
        try:
            response = self.opener.open(req, timeout=15)
        except urllib.error.HTTPError as error:
            response = error
        with response:
            status = response.status
            result = json.load(response)
        if status != expected:
            raise AssertionError(f"{method} {path} returned {status}, expected {expected}: {result.get('error', {}).get('code', '')}")
        return result

    def csrf(self):
        self.token = self.request("GET", "/api/auth/csrf")["data"]["csrf_token"]

    def login(self, email, password):
        result = self.request("POST", "/api/auth/login", {"email": email, "password": password})["data"]
        self.token = result["csrf_token"]
        return result["user"]

    def session_id(self):
        return next((c.value for c in self.cookies if c.name == "TOURSESSID"), None)

suffix = secrets.token_hex(6)
password = secrets.token_urlsafe(24)
new_password = secrets.token_urlsafe(24)
admin_email = f"admin-{suffix}@example.test"
env = dict(os.environ, TOUR_BOOTSTRAP_PASSWORD=password)
command = [php, "-d", "display_startup_errors=0", "backend/bin/create-first-admin.php",
           "--email=" + admin_email, "--name=Test Administrator"]
first = subprocess.run(command, env=env, capture_output=True, text=True)
if first.returncode != 0:
    raise AssertionError("Initial administrator bootstrap failed.")
second = subprocess.run(command, env=env, capture_output=True, text=True)
if second.returncode == 0:
    raise AssertionError("Repeated administrator bootstrap was accepted.")

customer = Client()
customer.request("GET", "/api/auth/me", expected=401)
customer.csrf()
registration = {"full_name": "Test Customer", "email": f"customer-{suffix}@example.test", "password": password, "password_confirmation": password}
customer.request("POST", "/api/auth/register", registration, token=False, expected=403)
customer.request("POST", "/api/auth/register", dict(registration, role="admin"), expected=422)
customer.request("POST", "/api/auth/register", dict(registration, password="short"), expected=422)
created = customer.request("POST", "/api/auth/register", registration, expected=201)["data"]["user"]
assert created["role"] == "customer" and "password_hash" not in created
customer.request("POST", "/api/auth/register", registration, expected=409)
customer.request("POST", "/api/auth/login", {"email": registration["email"], "password": "incorrect"}, expected=401)
before = customer.session_id()
logged_in = customer.login(registration["email"], password)
assert logged_in["id"] == created["id"] and customer.session_id() != before
assert customer.request("GET", "/api/auth/me")["data"]["user"]["id"] == created["id"]
customer.request("GET", "/api/users", expected=403)
customer.request("PATCH", "/api/auth/profile", {"full_name": "Changed", "email": registration["email"]}, token=False, expected=403)
customer.request("PATCH", "/api/auth/profile", {"full_name": "Changed", "email": registration["email"]})
customer.request("PATCH", "/api/auth/profile", {"full_name": "Changed", "email": registration["email"], "role": "admin"}, expected=422)

guide = Client()
guide.csrf()
guide_email = f"guide-{suffix}@example.test"
guide_data = {"full_name": "Test Guide", "email": guide_email, "password": password, "role": "tour_guide"}
guide.request("POST", "/api/auth/register", guide_data, expected=422)
guide_user = guide.request("POST", "/api/auth/register", dict(guide_data, password_confirmation=password, professional_details="Licensed guide", phone_number="+251911123456", address="Addis Ababa", qualifications="License", experience_years=2, languages_spoken="English"), expected=201)["data"]["user"]
guide.login(guide_email, password)
assert guide.request("GET", "/api/auth/me")["data"]["user"]["professional_details"] == "Licensed guide"
guide.request("PATCH", "/api/auth/profile", {"full_name": "Test Guide", "email": guide_email, "professional_details": "Updated licence"}, expected=422)
assert guide.request("GET", "/api/auth/me")["data"]["user"]["professional_details"] == "Licensed guide"

admin = Client()
admin.csrf()
admin_user = admin.login(admin_email, password)
assert admin_user["role"] == "admin"
admin.request("GET", "/api/users?limit=2&offset=0")
admin.request("GET", "/api/users?limit=101", expected=422)
admin.request("PATCH", f"/api/users/{admin_user['id']}/role", {"role": "customer"}, expected=403)
admin.request("PATCH", f"/api/users/{guide_user['id']}/role", {"role": "manager"}, expected=409)
admin.request("PATCH", f"/api/users/{created['id']}/role", {"role": "tour_guide"}, expected=422)
admin.request("PATCH", f"/api/users/{created['id']}/role", {"role": "manager"})
assert customer.request("GET", "/api/auth/me")["data"]["user"]["role"] == "manager"
admin.request("PATCH", f"/api/users/{created['id']}/status", {"is_active": False})
customer.request("GET", "/api/auth/me", expected=401)
admin.request("PATCH", f"/api/users/{created['id']}/status", {"is_active": True})
customer.login(registration["email"], password)

other = Client()
other.csrf()
other.login(registration["email"], password)
customer.request("PATCH", "/api/auth/password", {"current_password": "wrong", "new_password": new_password}, expected=403)
old_token = customer.token
result = customer.request("PATCH", "/api/auth/password", {"current_password": password, "new_password": new_password})
customer.token = result["data"]["csrf_token"]
assert customer.token != old_token
other.request("GET", "/api/auth/me", expected=401)
customer.request("POST", "/api/auth/logout", token=False, expected=403)
customer.request("POST", "/api/auth/logout")
customer.request("GET", "/api/auth/me", expected=401)
customer.csrf()
customer.request("POST", "/api/auth/login", {"email": registration["email"], "password": password}, expected=401)
customer.login(registration["email"], new_password)
print("Authentication HTTP integration checks passed.")
