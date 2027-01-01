<?php
declare(strict_types=1);

namespace Tour\Models;

final class Place extends RecordModel
{
    protected const TABLE = 'places';
    protected const FIELDS = ['name', 'city', 'country', 'description', 'image_url'];
    protected const FILTERS = ['country', 'city'];
    protected const SEARCH = ['name', 'city', 'country'];
}
