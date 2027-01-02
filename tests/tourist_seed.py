"""Create tour fixtures only in an isolated test database."""
import http.cookiejar
import json
import os
import secrets
import subprocess
import sys
import urllib.error
import urllib.request
from datetime import datetime, timedelta, timezone

if os.environ.get("TOUR_TEST_DISPOSABLE") != "1":
    sys.exit("Disposable test environment required.")

class Client:
    def __init__(self, base):
        self.base = base.rstrip("/")
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        self.token = None
    def call(self, method, path, body=None, status=200, csrf=True):
        headers = {"Accept":"application/json"}
        if csrf and self.token: headers["X-CSRF-Token"] = self.token
        if body is not None: headers["Content-Type"] = "application/json"
        req = urllib.request.Request(self.base + path, method=method, headers=headers,
            data=json.dumps(body).encode() if body is not None else None)
        try: response = self.opener.open(req, timeout=20)
        except urllib.error.HTTPError as e: response = e
        with response:
            data = json.load(response)
            assert response.status == status, f"{method} {path}: expected {status}, got {response.status}"
        return data.get("data", data)
    def csrf(self):
        self.token = self.call("GET", "/api/auth/csrf")["csrf_token"]
    def login(self, email, password):
        self.csrf()
        self.token = self.call("POST", "/api/auth/login", {"email":email,"password":password})["csrf_token"]
    def register(self, email, password):
        self.csrf()
        self.call("POST", "/api/auth/register", {"full_name":"Test Tourist","email":email,
            "password":password,"password_confirmation":password,"role":"customer"}, 201)
        self.login(email, password)

def seed(base):
    password = secrets.token_urlsafe(24)
    php = os.environ["PHP_BINARY_PATH"]
    result = subprocess.run([php,"backend/bin/create-first-admin.php","--email=tourist-seed-admin@example.test","--name=Test Admin"],
        env=dict(os.environ, TOUR_BOOTSTRAP_PASSWORD=password), capture_output=True)
    assert result.returncode == 0, "Test admin bootstrap failed."
    admin = Client(base); admin.login("tourist-seed-admin@example.test", password)
    guide = Client(base); guide.csrf()
    guide.call("POST", "/api/auth/register", {"full_name":"Test Guide","email":"tourist-seed-guide@example.test",
        "password":password,"password_confirmation":password,"role":"tour_guide","phone_number":"+251911123456",
        "address":"Addis Ababa","qualifications":"Test license","experience_years":3,
        "languages_spoken":"English","professional_details":"Test guide"}, 201)
    guide.login("tourist-seed-guide@example.test", password)
    gid = guide.call("GET","/api/guide-application/me")["application"]["id"]
    admin.call("PATCH", f"/api/guide-applications/{gid}", {"status":"approved"})
    place = admin.call("POST","/api/places",{"name":"Test Museum","city":"Addis Ababa","country":"Ethiopia",
        "description":"Isolated test destination"},201)["record"]
    plan = admin.call("POST","/api/tours",{"title":"Test Walk","description":"Test plan","guide_id":gid},201)["record"]
    package = admin.call("POST","/api/packages",{"plan_id":plan["id"],"title":"Museum Walk","description":"Test package",
        "price_per_person":"25.00","currency":"USD","duration_minutes":60,"place_ids":[place["id"]],"is_active":True},201)["record"]
    start = datetime.now(timezone.utc) + timedelta(days=30)
    admin.call("POST","/api/schedules",{"package_id":package["id"],"starts_at":start.strftime("%Y-%m-%dT%H:%M:%SZ"),
        "ends_at":(start + timedelta(hours=1)).strftime("%Y-%m-%dT%H:%M:%SZ"),
        "departure_info":"Museum entrance","return_info":"Museum entrance","capacity":10,"status":"open"},201)
    print("Tourist fixtures created.")

if __name__ == "__main__": seed(sys.argv[1])
