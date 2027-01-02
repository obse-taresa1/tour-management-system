<?php
declare(strict_types=1);

namespace Tour\Models;

use Tour\Core\Database;

final class BookingStore
{
    public function __construct(private Database $db) {}

    public function byUserSchedule(int $user, int $schedule): ?array
    {
        return $this->db->fetchOne('SELECT * FROM bookings WHERE user_id = :user AND schedule_id = :schedule FOR UPDATE',
            ['user' => $user, 'schedule' => $schedule]);
    }

    public function reserved(int $schedule): int
    {
        $row = $this->db->fetchOne(
            "SELECT COUNT(*) AS n FROM participants p JOIN bookings b ON b.id = p.booking_id
             WHERE b.schedule_id = :schedule AND b.status IN ('pending', 'confirmed')", ['schedule' => $schedule]
        );
        return (int) $row['n'];
    }

    public function participants(int $booking): array
    {
        return $this->db->fetchAll('SELECT id, full_name FROM participants WHERE booking_id = :id ORDER BY id', ['id' => $booking]);
    }

    public function replaceParticipants(int $booking, array $names): void
    {
        $this->db->execute('DELETE FROM participants WHERE booking_id = :id', ['id' => $booking]);
        $model = new Participant($this->db);
        foreach ($names as $name) {
            $model->insert(['booking_id' => $booking, 'full_name' => $name]);
        }
        if ($this->participants($booking) === []) {
            throw new \LogicException('Booking must have participants.');
        }
    }

    public function scheduleParticipants(int $schedule): array
    {
        return $this->db->fetchAll(
            "SELECT b.id AS booking_id, p.id, p.full_name FROM participants p JOIN bookings b ON b.id = p.booking_id
             WHERE b.schedule_id = :id AND b.status IN ('pending', 'confirmed') ORDER BY b.id, p.id", ['id' => $schedule]
        );
    }
}
