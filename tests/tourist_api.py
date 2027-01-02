"""Tourist history security checks on a disposable database."""
import os
import secrets
import sys
from tourist_seed import Client
base = sys.argv[1]
password = secrets.token_urlsafe(24)
a = Client(base); a.register("tourist-api-a@example.test",password)
b = Client(base); b.register("tourist-api-b@example.test",password)
Client(base).call("GET","/api/external/history",status=401)
body = {"id":"mock-hotel-1","check_in":"2030-01-01","check_out":"2030-01-02","guests":2}
a.call("POST","/api/external/hotel/reserve",body,403,csrf=False)
a.call("POST","/api/external/hotel/reserve",dict(body,guests=0),422)
reservation = a.call("POST","/api/external/hotel/reserve",body,201)["result"]["reservation"]
history = a.call("GET","/api/external/history")["requests"]
assert len(history) == 1 and history[0]["mode"] == "mock"
assert b.call("GET","/api/external/history")["requests"] == []
b.call("GET","/api/external/hotel/status?id=" + reservation["id"],status=404)
a.call("POST","/api/auth/logout")
a.token = None
a.login("tourist-api-a@example.test",password)
assert a.call("GET","/api/external/history")["requests"][0]["reference_id"] == reservation["id"]
assert a.call("GET","/api/external/hotel/status?id=" + reservation["id"])["result"]["reservation"] == reservation
for service, body in [
    ("restaurant",{"id":"mock-restaurant-1","date":"2030-01-01","time":"12:30","party_size":2}),
    ("taxi",{"pickup":"A","destination":"B","passengers":2})]:
    r = a.call("POST","/api/external/" + service + "/reserve",body,201)["result"]["reservation"]
    assert a.call("GET","/api/external/" + service + "/status?id=" + r["id"])["result"]["reservation"] == r
assert len(a.call("GET","/api/external/history")["requests"]) == 3
print("Tourist history, authorization, validation and session persistence passed.")
