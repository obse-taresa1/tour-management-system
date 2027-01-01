<?php
declare(strict_types=1);

namespace Tour\Models;

final class TourSchedule extends RecordModel
{
    protected const TABLE = 'tour_schedules';
    protected const FIELDS = ['package_id', 'starts_at', 'ends_at', 'departure_info', 'return_info', 'capacity', 'status'];
    protected const FILTERS = ['package_id', 'status'];
    protected const SEARCH = ['departure_info'];
    protected const PUBLIC_WHERE = [
        'starts_at > UTC_TIMESTAMP()',
        'EXISTS (SELECT 1 FROM tour_packages p WHERE p.id = tour_schedules.package_id AND p.is_active = 1)',
    ];
}
