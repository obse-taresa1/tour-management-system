<?php
declare(strict_types=1);

namespace Tour\Models;

final class Participant extends RecordModel
{
    protected const TABLE = 'participants';
    protected const FIELDS = ['booking_id', 'full_name'];
    protected const FILTERS = ['booking_id'];
    protected const SEARCH = [];
}
