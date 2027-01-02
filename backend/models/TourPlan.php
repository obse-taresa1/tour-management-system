<?php
declare(strict_types=1);

namespace Tour\Models;

final class TourPlan extends RecordModel
{
    protected const TABLE = 'tour_plans';
    protected const FIELDS = ['guide_id', 'title', 'description'];
    protected const FILTERS = ['guide_id'];
    protected const SEARCH = ['title', 'description'];
}
