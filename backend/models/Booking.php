<?php
declare(strict_types=1);

namespace Tour\Models;

final class Booking extends RecordModel
{
    protected const TABLE = 'bookings';
    protected const FIELDS = ['user_id', 'schedule_id', 'status', 'price_per_person', 'currency'];
    protected const FILTERS = ['user_id', 'schedule_id', 'status'];
    protected const SEARCH = [];
}
