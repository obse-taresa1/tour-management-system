"""Generate API reference and Postman v2.1 files from documented contracts.

Use --check --php PATH to verify generated files and coverage against the PHP router.
No database connection is made.
"""
import argparse
import json
import os
from pathlib import Path
import re
import subprocess

ROOT = Path(__file__).resolve().parents[1]
ENDPOINTS = []
PUBLIC = "Public"
SESSION = "Signed-in user"
ADMIN = "Admin"
STAFF = "Admin or Manager"
GUIDE = "Tour Guide"
CUSTOMER = "Customer"
TOKEN = "64-character CSRF token"
USER = {"id": 1, "full_name": "Example Tourist", "email": "tourist@example.test", "role": "customer", "is_active": True}
PLACE = {"id": 1, "name": "City Museum", "city": "Addis Ababa", "country": "Ethiopia",
         "description": "History museum", "image_url": None, "created_at": "2030-01-01 00:00:00", "updated_at": "2030-01-01 00:00:00"}
TOUR = {"id": 1, "guide_id": 1, "title": "City walk", "description": "Guided city walk",
        "created_at": "2030-01-01 00:00:00", "updated_at": "2030-01-01 00:00:00"}
PACKAGE = {"id": 1, "plan_id": 1, "title": "City walk package", "description": "Guided walk",
           "price_per_person": "25.50", "currency": "USD", "duration_minutes": 120,
           "is_active": True, "place_ids": [1], "created_at": "2030-01-01 00:00:00", "updated_at": "2030-01-01 00:00:00"}
SCHEDULE = {"id": 1, "package_id": 1, "starts_at": "2030-05-01 09:00:00", "ends_at": "2030-05-01 11:00:00",
            "departure_info": "Museum entrance", "return_info": "Museum entrance", "capacity": 20, "status": "open",
            "available_seats": 19, "created_at": "2030-01-01 00:00:00", "updated_at": "2030-01-01 00:00:00"}
GUIDE_ROW = {"id": 1, "user_id": 2, "professional_details": "Licensed guide", "qualifications": "Licensed city guide", "experience_years": 4, "languages_spoken": "English, Amharic", "full_name": "Example Guide", "is_active": 1, "verification_status": "approved"}
PARTICIPANT = {"id": 1, "full_name": "Example Tourist"}
BOOKING = {"id": 1, "user_id": 1, "schedule_id": 1, "status": "pending", "price_per_person": "25.50",
           "currency": "USD", "created_at": "2030-01-01 00:00:00", "updated_at": "2030-01-01 00:00:00",
           "participants": [PARTICIPANT], "schedule": {"id":1,"package_id":1,"starts_at":"2030-05-01 09:00:00","ends_at":"2030-05-01 11:00:00","status":"open","package_title":"City walk","package_active":1}}
PLACE_BODY = {k: PLACE[k] for k in ("name", "city", "country", "description", "image_url")}
TOUR_BODY = {k: TOUR[k] for k in ("title", "description")}
PACKAGE_BODY = {k: PACKAGE[k] for k in ("plan_id", "title", "description", "price_per_person", "currency", "duration_minutes", "is_active", "place_ids")}
SCHEDULE_BODY = {k: SCHEDULE[k] for k in ("package_id", "starts_at", "ends_at", "departure_info", "return_info", "capacity", "status")}
SCHEDULE_BODY.update(starts_at="2030-05-01T09:00:00Z", ends_at="2030-05-01T11:00:00Z")
PAGING = {"limit": "Integer 1-100, default 50", "offset": "Integer 0-10000000, default 0"}

def add(folder, method, path, access, purpose, response, *, body=None, query=None, status=200,
        idvar=None, capture=None, errors=(), extra_status=(), notes="", postman_body=None):
    ENDPOINTS.append(dict(folder=folder, method=method, path=path, access=access, purpose=purpose,
                          response=response, body=body, query=query or {}, status=status, idvar=idvar,
                          capture=capture or {}, errors=list(errors), extra_status=list(extra_status),
                          notes=notes, postman_body=postman_body))

add("External services", "GET", "/api/external/history", CUSTOMER, "List the customer's recorded external requests.",
    {"requests":[{"id":1,"service":"hotel","mode":"mock","reference_id":"mock-example","status_snapshot":"requested",
                  "created_at":"2030-01-01 00:00:00","updated_at":"2030-01-01 00:00:00"}]}, query=PAGING,
    notes="Status is the last recorded value. Use the service status operation to refresh it.")
add("External services", "GET", "/api/external/services", CUSTOMER, "Read integration mode and supported operations.",
    {"mode":"mock","services":{"hotel":["search","details","availability","reserve","status"]}})
add("External services", "GET", "/api/external/:service/:operation", CUSTOMER, "Call a configured external service operation.",
    {"mode":"mock","service":"hotel","result":{"items":[{"id":"mock-hotel-1","name":"Mock hotel","description":"Synthetic example"}]}},
    query={"location":"Required for hotel or restaurant search"}, notes="Replace service and operation with supported values. Other operations require different fields; see external-integrations.md.")
add("External services", "POST", "/api/external/:service/:operation", CUSTOMER, "Request a reservation through the configured service.",
    {"mode":"mock","service":"hotel","result":{"reservation":{"id":"mock-example","status":"requested","description":"Simulated request"}}},
    body={"id":"mock-hotel-1","check_in":"2030-05-01","check_out":"2030-05-02","guests":2}, status=201,
    errors=(502,503,504), notes="Use operation reserve. Input depends on the service. See external-integrations.md.")
add("Health", "GET", "/api/health", PUBLIC, "Check PHP service health.", {"service": "tour-management", "status": "ok"},
    notes="This endpoint does not check the database.")
add("Authentication", "GET", "/api/auth/csrf", PUBLIC, "Start or reuse a session and obtain a CSRF token.",
    {"csrf_token": TOKEN}, capture={"csrfToken": "csrf_token"})
add("Authentication", "POST", "/api/auth/register", PUBLIC, "Register a customer or tour guide.", {"user": USER},
    body={"full_name": "Example Tourist", "email": "tourist@example.test", "password": "Example passphrase 123!", "password_confirmation": "Example passphrase 123!", "role": "customer"},
    status=201, capture={"userId": "user.id"}, errors=(409,),
    notes="Role defaults to customer. Password confirmation is required. Tour guides also require phone_number, address, qualifications, experience_years, languages_spoken and professional_details (biography). Guide applications start pending. Passwords must be 12-72 bytes.",
    postman_body={"full_name": "{{registerName}}", "email": "{{registerEmail}}", "password": "{{registerPassword}}", "role": "customer"})
add("Authentication", "POST", "/api/auth/login", PUBLIC, "Authenticate and rotate the session and CSRF token.",
    {"user": USER, "csrf_token": TOKEN}, body={"email": "tourist@example.test", "password": "Example passphrase 123!"},
    capture={"csrfToken": "csrf_token"}, errors=(401,),
    postman_body={"email": "{{loginEmail}}", "password": "{{loginPassword}}"})
add("Authentication", "POST", "/api/auth/logout", SESSION, "End the current session.", {"message": "Logged out."})
add("Authentication", "GET", "/api/auth/me", SESSION, "Read the current profile.", {"user": USER},
    notes="Guide responses also include professional_details.")
add("Authentication", "PATCH", "/api/auth/profile", SESSION, "Update the current profile.", {"user": USER},
    body={"full_name": "Example Tourist", "email": "tourist@example.test"}, errors=(409,),
    postman_body={"full_name": "{{profileName}}", "email": "{{profileEmail}}"},
    notes="Full name and email are required. Guide application fields are managed through the guide application endpoint.")
add("Authentication", "PATCH", "/api/auth/password", SESSION, "Change the password and rotate the current session token.",
    {"message": "Password changed.", "csrf_token": TOKEN},
    body={"current_password": "Example passphrase 123!", "new_password": "Another example passphrase 456!"},
    capture={"csrfToken": "csrf_token"}, errors=(403,),
    postman_body={"current_password": "{{currentPassword}}", "new_password": "{{newPassword}}"})
add("User administration", "GET", "/api/users", ADMIN, "List users.", {"users": [USER]}, query=PAGING)
add("User administration", "PATCH", "/api/users/:id/role", ADMIN, "Change another user's role.", {"user": dict(USER, role="manager")},
    body={"role": "manager"}, idvar="userId", errors=(409,),
    notes="Roles are admin, manager, tour_guide and customer. Promoting to guide requires professional_details. A guide with a profile cannot be demoted.")
add("User administration", "PATCH", "/api/users/:id/status", ADMIN, "Activate or deactivate another account.", {"user": dict(USER, is_active=False)},
    body={"is_active": False}, idvar="userId", notes="Administrators cannot change their own active status.")

resources = [
    ("Places", "places", "placeId", PLACE, PLACE_BODY, STAFF,
     dict(PAGING, country="Exact country", city="Exact city", search="Name, city or country substring"),
     {"description": "Updated museum"}),
    ("Tour plans", "tours", "tourId", TOUR, TOUR_BODY, "Admin, Manager or Tour Guide",
     dict(PAGING, guide_id="Guide profile ID", search="Title or description substring"), {"title": "Updated city walk"}),
    ("Packages", "packages", "packageId", PACKAGE, PACKAGE_BODY, STAFF,
     dict(PAGING, plan_id="Tour plan ID", search="Title or description substring"), {"price_per_person": "30.00"}),
    ("Schedules", "schedules", "scheduleId", SCHEDULE, SCHEDULE_BODY, STAFF,
     dict(PAGING, package_id="Package ID"), {"capacity": 25}),
]
for folder, path, idvar, row, body, writer, query, patch in resources:
    notes = {
        "places": "Image URL is optional and must use HTTP or HTTPS.",
        "tours": "Guides can modify only their own plans. Admins and Managers must supply guide_id (an active guide profile ID) when creating a plan. Guide requests omit guide_id, which is assigned by the server. Ownership cannot be changed after creation.",
        "packages": "Provide 1-100 unique place IDs. Price is a decimal string and currency is three uppercase letters. Public reads show active packages.",
        "schedules": "Use future UTC timestamps. Package ID cannot change after creation. Capacity cannot fall below reserved seats. Public reads show future open schedules for active packages.",
    }[path]
    add(folder, "GET", "/api/" + path, PUBLIC, "List " + folder.lower() + ".", {path: [row]}, query=query, notes=notes)
    add(folder, "GET", "/api/" + path + "/:id", PUBLIC, "Read one " + folder.lower().rstrip("s") + ".",
        {"record": row}, idvar=idvar, notes=notes)
    add(folder, "POST", "/api/" + path, writer, "Create a record.", {"record": row}, body=body, status=201,
        capture={idvar: "record.id"}, errors=(409, 404), notes=notes)
    add(folder, "PUT", "/api/" + path + "/:id", writer, "Replace editable fields.", {"record": row},
        body=body, idvar=idvar, errors=(409,), notes=notes)
    add(folder, "PATCH", "/api/" + path + "/:id", writer, "Update supplied fields.", {"record": row},
        body=patch, idvar=idvar, errors=(409,), notes=notes)
    add(folder, "DELETE", "/api/" + path + "/:id", writer, "Delete an unreferenced record.", {"message": "Record deleted."},
        idvar=idvar, errors=(409,), notes="Referenced records and schedules with booking history cannot be deleted.")

for path, row, idvar, extra in [
    ("packages", PACKAGE, "packageId", {"is_active": "0 or 1"}),
    ("schedules", SCHEDULE, "scheduleId", {"status": "open, closed or cancelled"}),
]:
    query = dict(PAGING, **({"plan_id": "Tour plan ID", "search": "Title or description substring"} if path == "packages" else {"package_id": "Package ID"}), **extra)
    add("Management views", "GET", "/api/management/" + path, STAFF, "List all " + path + " including inactive records.",
        {path: [dict(row, guides=[{"id":1,"full_name":"Example Guide","is_active":1,"verification_status":"approved"}]) if path == "schedules" else row]}, query=query)
    add("Management views", "GET", "/api/management/" + path + "/:id", STAFF, "Read a " + path + " record including inactive records.",
        {"record": dict(row, guides=[{"id":1,"full_name":"Example Guide","is_active":1,"verification_status":"approved"}]) if path == "schedules" else row}, idvar=idvar,
        notes="Management schedules include assigned guides and their current verification status." if path == "schedules" else "")

APPLICATION_FIELDS = {"phone_number":"+251911123456", "address":"Addis Ababa", "qualifications":"Licensed guide",
                      "experience_years":3, "languages_spoken":"English, Amharic", "professional_details":"City guide"}
APPLICATION = {"id":1, "user_id":2, "full_name":"Example Guide", "email":"guide@example.test", "is_active":1,
               **APPLICATION_FIELDS, "verification_status":"pending", "admin_remarks":None, "reviewed_by":None,
               "reviewed_at":None, "created_at":"2030-01-01 00:00:00", "updated_at":"2030-01-01 00:00:00"}
add("Guide applications", "GET", "/api/guide-applications", ADMIN, "List guide applications.",
    {"applications":[APPLICATION]}, query={**PAGING,"status":"pending, approved, rejected or suspended"})
add("Guide applications", "GET", "/api/guide-applications/:id", ADMIN, "Read an application and its review history.",
    {"application":dict(APPLICATION, review_history=[])}, idvar="guideId")
add("Guide applications", "PATCH", "/api/guide-applications/:id", ADMIN, "Review or change a guide's verification status.",
    {"application":dict(APPLICATION, verification_status="approved", reviewed_by=1)}, body={"status":"approved"},
    idvar="guideId", errors=(409,), notes="Pending may be approved or rejected, approved may be suspended, and suspended may be approved. Rejection and suspension require remarks. Approval requires a complete application and active account.")
add("Guide applications", "GET", "/api/guide-application/me", GUIDE, "Read the signed-in guide's application.",
    {"application":APPLICATION})
add("Guide applications", "PUT", "/api/guide-application/me", GUIDE, "Update or resubmit a pending or rejected application.",
    {"application":APPLICATION}, body=APPLICATION_FIELDS, errors=(409,),
    notes="Submit every application field. A rejected application returns to pending. Status and review fields cannot be supplied.")
add("Management views", "GET", "/api/management/overview", STAFF, "Read live operational counts.",
    {"overview": {"destinations": 1, "packages": 1, "upcoming_schedules": 1, "active_schedules": 1,
                  "approved_active_guides": 1, "bookings": 2, "pending_bookings": 1, "confirmed_bookings": 1,
                  "reserved_participants": 3, "guide_attention": 0}})
add("Guides", "GET", "/api/guides", STAFF, "List guide profiles.", {"guides": [GUIDE_ROW]},
    query=dict(PAGING, available_for_schedule_id="Optional schedule ID; returns approved active guides without a conflicting assignment"),
    capture={"guideId": "MATCH_GUIDE"}, notes="guideId is captured only when userId matches a returned guide's user_id.")
add("Guides", "GET", "/api/guides/:id", STAFF, "Read a guide profile.", {"guide": GUIDE_ROW}, idvar="guideId")
add("Guides", "GET", "/api/guides/me/tours", GUIDE, "List the signed-in guide's plans.", {"tours": [TOUR]}, query=dict(PAGING, search="Title or description substring"), errors=(404,))
add("Guides", "GET", "/api/guides/me/schedules", GUIDE, "List the signed-in guide's assigned schedules.", {"schedules": [{k: v for k, v in SCHEDULE.items() if k != "available_seats"}]}, errors=(404,))
add("Guides", "POST", "/api/schedules/:id/guides", STAFF, "Assign a guide to a schedule.", {"message": "Guide assigned."},
    body={"guide_id": 1}, status=201, idvar="scheduleId", errors=(409,),
    postman_body={"guide_id": "{{guideId}}"}, notes="Use a guide profile ID. Overlapping assignments are rejected.")
add("Guides", "DELETE", "/api/schedules/:id/guides/:guideId", STAFF, "Remove a guide assignment.",
    {"message": "Guide unassigned."}, idvar="scheduleId")
add("Guides", "GET", "/api/schedules/:id/participants", "Assigned Tour Guide, Admin or Manager",
    "List participants of pending or confirmed bookings on a schedule.", {"participants": [{"booking_id": 1, **PARTICIPANT}]},
    idvar="scheduleId")

add("Bookings", "GET", "/api/bookings", "Customer (own), Admin or Manager", "List accessible bookings.", {"bookings": [BOOKING]},
    query=dict(PAGING, schedule_id="Schedule ID", user_id="User ID; customers may only use their own", status="pending, confirmed, rejected or cancelled"))
add("Bookings", "GET", "/api/bookings/:id", "Customer (own), Admin or Manager", "Read a booking and its participants.",
    {"booking": BOOKING}, idvar="bookingId")
add("Bookings", "POST", "/api/bookings", CUSTOMER, "Create or reactivate a booking.", {"booking": BOOKING},
    body={"package_id": 1, "schedule_id": 1, "participants": [{"full_name": "Example Tourist"}]},
    status=201, idvar=None, capture={"bookingId": "booking.id"}, errors=(409, 404), extra_status=(200,),
    postman_body={"package_id": "{{packageId}}", "schedule_id": "{{scheduleId}}", "participants": [{"full_name": "Example Tourist"}]},
    notes="New bookings return 201. Reactivating a cancelled or rejected booking returns 200 with the same ID. Both reserve capacity as pending.")
add("Bookings", "PATCH", "/api/bookings/:id/status", "Customer (own cancellation), Admin or Manager",
    "Change a booking status.", {"booking": dict(BOOKING, status="cancelled")}, body={"status": "cancelled"},
    idvar="bookingId", errors=(409,), notes="Before departure, customers may cancel their own pending or confirmed booking. Staff may confirm, reject or cancel pending bookings and cancel confirmed bookings.")
add("Bookings", "PUT", "/api/bookings/:id/participants", "Customer (own pending), Admin or Manager",
    "Replace the participant list.", {"booking": BOOKING}, body={"participants": [{"full_name": "Example Tourist"}]},
    idvar="bookingId", errors=(409,), notes="Provide 1-1000 participants. Staff may edit pending or confirmed bookings before departure.")

STATUS = {
    400: ("invalid_json / invalid_path", "Malformed JSON, a non-object JSON body, or invalid URL path."),
    401: ("unauthenticated / invalid_credentials", "A session is required or credentials are invalid."),
    403: ("forbidden / csrf_failed", "Role, ownership, or CSRF check failed."),
    404: ("not_found / user_not_found", "Route or referenced resource was not found."),
    405: ("method_not_allowed", "Method is unsupported. The Allow header lists supported methods."),
    409: ("record_conflict", "Duplicate, dependency, invalid transition, availability or capacity conflict. A more specific code may be returned."),
    413: ("body_too_large", "Request body exceeds 1 MiB."),
    415: ("unsupported_media_type", "A JSON body requires application/json."),
    422: ("validation_failed", "A field or query parameter is invalid. A more specific code may be returned."),
    500: ("internal_error", "Unexpected server error. Internal details are not returned."),
    503: ("transaction_busy / service_unavailable", "A transaction is busy or the database is unavailable. Retry-After is provided."),
}

def csrf(e):
    return e["method"] in ("POST", "PUT", "PATCH", "DELETE")

def has_body(e):
    return e["body"] is not None

def statuses(e):
    result = {500}
    if e["access"] != PUBLIC or e["path"] == "/api/auth/login": result.add(401)
    if e["access"] not in (PUBLIC, SESSION) or csrf(e): result.add(403)
    if has_body(e): result.update((400, 413, 415, 422))
    if e["query"] or ":" in e["path"]: result.add(422)
    if ":" in e["path"]: result.add(404)
    if e["path"] not in ("/api/health", "/api/auth/csrf"): result.add(503)
    result.update(e["errors"])
    return sorted(result)

def dumps(value):
    return json.dumps(value, indent=2, ensure_ascii=False)

def slug(e):
    return e["method"] + " " + e["path"]

def markdown():
    out = ["# REST API reference", "",
           "Generated by tools/generate_api_docs.py. Edit the contract in that file and regenerate this reference and the Postman files together.", "",
           "## Connection and conventions", "",
           "Local MAMP base URL is http://localhost/tour-management-system/public. All paths below are relative to it. GET also supports HEAD without a response body. Use application/json for request bodies. Responses use data on success and error on failure. IDs are positive integers. Timestamps in responses are UTC SQL timestamps. Schedule inputs accept UTC ISO timestamps or UTC SQL timestamps.", "",
           "Authentication uses the TOURSESSID cookie. First GET /api/auth/csrf, then send its token in X-CSRF-Token on every POST, PUT, PATCH and DELETE. Login rotates both the session ID and token. Password changes rotate the token. After logout obtain a new token. Keep cookies on the same origin.", "",
           "Example success", "", "~~~json", dumps({"data": {"message": "Logged out."}}), "~~~", "",
           "Example error", "", "~~~json", dumps({"error": {"code": "validation_failed", "message": "Please check the supplied fields.", "details": {"name": "A nonempty text value is required."}}}), "~~~", "",
           "## Status codes", "", "| Status | Code examples | Meaning |", "| --- | --- | --- |"]
    for status, (code, meaning) in STATUS.items():
        out.append(f"| {status} | {code} | {meaning} |")
    last = None
    for e in ENDPOINTS:
        if e["folder"] != last:
            last = e["folder"]; out += ["", "## " + last]
        out += ["", "### " + slug(e), "", e["purpose"], "",
                f"**Access** {e['access']}. **CSRF** {'Required' if csrf(e) else 'Not required'}.",
                f"**Success** {e['status']}" + (" or " + ", ".join(map(str, e["extra_status"])) if e["extra_status"] else "") + "."]
        params = re.findall(r":([A-Za-z]+)", e["path"])
        if params: out += ["", "**Path parameters** " + ", ".join(p + " (positive integer)" for p in params) + "."]
        if e["query"]:
            out += ["", "**Optional query parameters**"] + [f"- {k} - {v}." for k, v in e["query"].items()]
        if e["notes"]: out += ["", e["notes"]]
        if e["body"] is not None: out += ["", "**Request example**", "", "~~~json", dumps(e["body"]), "~~~"]
        elif csrf(e): out += ["", "No request body."]
        out += ["", "**Response example**", "", "~~~json", dumps({"data": e["response"]}), "~~~", "",
                "**Possible error statuses** " + ", ".join(map(str, statuses(e))) + "."]
        if e["status"] == 201 and e["folder"] in ("Places", "Tour plans", "Packages", "Schedules", "Bookings"):
            out += ["", "New records include a relative Location header."]
    out += ["", "## Postman", "",
            "Import postman/Tour-Management.postman_collection.json and postman/Tour-Management-local.postman_environment.json. Select the environment and run the CSRF request before login. Set loginEmail and loginPassword locally for the required role. Postman must retain cookies for the base URL. Use a disposable database for write requests. Set allowWrites to the text true and, separately, allowDeletes to the text true only when intended. For guide registration set registerRole to tour_guide and populate all guide application variables. An administrator must approve the application before guide operations are available. The collection captures IDs from creation responses; check them before any update or delete. The guide ID is a profile ID. No credentials are included.", ""]
    return "\n".join(out)

def var_for_path(e):
    return e["path"].replace(":service", "hotel").replace(":operation", "reserve" if e["method"] == "POST" else "search").replace(":guideId", "{{guideId}}").replace(":id", "{{" + (e["idvar"] or "id") + "}}")

def postman_body(e):
    if e["postman_body"] is not None: return e["postman_body"]
    body = json.loads(json.dumps(e["body"])) if e["body"] is not None else None
    if body is None: return None
    for field, variable in {"plan_id": "tourId", "package_id": "packageId", "schedule_id": "scheduleId"}.items():
        if field in body: body[field] = "{{" + variable + "}}"
    if "place_ids" in body: body["place_ids"] = ["{{placeId}}"]
    return body

def event(kind, lines):
    return {"listen": kind, "script": {"type": "text/javascript", "exec": lines}}

def item(e):
    path = var_for_path(e)
    body = postman_body(e)
    raw = dumps(body) if body is not None else None
    # IDs in JSON are numbers, even though Postman variables are strings.
    if raw:
        for name in ("tourId", "packageId", "scheduleId", "placeId", "guideId"):
            raw = raw.replace('"{{' + name + '}}"', "{{" + name + "}}")
    registration = e["path"] == "/api/auth/register"
    if registration: raw = "{{registrationBody}}"
    required = set(re.findall(r"\{\{(\w+)\}\}", path + (raw or "")))
    if registration:
        required.discard("registrationBody")
        required.update(("registerName", "registerEmail", "registerPassword", "registerRole"))
    if csrf(e): required.add("csrfToken")
    if e["method"] == "POST" and e["path"] == "/api/auth/login": required.update(("loginEmail", "loginPassword"))
    writes = e["method"] in ("POST", "PUT", "PATCH", "DELETE") and e["path"] not in ("/api/auth/login", "/api/auth/logout")
    deletes = e["method"] == "DELETE"
    pre = ["const required = " + json.dumps(sorted(required)) + ";",
           "const missing = required.filter(k => { const v = pm.variables.get(k); return v === undefined || v === null || v === ''; });",
           "const blocked = " + ("pm.environment.get('allowWrites') !== 'true'" if writes else "false") + ";",
           "const deleteBlocked = " + ("pm.environment.get('allowDeletes') !== 'true'" if deletes else "false") + ";",
           "if (missing.length || blocked || deleteBlocked) {",
           "  console.warn('Request skipped. Check required variables and write/delete switches.', missing);",
           "  pm.execution.skipRequest();", "}"]
    tests = ["pm.test('Expected status', function () { pm.expect(pm.response.code).to.be.oneOf(" + json.dumps([e["status"]] + e["extra_status"]) + "); });",
             "pm.test('Success envelope', function () { pm.expect(pm.response.json()).to.have.property('data'); });",
             "if (pm.response.code >= 200 && pm.response.code < 300) {", "  const data = pm.response.json().data;"]
    for key, value in e["capture"].items():
        if value == "MATCH_GUIDE":
            tests += ["  const match = (data.guides || []).find(g => String(g.user_id) === String(pm.environment.get('userId')));",
                      "  if (match) pm.environment.set('guideId', String(match.id));"]
        else:
            tests += ["  const value_" + key + " = data." + value + ";",
                      "  if (value_" + key + " !== undefined) pm.environment.set(" + json.dumps(key) + ", String(value_" + key + "));"]
    if e["path"] == "/api/auth/logout": tests += ["  pm.environment.unset('csrfToken');"]
    tests += ["}"]
    if registration:
        pre = [
            "const role = pm.variables.get('registerRole');",
            "const details = pm.variables.get('guideDetails');",
            "const password = pm.variables.get('registerPassword');",
            "const registration = {full_name: pm.variables.get('registerName'), email: pm.variables.get('registerEmail'), password: password, password_confirmation: password, role: role};",
            "if (role === 'tour_guide') Object.assign(registration, {professional_details:details, phone_number:pm.variables.get('guidePhone'), address:pm.variables.get('guideAddress'), qualifications:pm.variables.get('guideQualifications'), experience_years:Number(pm.variables.get('guideExperience')), languages_spoken:pm.variables.get('guideLanguages')});",
            "pm.variables.set('registrationBody', JSON.stringify(registration));",
        ] + pre
        pre = [line.replace("const blocked = ", "const blocked = (role !== 'customer' && role !== 'tour_guide') || (role === 'tour_guide' && !details) || ") if line.startswith("const blocked = ") else line for line in pre]
    headers = [{"key": "Accept", "value": "application/json"}]
    if body is not None: headers.append({"key": "Content-Type", "value": "application/json"})
    if csrf(e): headers.append({"key": "X-CSRF-Token", "value": "{{csrfToken}}"})
    url = {"raw": "{{baseUrl}}" + path, "host": ["{{baseUrl}}"], "path": path.strip("/").split("/")}
    if e["query"]:
        url["query"] = [{"key": k, "value": "", "description": v, "disabled": True} for k, v in e["query"].items()]
    request = {"method": e["method"], "header": headers, "url": url,
               "description": e["access"] + ". " + e["purpose"] + " " + e["notes"]}
    if raw is not None: request["body"] = {"mode": "raw", "raw": raw, "options": {"raw": {"language": "json"}}}
    example = {"name": str(e["status"]) + " example", "originalRequest": request,
               "status": "Created" if e["status"] == 201 else "OK", "code": e["status"],
               "_postman_previewlanguage": "json", "header": [{"key": "Content-Type", "value": "application/json"}],
               "body": dumps({"data": e["response"]})}
    return {"name": slug(e), "request": request, "event": [event("prerequest", pre), event("test", tests)], "response": [example]}

def collection():
    folders = {}
    for e in ENDPOINTS:
        folders.setdefault(e["folder"], []).append(item(e))
    return {"info": {"name": "Tour Management REST API", "description": "Import the local environment. Run CSRF then login for the required role. Use a disposable database for writes. Write and delete switches are disabled by default.",
                     "schema": "https://schema.getpostman.com/json/collection/v2.1.0/collection.json"},
            "item": [{"name": k, "item": v} for k, v in folders.items()]}

def environment():
    values = {"baseUrl": "http://localhost/tour-management-system/public", "allowWrites": "false", "allowDeletes": "false",
              "loginEmail": "", "loginPassword": "", "registerName": "Example Tourist", "registerEmail": "",
              "registerPassword": "", "registerRole": "customer", "guideDetails": "", "guidePhone": "", "guideAddress": "", "guideQualifications": "", "guideExperience": "", "guideLanguages": "", "profileName": "", "profileEmail": "",
              "currentPassword": "", "newPassword": "", "csrfToken": "",
              "userId": "", "guideId": "", "placeId": "", "tourId": "", "packageId": "", "scheduleId": "", "bookingId": ""}
    secret = {"loginPassword", "registerPassword", "currentPassword", "newPassword", "csrfToken"}
    return {"name": "Tour Management Local", "values": [
        {"key": k, "value": v, "type": "secret" if k in secret else "default", "enabled": True} for k, v in values.items()
    ], "_postman_variable_scope": "environment"}

def output_files():
    return {"docs/api-reference.md": markdown(),
            "postman/Tour-Management.postman_collection.json": dumps(collection()) + "\n",
            "postman/Tour-Management-local.postman_environment.json": dumps(environment()) + "\n"}

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--check", action="store_true")
    parser.add_argument("--php", default=os.environ.get("PHP_BINARY_PATH", "php"))
    args = parser.parse_args()
    pairs = [(e["method"], e["path"]) for e in ENDPOINTS]
    if len(set(pairs)) != len(pairs): raise SystemExit("Duplicate documented endpoint.")
    if args.check:
        result = subprocess.run([args.php, "-d", "display_startup_errors=0", "backend/bin/list-routes.php"],
                                cwd=ROOT, capture_output=True, text=True, check=True)
        routes = [(r["method"], r["path"]) for r in json.loads(result.stdout)]
        if len(routes) != len(set(routes)) or set(routes) != set(pairs):
            raise SystemExit("Router/documentation mismatch: " + str(set(routes) ^ set(pairs)))
    for name, content in output_files().items():
        path = ROOT / name
        if args.check:
            if not path.exists() or path.read_text(encoding="utf-8") != content:
                raise SystemExit("Generated file is stale: " + name)
        else:
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_text(content, encoding="utf-8", newline="\n")
    print(("Verified" if args.check else "Generated") + f" {len(pairs)} API contracts.")

if __name__ == "__main__":
    main()
