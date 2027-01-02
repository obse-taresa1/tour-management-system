<?php
declare(strict_types=1);

namespace Tour\Services;

final class HealthService
{
    public function status(): array
    {
        return ['service' => 'tour-management', 'status' => 'ok'];
    }
}
