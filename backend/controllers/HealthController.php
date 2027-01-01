<?php
declare(strict_types=1);

namespace Tour\Controllers;

use Tour\Core\Request;
use Tour\Core\Response;
use Tour\Services\HealthService;

final class HealthController
{
    public function __construct(private HealthService $health) {}

    public function show(Request $request): Response
    {
        return Response::json(['data' => $this->health->status()]);
    }
}
