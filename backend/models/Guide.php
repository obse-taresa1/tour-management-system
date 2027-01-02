<?php
declare(strict_types=1);

namespace Tour\Models;

use Tour\Core\Database;

final class Guide
{
    public function __construct(private Database $db) {}

    public function find(int $id, bool $lock = false): ?array
    {
        return $this->db->fetchOne(
            "SELECT g.id, g.user_id, g.professional_details, g.qualifications, g.experience_years, g.languages_spoken, g.verification_status, u.full_name, u.is_active
             FROM guide_profiles g JOIN users u ON u.id = g.user_id
             WHERE g.id = :id AND u.role = 'tour_guide'" . ($lock ? ' FOR UPDATE' : ''), ['id' => $id]
        );
    }

    public function all(int $limit, int $offset): array
    {
        return $this->db->fetchAll(
            "SELECT g.id, g.user_id, g.professional_details, g.qualifications, g.experience_years, g.languages_spoken, g.verification_status, u.full_name, u.is_active
             FROM guide_profiles g JOIN users u ON u.id = g.user_id
             WHERE u.role = 'tour_guide' ORDER BY g.id LIMIT " . $limit . ' OFFSET ' . $offset
        );
    }

    public function availableForSchedule(array $schedule, int $limit, int $offset): array
    {
        return $this->db->fetchAll(
            "SELECT g.id, g.user_id, g.professional_details, g.qualifications, g.experience_years,
                    g.languages_spoken, g.verification_status, u.full_name, u.is_active
             FROM guide_profiles g JOIN users u ON u.id = g.user_id
             WHERE u.role = 'tour_guide' AND u.is_active = 1 AND g.verification_status = 'approved'
             AND NOT EXISTS (
                 SELECT 1 FROM guide_assignments a JOIN tour_schedules s ON s.id = a.schedule_id
                 WHERE a.guide_id = g.id AND (s.id = :id OR
                     (s.status <> 'cancelled' AND s.starts_at < :ends AND s.ends_at > :starts))
             ) ORDER BY u.full_name, g.id LIMIT " . $limit . ' OFFSET ' . $offset,
            ['id' => $schedule['id'], 'ends' => $schedule['ends_at'], 'starts' => $schedule['starts_at']]
        );
    }

    public function forUser(int $userId): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, user_id, professional_details, verification_status FROM guide_profiles WHERE user_id = :id', ['id' => $userId]
        );
    }

    public function forSchedule(int $scheduleId): array
    {
        return $this->db->fetchAll("SELECT g.id, u.full_name, u.is_active, g.verification_status
            FROM guide_assignments a JOIN guide_profiles g ON g.id = a.guide_id
            JOIN users u ON u.id = g.user_id WHERE a.schedule_id = :id ORDER BY u.full_name, g.id",
            ['id' => $scheduleId]);
    }

    public function assigned(int $scheduleId, int $guideId): bool
    {
        return $this->db->fetchOne(
            'SELECT guide_id FROM guide_assignments WHERE schedule_id = :schedule AND guide_id = :guide',
            ['schedule' => $scheduleId, 'guide' => $guideId]
        ) !== null;
    }

    public function assign(int $scheduleId, int $guideId): void
    {
        $this->db->execute('INSERT INTO guide_assignments (schedule_id, guide_id) VALUES (:schedule, :guide)',
            ['schedule' => $scheduleId, 'guide' => $guideId]);
    }

    public function unassign(int $scheduleId, int $guideId): int
    {
        return $this->db->execute('DELETE FROM guide_assignments WHERE schedule_id = :schedule AND guide_id = :guide',
            ['schedule' => $scheduleId, 'guide' => $guideId]);
    }

    public function schedules(int $guideId): array
    {
        return $this->db->fetchAll(
            'SELECT s.* FROM tour_schedules s JOIN guide_assignments a ON a.schedule_id = s.id
             WHERE a.guide_id = :id ORDER BY s.starts_at, s.id', ['id' => $guideId]
        );
    }
}
