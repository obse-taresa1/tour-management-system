# Phase 7 core tour management

The Core PHP API implements places, guide-owned tour plans, packages, schedules, guides, guide assignments, bookings and participants. The approved MySQL schema and its three triggers remain unchanged.

## Access and routes

Paths are relative to the public application URL. On the MAMP setup, use http://localhost/tour-management-system/public. Authentication and CSRF token handling are described in [Authentication](authentication.md). Send the session cookie and X-CSRF-Token on writes.

| Route | Methods | Access |
| --- | --- | --- |
| /api/places and /api/places/:id | GET, POST, PUT, PATCH, DELETE | Public reads, Admin or Manager writes |
| /api/tours and /api/tours/:id | GET, POST, PUT, PATCH, DELETE | Public reads, guides write to own plans, Admin or Manager writes to any plan |
| /api/packages and /api/packages/:id | GET, POST, PUT, PATCH, DELETE | Public reads, Admin or Manager writes |
| /api/schedules and /api/schedules/:id | GET, POST, PUT, PATCH, DELETE | Public reads, Admin or Manager writes |
| /api/management/packages and /api/management/packages/:id | GET | Admin or Manager, including inactive packages |
| /api/management/schedules and /api/management/schedules/:id | GET | Admin or Manager, including closed and cancelled schedules |
| /api/guides and /api/guides/:id | GET | Admin or Manager |
| /api/guides/me/tours and /api/guides/me/schedules | GET | Guide, own plans or assigned schedules |
| /api/schedules/:id/guides | POST | Admin or Manager |
| /api/schedules/:id/guides/:guideId | DELETE | Admin or Manager |
| /api/schedules/:id/participants | GET | Assigned guide, Admin or Manager |
| /api/bookings and /api/bookings/:id | GET | Customer's own bookings, Admin or Manager system-wide |
| /api/bookings | POST | Customer |
| /api/bookings/:id/status | PATCH | Authorized status transitions |
| /api/bookings/:id/participants | PUT | Customer on own pending booking, Admin or Manager on pending or confirmed bookings |

Collection GET and creation POST use the collection path. PUT, PATCH and DELETE use the ID path. PUT replaces the editable fields and requires the full representation. PATCH changes supplied fields. Public package reads show active packages. Public schedule reads show future open schedules for active packages. Guide applications are maintained through the [guide application workflow](guide-applications.md). Only approved, active guides can receive assignments or access guide operations. Management schedule responses include assigned guide names and current verification statuses, including suspended guides. Guide accounts are registered through Phase 6.

Admins and Managers can create a plan for an active guide by supplying its guide_id with title and description. Guides omit guide_id and own the created plan. Plan ownership is fixed after creation.

List routes accept limit and offset where applicable. Places also accept country, city and search. Tours accept guide_id and search. Packages accept plan_id and search. Schedules accept package_id. Management package lists accept is_active as 0 or 1, and management schedule lists accept status. Booking lists accept schedule_id, user_id and status. A customer can only request their own user_id.

## Request examples

Place

~~~json
{"name":"City Museum","city":"Addis Ababa","country":"Ethiopia","description":"History museum","image_url":null}
~~~

Tour plan

~~~json
{"title":"City walk","description":"A guided walk through the city"}
~~~

Package

~~~json
{"plan_id":1,"title":"City walk package","description":"Two-hour guided walk","price_per_person":"25.50","currency":"USD","duration_minutes":120,"place_ids":[1],"is_active":true}
~~~

Schedule

~~~json
{"package_id":1,"starts_at":"2030-05-01T09:00:00Z","ends_at":"2030-05-01T11:00:00Z","departure_info":"Museum entrance","return_info":"Museum entrance","capacity":20,"status":"open"}
~~~

Guide assignment

~~~json
{"guide_id":1}
~~~

The guide ID is the guide profile ID. Overlapping assignments are rejected.

Booking or rebooking

~~~json
{"package_id":1,"schedule_id":1,"participants":[{"full_name":"Example Tourist"}]}
~~~

Status update

~~~json
{"status":"cancelled"}
~~~

Participant replacement

~~~json
{"participants":[{"full_name":"Example Tourist"},{"full_name":"Second Tourist"}]}
~~~

Use IDs returned by the API and a future UTC schedule. Prices are decimal strings. Successful responses contain data. Errors contain an error code and message. Invalid input returns 422, missing records 404, denied access 401 or 403, and conflicts 409.

## Booking and scheduling rules

Pending and confirmed bookings reserve seats. Cancelled and rejected bookings release them. Customers may cancel their own pending or confirmed bookings before departure. Managers and Admins may change pending bookings to confirmed, rejected or cancelled, and confirmed bookings to cancelled before departure. A customer rebooks a cancelled or rejected schedule by submitting a new request. The existing record is reactivated as pending, with the current price and new participants.

Booking creation, reactivation, status changes and participant replacement lock the schedule row in a READ COMMITTED transaction. The service checks capacity under that lock. Creation and reactivation write at least one participant before commit. Capacity reductions cannot go below reserved seats, and schedules with active reservations cannot be cancelled. Booking history prevents schedule deletion. Referenced plans, places and packages cannot be deleted. Deadlocks and lock timeouts receive up to three transaction attempts.

## Verification

The integration test creates accounts and tour records. Run it only against a fresh disposable MySQL database and two PHP test servers pointing to that database. Set TOUR_TEST_DISPOSABLE=1, PHP_BINARY_PATH and TOUR_TEST_SECOND_URL to the second server URL. The test uses both servers for a concurrent last-seat request. Never point this test at the existing MAMP database.

~~~text
python tests/tour_management.py http://127.0.0.1:8000
~~~

The test covers successful and rejected operations, role and ownership checks, guide conflicts, booking reactivation, capacity protection and concurrent requests.
