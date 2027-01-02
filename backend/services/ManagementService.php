<?php
declare(strict_types=1);
namespace Tour\Services;

use Tour\Core\Database;

final class ManagementService
{
    public function __construct(private Database $db) {}

    public function overview(): array
    {
        // Counts use the same UTC and reservation rules as the scheduling API.
        $counts = $this->db->fetchOne("SELECT
            (SELECT COUNT(*) FROM places) AS destinations,
            (SELECT COUNT(*) FROM tour_packages) AS packages,
            (SELECT COUNT(*) FROM tour_schedules WHERE starts_at > UTC_TIMESTAMP() AND status IN ('open','closed')) AS upcoming_schedules,
            (SELECT COUNT(*) FROM tour_schedules WHERE ends_at > UTC_TIMESTAMP() AND status = 'open') AS active_schedules,
            (SELECT COUNT(*) FROM guide_profiles g JOIN users u ON u.id=g.user_id
                WHERE u.role='tour_guide' AND u.is_active=1 AND g.verification_status='approved') AS approved_active_guides,
            (SELECT COUNT(*) FROM bookings) AS bookings,
            (SELECT COUNT(*) FROM bookings WHERE status='pending') AS pending_bookings,
            (SELECT COUNT(*) FROM bookings WHERE status='confirmed') AS confirmed_bookings,
            (SELECT COUNT(*) FROM participants p JOIN bookings b ON b.id=p.booking_id
                WHERE b.status IN ('pending','confirmed')) AS reserved_participants,
            (SELECT COUNT(*) FROM guide_assignments a JOIN guide_profiles g ON g.id=a.guide_id
                JOIN users u ON u.id=g.user_id JOIN tour_schedules s ON s.id=a.schedule_id
                WHERE s.ends_at > UTC_TIMESTAMP() AND s.status <> 'cancelled'
                AND (g.verification_status <> 'approved' OR u.is_active=0)) AS guide_attention");
        return array_map('intval', $counts);
    }
}
