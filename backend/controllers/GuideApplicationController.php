<?php
declare(strict_types=1);
namespace Tour\Controllers;

use Tour\Core\Request;
use Tour\Core\Response;
use Tour\Services\GuideApplicationService;
use Tour\Utils\Input;

final class GuideApplicationController
{
    public function __construct(private GuideApplicationService $service) {}
    public function own(Request $r): Response
    {
        return Response::data(['application'=>$this->service->own((int) $r->attribute('user')['id'])]);
    }
    public function updateOwn(Request $r): Response
    {
        return Response::data(['application'=>$this->service->updateOwn((int) $r->attribute('user')['id'], $r->json())]);
    }
    public function index(Request $r): Response
    {
        return Response::data(['applications'=>$this->service->list($r->query)]);
    }
    public function show(Request $r): Response
    {
        return Response::data(['application'=>$this->service->detail(Input::integer($r->param('id'), 'id'))]);
    }
    public function review(Request $r): Response
    {
        return Response::data(['application'=>$this->service->review(Input::integer($r->param('id'), 'id'),
            (int) $r->attribute('user')['id'], $r->json())]);
    }
}
