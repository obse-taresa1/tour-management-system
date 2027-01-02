<?php
declare(strict_types=1);
namespace Tour\Controllers;

use Tour\Core\Request;
use Tour\Core\Response;
use Tour\Services\ManagementService;

final class ManagementController
{
    public function __construct(private ManagementService $service) {}
    public function overview(Request $request): Response
    {
        return Response::data(['overview'=>$this->service->overview()]);
    }
}
