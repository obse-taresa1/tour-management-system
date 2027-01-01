<?php
declare(strict_types=1);

namespace Tour\Models;

final class TourPackage extends RecordModel
{
    protected const TABLE = 'tour_packages';
    protected const FIELDS = ['plan_id', 'title', 'description', 'price_per_person', 'currency', 'duration_minutes', 'is_active'];
    protected const FILTERS = ['plan_id', 'is_active'];
    protected const SEARCH = ['title', 'description'];
}
