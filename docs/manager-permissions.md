# Manager permissions and integration review

## Access

| Operation | Manager | Admin | Customer | Tour Guide |
| --- | --- | --- | --- | --- |
| Destinations, packages and schedules | Manage | Manage | Browse public records | Browse public records |
| Tour plans | Manage | Manage | Browse | Manage own plans while approved and active |
| Guide directory and assignments | View and manage assignments | View and manage assignments | No | No |
| Guide verification and account roles | No | Manage | No | No |
| Bookings and participants | System-wide operational access | System-wide operational access | Own bookings | Assigned schedule participants while approved and active |
| Management overview | View | View | No | No |

Booking mutations retain the existing status and participant rules. Customer cancellation remains limited to their own eligible bookings. Destination records have no availability field. Package activation and schedule status and capacity provide the supported availability controls.

## Guide verification

The assignment picker requests the existing guide directory with an available_for_schedule_id filter. It excludes inactive, pending, rejected and suspended guides, existing assignments and overlapping non-cancelled schedules. The assignment service independently checks the guide and schedule under transaction locks and rejects overlaps. An assignment may remain in history after suspension. The schedule displays its status and the overview flags upcoming or ongoing assignments requiring attention. Approved-guide middleware and assignment checks protect operational access. Only administrators can review applications or change account roles and activity.

The directory exposes professional biography, qualifications, experience and languages to staff. Private contact and address fields remain in the administrator review interface.

## Live overview

GET /api/management/overview is restricted to authenticated administrators and managers. Counts come directly from the database. Upcoming schedules start in the future and are open or closed. Active schedules are open and have not ended. Approved active guides counts the approved, active guide pool; schedule-specific availability is shown in the assignment picker. Reserved participants belong to pending or confirmed bookings. Guide attention counts assignments on non-cancelled schedules that have not ended where the guide is inactive or unapproved.

## Verification

The guide application and tour management integration tests exercise manager access, verification boundaries, schedule conflicts, booking capacity and concurrent last-seat requests. Run write tests only against a fresh disposable schema, with the existing test guards and two HTTP servers for the concurrency test. The browser suite covers the role workflows and mobile navigation.
