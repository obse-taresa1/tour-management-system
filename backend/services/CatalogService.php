<?php
declare(strict_types=1);

namespace Tour\Services;

use Tour\Core\Database;
use Tour\Core\HttpException;
use Tour\Models\BookingStore;
use Tour\Models\Guide;
use Tour\Models\Place;
use Tour\Models\RecordModel;
use Tour\Models\TourPackage;
use Tour\Models\TourPlan;
use Tour\Models\TourSchedule;
use Tour\Utils\Input;

final class CatalogService
{
    private array $models;
    private Guide $guides;
    private BookingStore $bookings;

    private const FIELDS = [
        'places' => ['name', 'city', 'country', 'description', 'image_url'],
        'tours' => ['title', 'description'],
        'packages' => ['plan_id', 'title', 'description', 'price_per_person', 'currency', 'duration_minutes', 'is_active', 'place_ids'],
        'schedules' => ['package_id', 'starts_at', 'ends_at', 'departure_info', 'return_info', 'capacity', 'status'],
    ];

    public function __construct(private Database $db)
    {
        $this->models = ['places' => new Place($db), 'tours' => new TourPlan($db),
            'packages' => new TourPackage($db), 'schedules' => new TourSchedule($db)];
        $this->guides = new Guide($db);
        $this->bookings = new BookingStore($db);
    }

    private function required(?array $row): array
    {
        return $row ?? throw new HttpException(404, 'not_found', 'Record not found.');
    }

    private function enrich(string $kind, array $row, bool $management = false): array
    {
        if ($kind === 'packages') {
            $row['place_ids'] = array_map('intval', array_column($this->db->fetchAll(
                'SELECT place_id FROM package_places WHERE package_id = :id ORDER BY place_id', ['id' => $row['id']]
            ), 'place_id'));
            $row['is_active'] = (bool) $row['is_active'];
        }
        if ($kind === 'schedules') {
            $row['available_seats'] = max(0, (int) $row['capacity'] - $this->bookings->reserved((int) $row['id']));
            if ($management) { $row['guides'] = $this->guides->forSchedule((int) $row['id']); }
        }
        return $row;
    }

    public function list(string $kind, array $query, ?int $guideUser = null, bool $management = false): array
    {
        [$limit, $offset] = Input::pagination($query);
        $filters = [];
        $allowed = match ($kind) {
            'places' => ['country', 'city', 'search'],
            'tours' => ['guide_id', 'search'],
            'packages' => ['plan_id', 'search'],
            'schedules' => ['package_id'],
        };
        if ($guideUser !== null && $kind === 'tours') { $allowed = ['search']; }
        if ($management && $kind === 'packages') { $allowed[] = 'is_active'; }
        if ($management && $kind === 'schedules') { $allowed[] = 'status'; }
        Input::fields($query, array_merge($allowed, ['limit', 'offset']));
        foreach ($allowed as $field) {
            if (!isset($query[$field])) { continue; }
            if ($field === 'is_active') {
                if (!in_array($query[$field], ['0', '1', 0, 1], true)) { Input::fail($field, 'Use 0 or 1.'); }
                $filters[$field] = (int) $query[$field];
            } elseif ($field === 'status') {
                $filters[$field] = Input::choice($query[$field], $field, ['open', 'closed', 'cancelled']);
            } else {
                $filters[$field] = in_array($field, ['guide_id', 'plan_id', 'package_id'], true)
                    ? Input::integer($query[$field], $field) : Input::text($query[$field], $field, 160);
            }
        }
        if ($guideUser !== null) {
            $guide = $this->required($this->guides->forUser($guideUser));
            $filters['guide_id'] = $guide['id'];
        }
        if (!$management && $kind === 'packages') { $filters['is_active'] = 1; }
        if (!$management && $kind === 'schedules') { $filters['status'] = 'open'; }
        $rows = $this->models[$kind]->all($filters, $limit, $offset, $kind === 'schedules' && !$management);
        return array_map(fn ($row) => $this->enrich($kind, $row, $management), $rows);
    }

    public function get(string $kind, int $id, bool $management = false): array
    {
        $row = $this->required($this->models[$kind]->find($id));
        if (!$management && (($kind === 'packages' && !(bool) $row['is_active']) || ($kind === 'schedules' && $row['status'] !== 'open'))) {
            throw new HttpException(404, 'not_found', 'Record not found.');
        }
        if (!$management && $kind === 'schedules') {
            $package = $this->models['packages']->find((int) $row['package_id']);
            if (!$package || !(bool) $package['is_active'] || $row['starts_at'] <= gmdate('Y-m-d H:i:s')) {
                throw new HttpException(404, 'not_found', 'Record not found.');
            }
        }
        return $this->enrich($kind, $row, $management);
    }

    private function authorize(string $kind, array $actor, ?array $row): ?int
    {
        if ($kind === 'tours') {
            if (in_array($actor['role'], ['admin', 'manager'], true)) { return null; }
            if ($actor['role'] !== 'tour_guide') {
                throw new HttpException(403, 'forbidden', 'Tour plan management access required.');
            }
            $profile = $this->required($this->guides->forUser((int) $actor['id']));
            $guide = $this->required($this->guides->find((int) $profile['id'], true));
            if (!(bool) $guide['is_active'] || $guide['verification_status'] !== 'approved') {
                throw new HttpException(403, 'guide_not_approved', 'Guide approval is required for this operation.');
            }
            if ($row !== null && (int) $row['guide_id'] !== (int) $guide['id']) {
                throw new HttpException(403, 'forbidden', 'This plan belongs to another guide.');
            }
            return (int) $guide['id'];
        }
        if (!in_array($actor['role'], ['admin', 'manager'], true)) {
            throw new HttpException(403, 'forbidden', 'Management access required.');
        }
        return null;
    }

    public function save(string $kind, ?int $id, array $input, array $actor, bool $replace = false): array
    {
        $fields = self::FIELDS[$kind];
        if ($kind === 'tours' && $id === null && in_array($actor['role'], ['admin', 'manager'], true)) {
            $fields[] = 'guide_id';
        }
        Input::fields($input, $fields);
        if ($input === []) { Input::fail('body', 'Provide at least one field.'); }
        return $this->db->transaction(function () use ($kind, $id, $input, $actor, $replace): array {
            $model = $this->models[$kind];
            $old = $id === null ? null : $this->required($model->find($id, true));
            $guide = $this->authorize($kind, $actor, $old);
            $base = $old === null || $replace ? [] : array_intersect_key($this->enrich($kind, $old), array_flip(self::FIELDS[$kind]));
            if (isset($base['is_active'])) { $base['is_active'] = (bool) $base['is_active']; }
            $data = array_replace($base, $input);
            $places = null;
            if ($kind === 'places') {
                foreach (['name' => 160, 'city' => 120, 'country' => 120, 'description' => 10000] as $field => $max) {
                    $data[$field] = Input::text($data[$field] ?? null, $field, $max);
                }
                $url = $data['image_url'] ?? null;
                if ($url !== null && (!is_string($url) || strlen($url) > 2048
                    || !filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true))) {
                    Input::fail('image_url', 'Use an HTTP or HTTPS URL.');
                }
                $data['image_url'] = $url;
            } elseif ($kind === 'tours') {
                if ($old === null) {
                    if ($guide === null) {
                        $guide = Input::integer($data['guide_id'] ?? null, 'guide_id');
                        $owner = $this->required($this->guides->find($guide, true));
                        if (!(bool) $owner['is_active'] || $owner['verification_status'] !== 'approved') {
                            Input::fail('guide_id', 'Select an approved, active guide.');
                        }
                    }
                    $data['guide_id'] = $guide;
                }
                $data['title'] = Input::text($data['title'] ?? null, 'title', 200);
                $data['description'] = Input::text($data['description'] ?? null, 'description', 10000);
            } elseif ($kind === 'packages') {
                $data['plan_id'] = Input::integer($data['plan_id'] ?? null, 'plan_id');
                $this->required($this->models['tours']->find($data['plan_id']));
                $data['title'] = Input::text($data['title'] ?? null, 'title', 200);
                $data['description'] = Input::text($data['description'] ?? null, 'description', 10000);
                $data['price_per_person'] = Input::price($data['price_per_person'] ?? null);
                $currency = $data['currency'] ?? null;
                if (!is_string($currency) || !preg_match('/^[A-Z]{3}$/D', $currency)) {
                    Input::fail('currency', 'Use a three-letter uppercase currency code.');
                }
                $data['currency'] = $currency;
                $data['duration_minutes'] = Input::integer($data['duration_minutes'] ?? null, 'duration_minutes', 1000000);
                $data['is_active'] = Input::boolean($data['is_active'] ?? true, 'is_active');
                $places = Input::ids($data['place_ids'] ?? null, 'place_ids');
                foreach ($places as $place) { $this->required($this->models['places']->find($place)); }
                unset($data['place_ids']);
            } else {
                $data['package_id'] = Input::integer($data['package_id'] ?? null, 'package_id');
                $this->required($this->models['packages']->find($data['package_id']));
                if ($old !== null && (int) $old['package_id'] !== $data['package_id']) {
                    throw new HttpException(409, 'schedule_package_fixed', 'A schedule cannot be moved to another package.');
                }
                foreach (['starts_at', 'ends_at'] as $field) { $data[$field] = Input::date($data[$field] ?? null, $field); }
                if ($data['ends_at'] <= $data['starts_at']) { Input::fail('ends_at', 'End must follow start.'); }
                if ($data['starts_at'] <= gmdate('Y-m-d H:i:s')) {
                    Input::fail('starts_at', 'Schedules must start in the future.');
                }
                foreach (['departure_info', 'return_info'] as $field) {
                    $data[$field] = Input::text($data[$field] ?? null, $field, 255);
                }
                $data['capacity'] = Input::integer($data['capacity'] ?? null, 'capacity', 1000000);
                $data['status'] = Input::choice($data['status'] ?? 'open', 'status', ['open', 'closed', 'cancelled']);
                if ($old !== null) {
                    $reserved = $this->bookings->reserved($id);
                    if ($data['capacity'] < $reserved || ($data['status'] === 'cancelled' && $reserved > 0)) {
                        throw new HttpException(409, 'reserved_capacity', 'Reserved seats prevent this schedule change.');
                    }
                    $assigned = $this->db->fetchAll('SELECT guide_id FROM guide_assignments WHERE schedule_id = :id ORDER BY guide_id', ['id' => $id]);
                    foreach ($assigned as $assignment) {
                        $guideId = (int) $assignment['guide_id'];
                        $this->guides->find($guideId, true);
                        if ($data['status'] !== 'cancelled') {
                            $this->checkOverlap($guideId, $id, $data['starts_at'], $data['ends_at']);
                        }
                    }
                }
            }
            if ($id === null) { $id = $model->insert($data); }
            else { $model->update($id, $data); }
            if ($places !== null) {
                $this->db->execute('DELETE FROM package_places WHERE package_id = :id', ['id' => $id]);
                foreach ($places as $place) {
                    $this->db->execute('INSERT INTO package_places (package_id, place_id) VALUES (:package, :place)',
                        ['package' => $id, 'place' => $place]);
                }
            }
            return $this->enrich($kind, $this->required($model->find($id)));
        });
    }

    public function delete(string $kind, int $id, array $actor): void
    {
        $this->db->transaction(function () use ($kind, $id, $actor): void {
            $model = $this->models[$kind];
            $row = $this->required($model->find($id, true));
            $this->authorize($kind, $actor, $row);
            if ($kind === 'schedules' && $this->db->fetchOne('SELECT id FROM bookings WHERE schedule_id = :id LIMIT 1', ['id' => $id])) {
                throw new HttpException(409, 'record_in_use', 'Schedules with booking history cannot be deleted.');
            }
            $model->delete($id);
        });
    }

    private function checkOverlap(int $guide, int $schedule, string $start, string $end): void
    {
        $conflict = $this->db->fetchOne(
            "SELECT s.id FROM guide_assignments a JOIN tour_schedules s ON s.id = a.schedule_id
             WHERE a.guide_id = :guide AND s.id <> :id AND s.status <> 'cancelled'
             AND s.starts_at < :ends AND s.ends_at > :starts LIMIT 1",
            ['guide' => $guide, 'id' => $schedule, 'ends' => $end, 'starts' => $start]
        );
        if ($conflict) { throw new HttpException(409, 'guide_unavailable', 'Guide has an overlapping assignment.'); }
    }

    public function assignment(int $scheduleId, int $guideId, array $actor, bool $remove): void
    {
        if (!in_array($actor['role'], ['admin', 'manager'], true)) {
            throw new HttpException(403, 'forbidden', 'Management access required.');
        }
        $this->db->transaction(function () use ($scheduleId, $guideId, $remove): void {
            $guide = $this->required($this->guides->find($guideId, true));
            $schedule = $this->required($this->models['schedules']->find($scheduleId, true));
            if ($remove) {
                if (!$this->guides->unassign($scheduleId, $guideId)) {
                    throw new HttpException(404, 'not_found', 'Assignment not found.');
                }
                return;
            }
            if (!(bool) $guide['is_active'] || $guide['verification_status'] !== 'approved') {
                throw new HttpException(409, 'guide_unavailable', 'Only approved, active guides can be assigned.');
            }
            if ($schedule['status'] === 'cancelled') {
                throw new HttpException(409, 'guide_unavailable', 'A cancelled schedule cannot receive a guide.');
            }
            $this->checkOverlap($guideId, $scheduleId, $schedule['starts_at'], $schedule['ends_at']);
            $this->guides->assign($scheduleId, $guideId);
        });
    }

    public function guideList(array $query): array
    {
        Input::fields($query, ['limit', 'offset', 'available_for_schedule_id']);
        [$limit, $offset] = Input::pagination($query);
        if (isset($query['available_for_schedule_id'])) {
            $id = Input::integer($query['available_for_schedule_id'], 'available_for_schedule_id');
            $schedule = $this->required($this->models['schedules']->find($id));
            return $schedule['status'] === 'cancelled' ? [] : $this->guides->availableForSchedule($schedule, $limit, $offset);
        }
        return $this->guides->all($limit, $offset);
    }

    public function guide(int $id): array
    {
        return $this->required($this->guides->find($id));
    }

    public function guideSchedules(int $user): array
    {
        $guide = $this->required($this->guides->forUser($user));
        return $this->guides->schedules((int) $guide['id']);
    }
}
