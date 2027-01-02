"""Phase 7 HTTP integration checks. Use only a fresh disposable MySQL database."""
import concurrent.futures
import datetime
import http.cookiejar
import json
import os
import secrets
import subprocess
import sys
import threading
import urllib.error
import urllib.request

if os.environ.get("TOUR_TEST_DISPOSABLE") != "1":
    sys.exit("Set TOUR_TEST_DISPOSABLE=1 only for a disposable database.")
php = os.environ.get("PHP_BINARY_PATH")
if not php:
    sys.exit("Set PHP_BINARY_PATH.")
base = sys.argv[1].rstrip("/")
second = os.environ.get("TOUR_TEST_SECOND_URL", "").rstrip("/")
if not second or second == base:
    sys.exit("Set TOUR_TEST_SECOND_URL to a second PHP test server.")

class Client:
    def __init__(self, url=base):
        self.url = url
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        self.token = None
    def call(self, method, path, body=None, status=200, csrf=True):
        headers = {"Accept": "application/json"}
        if csrf and self.token:
            headers["X-CSRF-Token"] = self.token
        raw = None
        if body is not None:
            raw = json.dumps(body).encode()
            headers["Content-Type"] = "application/json"
        req = urllib.request.Request(self.url + path, data=raw, headers=headers, method=method)
        try:
            res = self.opener.open(req, timeout=20)
        except urllib.error.HTTPError as e:
            res = e
        with res:
            code = res.status
            self.last_headers = res.headers
            result = json.load(res)
        if code != status:
            raise AssertionError(f"{method} {path}: expected {status}, got {code} ({result.get('error', {}).get('code', '')})")
        return result.get("data", result)
    def csrf(self):
        self.token = self.call("GET", "/api/auth/csrf")["csrf_token"]
    def login(self, email, password):
        self.csrf()
        result = self.call("POST", "/api/auth/login", {"email": email, "password": password})
        self.token = result["csrf_token"]
        return result["user"]
    def register(self, email, password, role="customer"):
        self.csrf()
        body = {"full_name": "Test " + role, "email": email, "password": password, "password_confirmation": password, "role": role}
        if role == "tour_guide":
            body.update(professional_details="Test licence", phone_number="+251911123456", address="Addis Ababa",
                        qualifications="Licensed guide", experience_years=3, languages_spoken="Amharic, English")
        return self.call("POST", "/api/auth/register", body, status=201)["user"]

suffix = secrets.token_hex(5)
password = secrets.token_urlsafe(24)
email = lambda name: f"{name}-{suffix}@example.test"
env = dict(os.environ, TOUR_BOOTSTRAP_PASSWORD=password)
r = subprocess.run([php, "-d", "display_startup_errors=0", "backend/bin/create-first-admin.php",
                    "--email=" + email("admin"), "--name=Test Admin"], env=env, capture_output=True)
if r.returncode:
    raise AssertionError("Bootstrap failed. Use a fresh disposable database.")

admin = Client()
admin.login(email("admin"), password)
guide = Client()
guide_user = guide.register(email("guide"), password, "tour_guide")
guide.login(email("guide"), password)
other_guide = Client()
other_guide.register(email("other-guide"), password, "tour_guide")
other_guide.login(email("other-guide"), password)
for application in admin.call("GET", "/api/guide-applications?status=pending")["applications"]:
    admin.call("PATCH", f"/api/guide-applications/{application['id']}", {"status": "approved"})
manager = Client()
manager_user = manager.register(email("manager"), password)
admin.call("PATCH", f"/api/users/{manager_user['id']}/role", {"role": "manager"})
manager.login(email("manager"), password)
customer = Client()
customer.register(email("customer"), password)
customer.login(email("customer"), password)
rival = Client(second)
rival.register(email("rival"), password)
rival.login(email("rival"), password)
public = Client()

place_data = {"name": "Museum", "city": "Addis Ababa", "country": "Ethiopia", "description": "Museum visit"}
public.call("GET", "/api/places")
customer.call("POST", "/api/places", place_data, status=403)
manager.call("POST", "/api/places", place_data, status=403, csrf=False)
manager.call("POST", "/api/places", {"name": "Incomplete"}, status=422)
place = manager.call("POST", "/api/places", place_data, status=201)["record"]
pid = place["id"]
assert manager.last_headers["Location"] == f"places/{pid}"
assert public.call("GET", f"/api/places/{pid}")["record"]["name"] == "Museum"
assert public.call("GET", "/api/places?country=Ethiopia&search=Museum")["places"]
manager.call("PATCH", f"/api/places/{pid}", {"description": "Updated museum"})
manager.call("GET", "/api/places?limit=101", status=422)

plan_data = {"title": "City walk", "description": "Walk through the city"}
manager.call("POST", "/api/tours", plan_data, status=422)
plan = guide.call("POST", "/api/tours", plan_data, status=201)["record"]
tid = plan["id"]
manager_plan = manager.call("POST", "/api/tours", dict(plan_data, guide_id=plan["guide_id"]), status=201)["record"]
manager.call("PATCH", f"/api/tours/{manager_plan['id']}", {"title": "Managed plan"})
manager.call("DELETE", f"/api/tours/{manager_plan['id']}")
guide.call("POST", "/api/tours", dict(plan_data, guide_id=plan["guide_id"]), status=422)
assert guide.call("GET", "/api/guides/me/tours")["tours"][0]["id"] == tid
other_guide.call("PATCH", f"/api/tours/{tid}", {"title": "Taken"}, status=403)
guide.call("PUT", f"/api/tours/{tid}", dict(plan_data, title="City tour"))
guide.call("PUT", f"/api/tours/{tid}", {"title": "Incomplete"}, status=422)
public.call("GET", f"/api/tours/{tid}")

package_data = {"plan_id": tid, "title": "City package", "description": "A guided city tour",
                "price_per_person": "25.50", "currency": "USD", "duration_minutes": 90,
                "place_ids": [pid], "is_active": True}
manager.call("POST", "/api/packages", dict(package_data, currency="usd"), status=422)
package = manager.call("POST", "/api/packages", package_data, status=201)["record"]
package_id = package["id"]
assert public.call("GET", f"/api/packages/{package_id}")["record"]["place_ids"] == [pid]
manager.call("PATCH", f"/api/packages/{package_id}", {"price_per_person": "30.00"})
manager.call("PATCH", f"/api/packages/{package_id}", {"is_active": False})
public.call("GET", f"/api/packages/{package_id}", status=404)
assert manager.call("GET", f"/api/management/packages/{package_id}")["record"]["is_active"] is False
assert manager.call("GET", "/api/management/packages?is_active=0")["packages"]
customer.call("GET", "/api/management/packages", status=403)
manager.call("PATCH", f"/api/packages/{package_id}", {"is_active": True})
manager.call("DELETE", f"/api/places/{pid}", status=409)
now = datetime.datetime.now(datetime.timezone.utc)
stamp = lambda d: d.strftime("%Y-%m-%dT%H:%M:%SZ")
start = now + datetime.timedelta(days=10)
schedule_data = {"package_id": package_id, "starts_at": stamp(start),
                 "ends_at": stamp(start + datetime.timedelta(hours=2)),
                 "departure_info": "Museum entrance", "return_info": "Museum entrance", "capacity": 2}
manager.call("POST", "/api/schedules", dict(schedule_data, capacity=0), status=422)
schedule = manager.call("POST", "/api/schedules", schedule_data, status=201)["record"]
sid = schedule["id"]
assert public.call("GET", f"/api/schedules/{sid}")["record"]["available_seats"] == 2
guides = manager.call("GET", "/api/guides")["guides"]
gid = next(g["id"] for g in guides if g["user_id"] == guide_user["id"])
assert manager.call("GET", f"/api/guides/{gid}")["guide"]["id"] == gid
customer.call("POST", f"/api/schedules/{sid}/guides", {"guide_id": gid}, status=403)
manager.call("POST", f"/api/schedules/{sid}/guides", {"guide_id": gid}, status=201)
assert guide.call("GET", "/api/guides/me/schedules")["schedules"][0]["id"] == sid
overlap = manager.call("POST", "/api/schedules", dict(schedule_data, capacity=1), status=201)["record"]
manager.call("POST", f"/api/schedules/{overlap['id']}/guides", {"guide_id": gid}, status=409)
other_guide.call("GET", f"/api/schedules/{sid}/participants", status=403)

body = {"package_id": package_id, "schedule_id": sid, "participants": [{"full_name": "One"}]}
customer.call("POST", "/api/bookings", dict(body, participants=[]), status=422)
guide.call("POST", "/api/bookings", body, status=403)
booking = customer.call("POST", "/api/bookings", body, status=201)["booking"]
bid = booking["id"]
assert customer.last_headers["Location"] == f"bookings/{bid}"
assert booking["status"] == "pending" and len(booking["participants"]) == 1
assert str(booking["price_per_person"]) == "30.00"
customer.call("POST", "/api/bookings", body, status=409)
rival.call("GET", f"/api/bookings/{bid}", status=403)
customer.call("PATCH", f"/api/bookings/{bid}/status", {"status": "confirmed"}, status=409)
assert len(guide.call("GET", f"/api/schedules/{sid}/participants")["participants"]) == 1
customer.call("PUT", f"/api/bookings/{bid}/participants", {"participants": []}, status=422)
customer.call("PUT", f"/api/bookings/{bid}/participants", {"participants": [{"full_name": "One"}, {"full_name": "Two"}]})
rival.call("POST", "/api/bookings", body, status=409)
manager.call("PATCH", f"/api/schedules/{sid}", {"capacity": 1}, status=409)
manager.call("PATCH", f"/api/bookings/{bid}/status", {"status": "confirmed"})
customer.call("PUT", f"/api/bookings/{bid}/participants", {"participants": [{"full_name": "One"}]}, status=409)
customer.call("PATCH", f"/api/bookings/{bid}/status", {"status": "cancelled"})
assert public.call("GET", f"/api/schedules/{sid}")["record"]["available_seats"] == 2
again = customer.call("POST", "/api/bookings", body, status=200)["booking"]
assert again["id"] == bid and again["status"] == "pending"
admin.call("PATCH", f"/api/bookings/{bid}/status", {"status": "rejected"})
assert customer.call("GET", f"/api/bookings/{bid}")["booking"]["status"] == "rejected"
assert customer.call("GET", "/api/bookings")["bookings"]
manager.call("DELETE", f"/api/schedules/{sid}", status=409)

# Two separate PHP servers allow genuinely concurrent requests on Windows.
race_schedule = manager.call("POST", "/api/schedules", dict(schedule_data, capacity=1), status=201)["record"]["id"]
race_body = dict(body, schedule_id=race_schedule)
barrier = threading.Barrier(2)
def compete(client):
    barrier.wait(timeout=10)
    headers = {"Content-Type": "application/json", "X-CSRF-Token": client.token}
    req = urllib.request.Request(client.url + "/api/bookings", data=json.dumps(race_body).encode(),
                                 headers=headers, method="POST")
    try:
        res = client.opener.open(req, timeout=20)
    except urllib.error.HTTPError as e:
        res = e
    with res:
        res.read()
        return res.status
with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
    statuses = sorted(pool.map(compete, [customer, rival]))
assert statuses == [201, 409], f"Unexpected concurrent statuses {statuses}"
assert public.call("GET", f"/api/schedules/{race_schedule}")["record"]["available_seats"] == 0

manager.call("DELETE", f"/api/schedules/{sid}/guides/{gid}")
manager.call("PATCH", f"/api/schedules/{overlap['id']}", {"status": "closed"})
public.call("GET", f"/api/schedules/{overlap['id']}", status=404)
assert manager.call("GET", "/api/management/schedules?status=closed")["schedules"]
manager.call("DELETE", f"/api/schedules/{overlap['id']}")
manager.call("DELETE", f"/api/packages/{package_id}", status=409)
unused = manager.call("POST", "/api/places", dict(place_data, name="Unused"), status=201)["record"]["id"]
manager.call("DELETE", f"/api/places/{unused}")
public.call("GET", f"/api/places/{unused}", status=404)
unused_plan = guide.call("POST", "/api/tours", dict(plan_data, title="Unused"), status=201)["record"]["id"]
guide.call("DELETE", f"/api/tours/{unused_plan}")
unused_package = manager.call("POST", "/api/packages", dict(package_data, title="Unused"), status=201)["record"]["id"]
manager.call("DELETE", f"/api/packages/{unused_package}")
public.call("GET", f"/api/packages/{unused_package}", status=404)
manager.call("POST", "/api/schedules", dict(schedule_data, starts_at="invalid"), status=422)
print("Phase 7 HTTP integration and concurrent last-seat checks passed.")
