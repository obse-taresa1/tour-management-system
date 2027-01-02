"""Run only against a disposable database and local mock-mode server."""
import http.cookiejar
import json
import os
import secrets
import sys
import urllib.error
import urllib.parse
import urllib.request

if os.environ.get("TOUR_TEST_DISPOSABLE") != "1":
    sys.exit("Disposable test environment required.")
base = sys.argv[1].rstrip("/")
password = secrets.token_urlsafe(24)
class Client:
    def __init__(self):
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        self.token = None
    def call(self, method, path, body=None, status=200, csrf=True):
        headers = {"Accept":"application/json"}
        if self.token and csrf: headers["X-CSRF-Token"] = self.token
        if body is not None: headers["Content-Type"] = "application/json"
        req = urllib.request.Request(base + path, data=json.dumps(body).encode() if body is not None else None,
                                     method=method, headers=headers)
        try: response = self.opener.open(req, timeout=15)
        except urllib.error.HTTPError as e: response = e
        with response:
            data = json.load(response)
            assert response.status == status, f"{method} {path}: expected {status}, got {response.status}"
        return data.get("data", data)
    def register(self, name):
        self.token = self.call("GET", "/api/auth/csrf")["csrf_token"]
        email = name + "@example.test"
        self.call("POST", "/api/auth/register", {"full_name":name,"email":email,"password":password,
            "password_confirmation":password,"role":"customer"}, 201)
        result = self.call("POST", "/api/auth/login", {"email":email,"password":password})
        self.token = result["csrf_token"]
anonymous = Client()
anonymous.call("GET", "/api/external/services", status=401)
a = Client(); a.register("first")
b = Client(); b.register("second")
assert a.call("GET", "/api/external/services")["mode"] == "mock"
assert a.call("GET", "/api/external/hotel/search?location=City")["result"]["items"][0]["id"] == "mock-hotel-1"
a.call("GET", "/api/external/hotel/details?id=mock-hotel-1")
a.call("GET", "/api/external/restaurant/search?location=City")
a.call("GET", "/api/external/taxi/search?pickup=A&destination=B&passengers=2")
a.call("GET", "/api/external/taxi/availability?pickup=A&destination=B&passengers=2")
a.call("GET", "/api/external/restaurant/availability?id=r&date=2030-01-01&time=12%3A30&party_size=2")
a.call("GET", "/api/external/hotel/search?location=", status=422)
a.call("GET", "/api/external/hotel/unknown", status=404)
a.call("GET", "/api/external/hotel/reserve", status=405)
body = {"id":"mock-hotel-1","check_in":"2030-01-01","check_out":"2030-01-02","guests":2}
a.call("POST", "/api/external/hotel/reserve", body, 403, csrf=False)
reservation = a.call("POST", "/api/external/hotel/reserve", body, 201)["result"]["reservation"]
path = "/api/external/hotel/status?" + urllib.parse.urlencode({"id":reservation["id"]})
assert a.call("GET", path)["result"]["reservation"] == reservation
restaurant = a.call("POST", "/api/external/restaurant/reserve",
    {"id":"mock-restaurant-1","date":"2030-01-01","time":"12:30","party_size":2}, 201)["result"]["reservation"]
taxi = a.call("POST", "/api/external/taxi/reserve",
    {"pickup":"A","destination":"B","passengers":2}, 201)["result"]["reservation"]
for service, reservation in [("restaurant", restaurant), ("taxi", taxi)]:
    query = urllib.parse.urlencode({"id":reservation["id"]})
    assert a.call("GET", "/api/external/" + service + "/status?" + query)["result"]["reservation"] == reservation
b.call("GET", path, status=404)
a.call("GET", path.replace("/hotel/", "/restaurant/"), status=404)
print("External mock API, validation, CSRF and ownership checks passed.")
