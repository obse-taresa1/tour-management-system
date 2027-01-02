# MySQL database design

## Scope and setup

The baseline below is followed by the [guide application migration](guide-applications.md), which extends guide_profiles and adds guide_review_events. Apply it once for both new and existing installations.

The schema is in [tour_management.sql](../database/tour_management.sql). It targets MySQL 8.0.16 or later with InnoDB and utf8mb4. Create an empty database in phpMyAdmin or the hosting control panel, select it, then import the SQL file. The script creates ten tables and three triggers. It does not create users or require permission to create a database.

Importing triggers requires the TRIGGER privilege. Some hosting configurations with binary logging impose additional restrictions on trigger creation. Confirm the hosting account can create triggers before deployment. The SQL uses the MySQL client DELIMITER directive for the trigger bodies.

Use UTC for stored dates and configure the PHP connection session time zone to UTC. Convert to the user's display time zone in the interface. Online credentials belong in private configuration. Export the database structure through phpMyAdmin for hosting and import it into the separately created hosting database.

For an existing database imported before the role guards were added, do not re-import the full schema over existing tables. First check for invalid profiles with the query below, resolve any results, and install only the trigger section at the end of the updated SQL file using an account with trigger privileges. Verify with SHOW TRIGGERS.

```sql
SELECT gp.id, gp.user_id, u.role
FROM guide_profiles AS gp
JOIN users AS u ON u.id = gp.user_id
WHERE u.role <> 'tour_guide';
```

## Entities and relationships

The [ER diagram](diagrams/system-diagrams.md#9-conceptual-entity-relationship-diagram) shows the core relationships. The SQL file defines the complete columns and constraints.

| Table | Purpose and relationships |
| --- | --- |
| users | Accounts, unique email, password hash, role and active flag. |
| guide_profiles | Professional details, with one profile per user who has the tour_guide role. |
| places | Destination names, cities, countries, descriptions and optional image URLs. |
| tour_plans | Plans owned by a guide profile. |
| tour_packages | Offerings under a plan, with description, price, currency and duration in minutes. |
| package_places | Links packages and places in a many-to-many relationship. |
| tour_schedules | Dated occurrences of packages with departure and return information, capacity and status. |
| guide_assignments | Links guides and schedules in a many-to-many relationship. |
| bookings | A customer's request for a schedule, its status and the price and currency at booking time. |
| participants | One row per booked participant. Each booking must have at least one participant. |

Primary keys identify rows. Foreign keys prevent references to missing rows. Link tables use composite primary keys to prevent duplicate associations. The unique user and schedule pair prevents duplicate booking records for one customer on one schedule.

## Normalization

### First normal form (1NF)

Each column holds a single value for its intended purpose. A user has one email and one role. Each participant has a separate row, and each package-place or guide-schedule link has a separate row. Lists of participants, places and guides are not stored in comma-separated fields. Descriptions and professional details are text fields containing narrative text.

### Second normal form (2NF)

Each non-key attribute depends on the whole primary key. Most tables have a single-column primary key. The package_places key is the pair of package_id and place_id. The guide_assignments key is the pair of schedule_id and guide_id, and assigned_at describes that specific assignment. Neither link table stores attributes that depend on only one part of the key.

### Third normal form (3NF)

Non-key attributes describe the entity identified by the key. User details are kept in users, guide details in guide_profiles, place details in places, and package details in tour_packages. Schedules reference packages without repeating package descriptions. Bookings reference schedules and users without repeating their details.

Booking price and currency are snapshots of the agreed values at the time of the request. They can differ from the current package price and therefore describe the booking itself. Participant counts are derived from participant rows rather than stored twice. City and country are descriptive destination attributes; no independent city or country catalog is required by the current scope.

## Constraints and role enforcement

Email uniqueness is case-insensitive under the selected collation. Check constraints require nonnegative prices, positive duration and capacity, and a schedule end after its start. The application must validate email, currency codes, text lengths, roles and allowed status transitions. Only customers may create bookings, which is an application authorization rule.

The guide-profile foreign key ensures the user exists. Three triggers enforce the role invariant in the database.

- A profile insert or update locks the referenced user row and rejects any role other than tour_guide.
- A user role change away from tour_guide locks and checks the profile row. The change is rejected while a profile exists.
- Locking the user row serializes profile creation and role changes. A guide user may exist before their profile is created. Remove an unused profile before changing the role, subject to its foreign-key dependencies.

The application should still validate permissions and role values before issuing writes. Transactions may need bounded retries after a deadlock.

Indexes support destination searches, foreign keys, schedule browsing and booking capacity queries. A leading-wildcard search may need a different search strategy as data grows.

## Deletion and history

Foreign keys restrict deletion of referenced users, guide profiles, plans, packages, schedules and bookings where necessary to preserve history. Deleting an unused package removes its place links. Deleting an unused schedule removes its guide assignments. Referenced places cannot be deleted while linked to packages. Bookings are cancelled through status changes and retained with their participants.

Plan deletion is available for unreferenced plans. For plans with dependent records, the application must check dependencies and reject unsafe deletion. A future archival policy can be confirmed if needed.

## Booking status and authorization

The following is the proposed policy for final approval. Pending and confirmed bookings reserve seats. Rejected and cancelled bookings release them.

| Actor | Allowed operation and transition |
| --- | --- |
| Customer | Create a pending request for an open schedule. View their own bookings. Cancel their own pending or confirmed booking before the schedule starts. Request reactivation of their own cancelled or rejected booking as pending after a fresh availability check. |
| Manager | View and manage bookings across schedules. Before the schedule starts, change pending to confirmed, rejected or cancelled, and confirmed to cancelled. |
| Admin | Manage bookings across the system. Before the schedule starts, change pending to confirmed, rejected or cancelled, and confirmed to cancelled. |

This proposal gives managers booking access across schedules. The application enforces role and ownership checks. The schema has no manager-to-schedule assignments. Confirm the global manager scope before implementation. No direct transition from cancelled or rejected to confirmed is allowed. Terminal records are reactivated only through a new customer request. Guide access to participant lists is limited to assigned schedules.

## Rebooking policy

The unique user_id and schedule_id pair applies to every status. For a cancelled or rejected booking, reuse the existing booking record and return it to pending after validating the customer, schedule, current price and available seats. Replace the participant list and refresh the price snapshot in the same transaction. Keep the booking ID and created_at and update updated_at.

This preserves one record per customer and schedule. It does not preserve earlier participant lists or price snapshots after reactivation. If an audit history becomes a confirmed requirement, it needs a separate design decision. A pending or confirmed duplicate request returns a conflict.

## Booking transactions and capacity

Every booking mutation must use the same transaction protocol. Use InnoDB at READ COMMITTED isolation and lock the schedule row with SELECT FOR UPDATE before reading capacity. For an existing booking, also lock the booking row and verify its owner, schedule and current status. The service must not accept a package ID that does not match the schedule.

1. Validate authorization, the active package, the open schedule and a nonempty participant list for a new or reactivated request.
2. Lock the schedule and check its current status and capacity. Read the current package price and currency for the booking snapshot.
3. Count participants in pending and confirmed bookings on the schedule. When editing or reactivating an existing booking, exclude its old contribution and include the proposed contribution.
4. Reject the operation if the resulting count exceeds capacity. For creation or reactivation, insert the booking or update the existing record and write at least one participant row in the same transaction. For participant edits, apply the validated changes under the same lock.
5. Verify at least one participant exists for the booking before committing. Roll back the entire transaction if validation or any write fails. Never commit a newly created booking before its participants have been written.

The schema cannot enforce a minimum child-row count at commit time with an ordinary foreign key or CHECK constraint. The application transaction is responsible for that invariant. Direct SQL writes outside this protocol can violate it, so restrict database write access to the application and controlled maintenance accounts.

Cancellation and status changes take the same schedule lock before changing the booking status. Participant edits take the lock, validate the proposed count and prevent removal of the final participant. Customers may edit participants on their own pending bookings before the start; authorized managers and admins may edit pending or confirmed bookings before the start. Rejected and cancelled records may be changed only through reactivation. Capacity reductions must also lock the schedule and reject values below the reserved count. Do not move bookings between schedules without locking both schedules in a consistent order. Handle deadlocks with a bounded retry of the whole transaction where safe.

## Example capacity query

The following query is intended for PDO preparation after the schedule lock has been acquired.

```sql
SELECT COUNT(*) AS reserved_seats
FROM participants AS p
JOIN bookings AS b ON b.id = p.booking_id
WHERE b.schedule_id = :schedule_id
  AND b.status IN ('pending', 'confirmed');
```

## Functional requirement coverage

The tables support the local domain data for all approved functions. Some requirements are implemented by application logic or external providers.

| Requirements | Data support |
| --- | --- |
| FR-01, FR-02, FR-12, FR-16–FR-19 | users and guide_profiles support registration, roles and profiles. Native PHP sessions handle login and logout. |
| FR-03, FR-07–FR-09 | places, tour_plans and tour_packages support browsing and search. Service search also uses integration clients. |
| FR-04, FR-10, FR-29–FR-32 | tour_plans, tour_packages and package_places support plan and package management. |
| FR-05, FR-06, FR-11, FR-33 | tour_schedules and guide_assignments support scheduling, guide assignment and access to booking participants. |
| FR-13, FR-26–FR-28, FR-41 | bookings and participants support requests, viewing, status changes, cancellation and capacity checks. |
| FR-14, FR-20–FR-22 | users supports accounts; role-specific interfaces and the tourist website use the API and PHP sessions. |
| FR-15 | Travel-agency ticket booking is a separate external capability. Its provider remains unconfirmed. |
| FR-23–FR-25, FR-34–FR-40 | Hotel, restaurant and taxi providers own their data. Integration clients process requests and responses. No local provider tables are needed for the current scope. |

The schema does not implement interfaces, authorization, transaction logic or external contracts. Those remain application responsibilities.

## Schema changes in this review

Three triggers were added to enforce the guide-profile role on profile inserts and updates and to prevent a role downgrade while a profile exists. The ten tables, columns, keys and existing constraints are unchanged. Booking participation, transitions and capacity remain transaction rules for the service layer.

## Verification results

The revised schema was imported into separate disposable, network-isolated MySQL 8.0.16 and 8.4.13 containers. Both versions created ten tables and three triggers. The containers were stopped after testing.

- Passed invalid guide-profile insert and update rejection and role-downgrade rejection.
- Passed a concurrent profile creation and role-downgrade test.
- Passed duplicate email and booking rejection and price, date and capacity checks.
- Passed rollback after a failed participant insert and restrictions on deleting records with dependent bookings or participants.
- Passed concurrent last-seat requests with one acceptance and one rejection.
- Passed cancellation capacity release and existing-record reactivation.

The tests exercise SQL constraints and representative transactions. PHP authentication, service authorization and the application-level nonempty-participant check remain to be implemented and tested in their assigned phases.

## Validation checklist

- Import into an empty MySQL database and inspect the ten tables and three triggers.
- Verify duplicate emails and duplicate customer/schedule bookings are rejected.
- Verify invalid foreign keys, dates, prices and capacities are rejected.
- Verify linked records cannot be deleted in ways that erase booking history.
- Test simultaneous booking requests against the final available seat using separate connections.
- Test cancellation, reactivation, status changes and participant edits against capacity accounting in the backend phase.
