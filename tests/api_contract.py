"""Read-only HTTP contract checks against a configured test server."""
import http.cookiejar
import json
import sys
import urllib.error
import urllib.request

base = sys.argv[1].rstrip("/")
opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

def request(method, path, body=None, headers=None, expected=200, code=None):
    req = urllib.request.Request(base + path, data=body, headers=headers or {}, method=method)
    try:
        response = opener.open(req, timeout=15)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        status = response.status
        response_headers = response.headers
        raw = response.read()
    if status != expected:
        raise AssertionError(f"{method} {path} returned {status}, expected {expected}")
    if method == "HEAD":
        assert raw == b""
        return None, response_headers
    assert response_headers.get_content_type() == "application/json"
    assert response_headers.get("Cache-Control") == "no-store"
    data = json.loads(raw)
    assert ("data" in data) != ("error" in data)
    if code:
        assert data["error"]["code"] == code
    return data, response_headers

data, _ = request("GET", "/api/health")
assert data["data"]["status"] == "ok"
request("HEAD", "/api/health")
_, headers = request("POST", "/api/health", expected=405, code="method_not_allowed")
assert "GET" in headers["Allow"] and "HEAD" in headers["Allow"]
request("GET", "/api/no-such-route", expected=404, code="not_found")
request("GET", "/api/users", expected=401, code="unauthenticated")
request("GET", "/api/places/999999999", expected=404, code="not_found")
request("GET", "/api/places/0", expected=422, code="validation_failed")
request("GET", "/api/places?unknown=1", expected=422, code="validation_failed")
request("POST", "/api/auth/login", b"{}", {"Content-Type": "application/json"}, 403, "csrf_failed")
token, _ = request("GET", "/api/auth/csrf")
headers = {"Content-Type": "application/json", "X-CSRF-Token": token["data"]["csrf_token"]}
request("POST", "/api/auth/login", b"{", headers, 400, "invalid_json")
request("POST", "/api/auth/login", b"[]", headers, 400, "invalid_json")
request("POST", "/api/auth/login", b"{}", dict(headers, **{"Content-Type": "text/plain"}), 415, "unsupported_media_type")
request("POST", "/api/auth/register", b"{}", headers, 422, "validation_failed")
request("POST", "/api/auth/login", json.dumps({"email": "missing-contract@example.test", "password": "incorrect"}).encode(),
        headers, 401, "invalid_credentials")
print("REST HTTP contract checks passed.")
