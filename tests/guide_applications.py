"""Guide verification integration checks. Use only a fresh disposable database."""
import http.cookiejar
import json
import os
import secrets
import subprocess
import sys
import urllib.error
import urllib.request

if os.environ.get("GUIDE_TEST_DISPOSABLE") != "1":
    sys.exit("Set GUIDE_TEST_DISPOSABLE=1 only for a disposable database.")
php = os.environ["PHP_BINARY_PATH"]
base = sys.argv[1].rstrip("/")

class Client:
    def __init__(self):
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        self.token = None

    def call(self, method, path, body=None, status=200, csrf=True):
        headers = {"Accept":"application/json"}
        if csrf and self.token: headers["X-CSRF-Token"] = self.token
        if body is not None: headers["Content-Type"] = "application/json"
        req = urllib.request.Request(base + path, data=json.dumps(body).encode() if body is not None else None,
                                     headers=headers, method=method)
        try: response = self.opener.open(req, timeout=20)
        except urllib.error.HTTPError as error: response = error
        with response:
            code = response.status
            result = json.load(response)
        assert code == status, f"{method} {path}: expected {status}, got {code} ({result.get('error',{}).get('code','')})"
        return result.get("data", result)

    def csrf(self):
        self.token = self.call("GET", "/api/auth/csrf")["csrf_token"]

    def login(self, email, password):
        self.csrf()
        data = self.call("POST", "/api/auth/login", {"email":email,"password":password})
        self.token = data["csrf_token"]
        return data["user"]

password = secrets.token_urlsafe(24)
env = dict(os.environ, TOUR_BOOTSTRAP_PASSWORD=password)
result = subprocess.run([php,"-d","display_startup_errors=0","backend/bin/create-first-admin.php",
                         "--email=guide-test-admin@example.test","--name=Test Administrator"],env=env,capture_output=True)
assert result.returncode == 0, "Bootstrap failed; use a fresh disposable database."
admin = Client()
admin.login("guide-test-admin@example.test",password)

def register(name, role="customer"):
    client = Client()
    client.csrf()
    body = {"full_name":name,"email":name+"@example.test","password":password,
            "password_confirmation":password,"role":role}
    if role == "tour_guide":
        body.update(phone_number="+251911123456",address="Addis Ababa",qualifications="Licensed guide",
                    experience_years=4,languages_spoken="English, Amharic",professional_details="City guide")
    user = client.call("POST","/api/auth/register",body,status=201)["user"]
    client.login(body["email"],password)
    return client,user,body

customer, _, customer_body = register("customer")
customer.call("POST","/api/auth/register",dict(customer_body,email="mismatch@example.test",password_confirmation="wrong"),status=422)
customer.call("POST","/api/auth/register",dict(customer_body,email="forged@example.test",verification_status="approved"),status=422)
manager, manager_user, _ = register("manager")
admin.call("PATCH",f"/api/users/{manager_user['id']}/role",{"role":"manager"})
guide, guide_user, guide_body = register("guide","tour_guide")
app = guide.call("GET","/api/guide-application/me")["application"]
gid = app["id"]
assert app["verification_status"] == "pending"
guide.call("GET","/api/guides/me/schedules",status=403)
guide.call("GET","/api/guides/me/tours",status=403)
guide.call("POST","/api/tours",{"title":"Forbidden","description":"Test"},status=403)
guide.call("PUT","/api/guide-application/me",{"verification_status":"approved"},status=422)
customer.call("GET","/api/guide-applications",status=403)
manager.call("PATCH",f"/api/guide-applications/{gid}",{"status":"approved"},status=403)
manager.call("PATCH",f"/api/users/{manager_user['id']}/role",{"role":"admin"},status=403)
manager.call("GET","/api/users",status=403)
guide.call("PATCH",f"/api/guide-applications/{gid}",{"status":"approved"},status=403)
admin.call("PATCH",f"/api/guide-applications/{gid}",{"status":"approved"},status=403,csrf=False)
assert any(a["id"] == gid for a in admin.call("GET","/api/guide-applications?status=pending")["applications"])
admin.call("PATCH",f"/api/guide-applications/{gid}",{"status":"rejected"},status=422)
admin.call("PATCH",f"/api/guide-applications/{gid}",{"status":"rejected","remarks":"Provide updated qualifications."})
assert guide.call("GET","/api/guide-application/me")["application"]["admin_remarks"]
guide.call("GET","/api/guides/me/schedules",status=403)
fields = {k:guide_body[k] for k in ("phone_number","address","qualifications","experience_years","languages_spoken","professional_details")}
guide.call("PUT","/api/guide-application/me",fields)
assert guide.call("GET","/api/guide-application/me")["application"]["verification_status"] == "pending"
admin.call("PATCH",f"/api/guide-applications/{gid}",{"status":"approved"})
guide.call("GET","/api/guides/me/schedules")
plan = guide.call("POST","/api/tours",{"title":"Guide walk","description":"City walk"},status=201)["record"]
place = manager.call("POST","/api/places",{"name":"Museum","city":"Addis Ababa","country":"Ethiopia","description":"Museum"},status=201)["record"]
package = manager.call("POST","/api/packages",{"plan_id":plan["id"],"title":"Walk","description":"Walk",
    "price_per_person":"10.00","currency":"USD","duration_minutes":60,"place_ids":[place["id"]],"is_active":True},status=201)["record"]
schedule = manager.call("POST","/api/schedules",{"package_id":package["id"],"starts_at":"2090-05-01T09:00:00Z",
    "ends_at":"2090-05-01T10:00:00Z","departure_info":"Museum","return_info":"Museum","capacity":5,"status":"open"},status=201)["record"]
sid = schedule["id"]
overview = manager.call("GET","/api/management/overview")["overview"]
assert overview["destinations"] == 1 and overview["packages"] == 1
assert overview["upcoming_schedules"] == 1 and overview["active_schedules"] == 1
assert overview["approved_active_guides"] == 1 and overview["bookings"] == 0
assert admin.call("GET","/api/management/overview")["overview"] == overview
customer.call("GET","/api/management/overview",status=403)
guide.call("GET","/api/management/overview",status=403)
Client().call("GET","/api/management/overview",status=401)
manager.call("GET","/api/guides?available_for_schedule_id=0",status=422)
manager.call("GET","/api/guides?available_for_schedule_id=999999",status=404)
def available(schedule_id):
    return manager.call("GET",f"/api/guides?available_for_schedule_id={schedule_id}")["guides"]
assert [g["id"] for g in available(sid)] == [gid]
profile = manager.call("GET",f"/api/guides/{gid}")["guide"]
assert profile["qualifications"] == "Licensed guide" and profile["experience_years"] == 4
assert "phone_number" not in profile and "address" not in profile
pending, _, _ = register("pending","tour_guide")
rejected, _, _ = register("rejected","tour_guide")
rid = rejected.call("GET","/api/guide-application/me")["application"]["id"]
pid = pending.call("GET","/api/guide-application/me")["application"]["id"]
admin.call("PATCH",f"/api/guide-applications/{rid}",{"status":"rejected","remarks":"Incomplete evidence."})
assert [g["id"] for g in available(sid)] == [gid]
for unapproved in (pid,rid):
    manager.call("POST",f"/api/schedules/{sid}/guides",{"guide_id":unapproved},status=409)
manager.call("POST",f"/api/schedules/{sid}/guides",{"guide_id":gid},status=201)
assert available(sid) == []
overlap = manager.call("POST","/api/schedules",{"package_id":package["id"],"starts_at":"2090-05-01T09:30:00Z",
    "ends_at":"2090-05-01T10:30:00Z","departure_info":"Museum","return_info":"Museum","capacity":5},status=201)["record"]["id"]
assert available(overlap) == []
manager.call("POST",f"/api/schedules/{overlap}/guides",{"guide_id":gid},status=409)
guide.call("GET",f"/api/schedules/{sid}/participants")
admin.call("PATCH",f"/api/guide-applications/{gid}",{"status":"suspended","remarks":"Review required."})
guide.call("GET","/api/guides/me/schedules",status=403)
guide.call("GET",f"/api/schedules/{sid}/participants",status=403)
assigned = manager.call("GET",f"/api/management/schedules/{sid}")["record"]["guides"]
assert any(g["id"] == gid and g["verification_status"] == "suspended" for g in assigned)
assert manager.call("GET","/api/management/overview")["overview"]["guide_attention"] == 1
assert available(sid) == [] and available(overlap) == []
manager.call("PATCH",f"/api/guide-applications/{gid}",{"status":"approved"},status=403)
manager.call("PATCH",f"/api/guide-applications/{gid}",{"status":"suspended"},status=403)
assert "guides" not in guide.call("GET",f"/api/schedules/{sid}")["record"]
guide.call("PATCH",f"/api/tours/{plan['id']}",{"title":"Blocked"},status=403)
manager.call("POST",f"/api/schedules/{sid}/guides",{"guide_id":gid},status=409)
guide.call("PUT","/api/guide-application/me",fields,status=409)
admin.call("PATCH",f"/api/guide-applications/{gid}",{"status":"approved","remarks":"Review completed."})
guide.call("GET",f"/api/schedules/{sid}/participants")
assert manager.call("GET","/api/management/overview")["overview"]["guide_attention"] == 0
manager.call("DELETE",f"/api/schedules/{sid}/guides/{gid}")
assert [g["id"] for g in available(sid)] == [gid]
history = admin.call("GET",f"/api/guide-applications/{gid}")["application"]["review_history"]
assert [e["new_status"] for e in history] == ["approved","suspended","approved","pending","rejected"]
print("Guide application, authorization, assignment and review-history checks passed.")
