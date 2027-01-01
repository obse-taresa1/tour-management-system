# MySQL database design

## Scope and setup

The schema is in [tour_management.sql](../database/tour_management.sql). It targets MySQL 8.0.16 or later with InnoDB and utf8mb4. Create an empty database in phpMyAdmin or the hosting control panel, select it, then import the SQL file. The script creates tables in the selected database and does not create users or require permission to create databases. Import it once into an empty database.

Use UTC for stored dates and configure the PHP connection session time zone to UTC. Convert to the user's display time zone in the interface. Online credentials belong in private configuration. Export the database structure through phpMyAdmin for hosting and import it into the separately created hosting database.

## Entities and relationships

The [ER diagram](diagrams/system-diagrams.md#9-conceptual-entity-relationship-diagram) shows the core relationships. The SQL file defines the complete columns and constraints.

| Table | Purpose and relationships |
| --- | --- |
| users | Accounts, unique email, password hash, role and active flag. |
| guide_profiles | Professional details, with one profile per user. |
| places | Destination names, cities, countries, descriptions and optional image URLs. |
| tour_plans | Plans owned by a guide profile. |
| tour_packages | Offerings under a plan, with description, price, currency and duration in minutes. |
| package_places | Links packages and places in a many-to-many relationship. |
| tour_schedules | Dated occurrences of packages with departure and return information, capacity and status. |
| guide_assignments | Links guides and schedules in a many-to-many relationship. |
| bookings | A customer's request for a schedule, its status and the price and currency at booking time. |
| participants | One row per booked participant. Each booking must have at least one participant. |

Primary keys identify rows. Foreign keys prevent references to missing rows. Link tables use composite primary keys to prevent duplicate associations. The unique user and schedule pair prevents duplicate booking records for one customer on one schedule.

## Normalization and constraints

The schema separates account data, guide details, destinations, plans, packages and schedules. Many-to-many links are stored in separate tables. The booking price and currency are snapshots so later package price changes do not alter historical bookings. Seat usage is derived from participant rows belonging to capacity-reserving bookings.

Email uniqueness is case-insensitive under the selected collation. Check constraints require nonnegative prices, positive duration and capacity, and a schedule end after its start. The application must validate email, currency codes, text lengths, roles and allowed status transitions. Only users with the tour_guide role may have guide profiles, and only customers may make bookings. These cross-table rules require application checks.

Indexes support destination searches, foreign keys, schedule browsing and booking capacity queries. A leading-wildcard search may need a different search strategy as data grows.

## Deletion and history

Foreign keys restrict deletion of referenced users, guide profiles, plans, packages, schedules and bookings where necessary to preserve history. Deleting an unused package removes its place links. Deleting an unused schedule removes its guide assignments. Referenced places cannot be deleted while linked to packages. Bookings are cancelled through status changes and are retained with their participants.

Plan deletion is available for unreferenced plans. For plans with dependent records, the application must check dependencies and reject unsafe deletion. A future archival policy can be confirmed if needed.

## Booking capacity and concurrency

The proposed statuses are pending, confirmed, rejected and cancelled. Pending and confirmed bookings reserve seats. Rejected and cancelled bookings release them. These status rules are design decisions to confirm before implementation.

1. Validate the authenticated customer, selected package and schedule, and a nonempty participant list.
2. Start an InnoDB transaction at READ COMMITTED isolation. Lock the selected schedule with SELECT FOR UPDATE and verify it belongs to the selected active package and is open for booking.
3. Count participant rows for pending and confirmed bookings on that schedule. Check that the requested number fits the remaining capacity.
4. Check for an existing booking for the same customer and schedule. Insert the booking with a price snapshot and insert its participants. Commit both together.
5. Roll back on failure. Return a conflict for insufficient capacity or a duplicate request.

All booking creation, cancellation, status changes, participant changes and schedule capacity reductions must lock the same schedule row before checking or changing capacity. Recheck capacity when a status would reserve seats. Handle deadlocks with a bounded retry of the whole transaction where safe. Do not move bookings between schedules without locking both schedules in a consistent order.

The unique booking pair also applies after cancellation or rejection. A repeat request can reuse the existing record only through an explicitly authorized reactivation workflow that rechecks capacity and replaces the participant list atomically. Otherwise return a conflict. Confirm the rebooking policy before implementing it.

## Example capacity query

The following query is intended for PDO preparation after the schedule lock has been acquired.

```sql
SELECT COUNT(*) AS reserved_seats
FROM participants AS p
JOIN bookings AS b ON b.id = p.booking_id
WHERE b.schedule_id = :schedule_id
  AND b.status IN ('pending', 'confirmed');
```

The application must ensure the participant count matches the requested seats. A foreign key alone cannot enforce the capacity rule.

## Verification results

The schema was imported into a disposable, network-isolated MySQL 8.4.13 container. All ten tables were created. The container was stopped after testing.

- Passed duplicate email and booking rejection, foreign-key validation, and price, date and capacity checks.
- Passed restrictions on deleting schedules and bookings with dependent records.
- Passed a two-connection last-seat test at READ COMMITTED with a schedule row lock. One request was accepted and one was rejected.
- Passed capacity release after cancellation.

These tests exercise SQL behavior. PHP authentication, API transactions and deployment connectivity remain for later phases.

## Validation checklist

- Import into an empty MySQL database and inspect the ten tables.
- Verify duplicate emails and duplicate customer/schedule bookings are rejected.
- Verify invalid foreign keys, dates, prices and capacities are rejected.
- Verify linked records cannot be deleted in ways that erase booking history.
- Test simultaneous booking requests against the final available seat using separate connections.
- Test cancellation and status changes against capacity accounting in the backend phase.
