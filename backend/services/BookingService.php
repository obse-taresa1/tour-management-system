<?php
declare(strict_types=1);

namespace Tour\Services;

use Tour\Core\Database;
use Tour\Core\HttpException;
use Tour\Models\Booking;
use Tour\Models\BookingStore;
use Tour\Models\Guide;
use Tour\Models\TourSchedule;
use Tour\Utils\Input;

final class BookingService
{
    private Booking $bookings;
    private BookingStore $store;
    private TourSchedule $schedules;
    private Guide $guides;

    public function __construct(private Database $db)
    {
        $this->bookings = new Booking($db);
        $this->store = new BookingStore($db);
        $this->schedules = new TourSchedule($db);
        $this->guides = new Guide($db);
    }

    private function required(?array $row): array
    {
        return $row ?? throw new HttpException(404, 'not_found', 'Record not found.');
    }

    private function staff(array $actor): bool
    {
        return in_array($actor['role'], ['admin', 'manager'], true);
    }

    private function allowed(array $actor, array $booking): void
    {
        if (!$this->staff($actor) && !($actor['role'] === 'customer' && (int) $actor['id'] === (int) $booking['user_id'])) {
            throw new HttpException(403, 'forbidden', 'You cannot access this booking.');
        }
    }

    private function schedule(int $id): array
    {
        return $this->required($this->schedules->find($id, true));
    }

    private function beforeDeparture(array $schedule): void
    {
        if ($schedule['starts_at'] <= gmdate('Y-m-d H:i:s')) {
            throw new HttpException(409, 'departure_passed', 'The schedule has already started.');
        }
    }

    private function capacity(array $schedule, int $additional, int $exclude = 0): void
    {
        $reserved = $this->store->reserved((int) $schedule['id']);
        if ($reserved - $exclude + $additional > (int) $schedule['capacity']) {
            throw new HttpException(409, 'insufficient_capacity', 'The schedule has insufficient available seats.');
        }
    }

    private function detail(array $booking): array
    {
        $booking['participants'] = $this->store->participants((int) $booking['id']);
        $booking['schedule'] = $this->db->fetchOne(
            'SELECT s.id, s.package_id, s.starts_at, s.ends_at, s.status, p.title AS package_title,
                    p.is_active AS package_active FROM tour_schedules s
             JOIN tour_packages p ON p.id = s.package_id WHERE s.id = :id', ['id'=>$booking['schedule_id']]
        );
        return $booking;
    }

    public function create(array $actor, array $data): array
    {
        if ($actor['role'] !== 'customer') {
            throw new HttpException(403, 'forbidden', 'Only customers can request bookings.');
        }
        Input::fields($data, ['package_id', 'schedule_id', 'participants']);
        $packageId = Input::integer($data['package_id'] ?? null, 'package_id');
        $scheduleId = Input::integer($data['schedule_id'] ?? null, 'schedule_id');
        $names = Input::participants($data['participants'] ?? null);
        return $this->db->transaction(function () use ($actor, $packageId, $scheduleId, $names): array {
            $schedule = $this->schedule($scheduleId);
            $this->beforeDeparture($schedule);
            if ((int) $schedule['package_id'] !== $packageId || $schedule['status'] !== 'open') {
                throw new HttpException(409, 'schedule_unavailable', 'The selected package and schedule are unavailable.');
            }
            $package = $this->db->fetchOne('SELECT * FROM tour_packages WHERE id = :id FOR SHARE', ['id' => $packageId]);
            if (!$package || !(bool) $package['is_active']) {
                throw new HttpException(409, 'package_unavailable', 'The package is unavailable.');
            }
            $existing = $this->store->byUserSchedule((int) $actor['id'], $scheduleId);
            if ($existing && !in_array($existing['status'], ['cancelled', 'rejected'], true)) {
                throw new HttpException(409, 'duplicate_booking', 'An active booking already exists for this schedule.');
            }
            $this->capacity($schedule, count($names));
            $values = ['status' => 'pending', 'price_per_person' => $package['price_per_person'], 'currency' => $package['currency']];
            if ($existing) {
                $id = (int) $existing['id'];
                $this->bookings->update($id, $values);
            } else {
                $id = $this->bookings->insert($values + ['user_id' => (int) $actor['id'], 'schedule_id' => $scheduleId]);
            }
            $this->store->replaceParticipants($id, $names);
            return ['booking' => $this->detail($this->required($this->bookings->find($id))), 'created' => $existing === null];
        });
    }

    public function get(int $id, array $actor): array
    {
        $booking = $this->required($this->bookings->find($id));
        $this->allowed($actor, $booking);
        return $this->detail($booking);
    }

    public function list(array $actor, array $query): array
    {
        if (!$this->staff($actor) && $actor['role'] !== 'customer') {
            throw new HttpException(403, 'forbidden', 'Booking access required.');
        }
        Input::fields($query, ['limit', 'offset', 'schedule_id', 'status', 'user_id']);
        [$limit, $offset] = Input::pagination($query);
        $filters = [];
        foreach (['schedule_id', 'user_id'] as $key) {
            if (isset($query[$key])) { $filters[$key] = Input::integer($query[$key], $key); }
        }
        if (isset($query['status'])) {
            $filters['status'] = Input::choice($query['status'], 'status', ['pending', 'confirmed', 'rejected', 'cancelled']);
        }
        if (!$this->staff($actor)) {
            if (isset($filters['user_id']) && $filters['user_id'] !== (int) $actor['id']) {
                throw new HttpException(403, 'forbidden', 'You can only view your own bookings.');
            }
            $filters['user_id'] = (int) $actor['id'];
        }
        return array_map(fn ($row) => $this->detail($row), $this->bookings->all($filters, $limit, $offset));
    }

    private function lockedBooking(int $id, array $actor): array
    {
        $initial = $this->required($this->bookings->find($id));
        $this->allowed($actor, $initial);
        $schedule = $this->schedule((int) $initial['schedule_id']);
        $booking = $this->required($this->bookings->find($id, true));
        $this->allowed($actor, $booking);
        if ((int) $booking['schedule_id'] !== (int) $schedule['id']) {
            throw new HttpException(409, 'booking_changed', 'Booking schedule changed.');
        }
        $this->beforeDeparture($schedule);
        return [$booking, $schedule];
    }

    public function status(int $id, array $actor, array $data): array
    {
        Input::fields($data, ['status']);
        $status = Input::choice($data['status'] ?? null, 'status', ['confirmed', 'rejected', 'cancelled']);
        return $this->db->transaction(function () use ($id, $actor, $status): array {
            [$booking, $schedule] = $this->lockedBooking($id, $actor);
            $allowed = $this->staff($actor)
                ? ['pending' => ['confirmed', 'rejected', 'cancelled'], 'confirmed' => ['cancelled']]
                : ['pending' => ['cancelled'], 'confirmed' => ['cancelled']];
            if (!in_array($status, $allowed[$booking['status']] ?? [], true)) {
                throw new HttpException(409, 'invalid_transition', 'This booking status transition is not allowed.');
            }
            if ($status === 'confirmed') {
                if ($this->store->participants($id) === []) {
                    throw new HttpException(409, 'missing_participants', 'Booking requires participants.');
                }
                $this->capacity($schedule, 0);
            }
            $this->bookings->update($id, ['status' => $status]);
            return $this->detail($this->required($this->bookings->find($id)));
        });
    }

    public function participants(int $id, array $actor, array $data): array
    {
        Input::fields($data, ['participants']);
        $names = Input::participants($data['participants'] ?? null);
        return $this->db->transaction(function () use ($id, $actor, $names): array {
            [$booking, $schedule] = $this->lockedBooking($id, $actor);
            $allowed = $this->staff($actor) ? ['pending', 'confirmed'] : ['pending'];
            if (!in_array($booking['status'], $allowed, true)) {
                throw new HttpException(409, 'invalid_status', 'Participants cannot be changed in this status.');
            }
            $this->capacity($schedule, count($names), count($this->store->participants($id)));
            $this->store->replaceParticipants($id, $names);
            return $this->detail($booking);
        });
    }

    public function scheduleParticipants(int $scheduleId, array $actor): array
    {
        $this->required($this->schedules->find($scheduleId));
        if (!$this->staff($actor)) {
            $guide = $actor['role'] === 'tour_guide' ? $this->guides->forUser((int) $actor['id']) : null;
            if (!$guide || $guide['verification_status'] !== 'approved' || !$this->guides->assigned($scheduleId, (int) $guide['id'])) {
                throw new HttpException(403, 'forbidden', 'Only assigned guides or management can view this list.');
            }
        }
        return $this->store->scheduleParticipants($scheduleId);
    }
}
