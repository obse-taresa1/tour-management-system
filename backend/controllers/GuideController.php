<?php
declare(strict_types=1);

namespace Tour\Controllers;

use Tour\Core\Request;
use Tour\Core\Response;
use Tour\Services\CatalogService;
use Tour\Utils\Input;

final class GuideController
{
    public function __construct(private CatalogService $catalog) {}

    public function index(Request $r): Response
    {
        return Response::json(['data' => ['guides' => $this->catalog->guideList($r->query)]]);
    }

    public function show(Request $r): Response
    {
        return Response::json(['data' => ['guide' => $this->catalog->guide(Input::integer($r->param('id'), 'id'))]]);
    }

    public function schedules(Request $r): Response
    {
        return Response::json(['data' => ['schedules' => $this->catalog->guideSchedules((int) $r->attribute('user')['id'])]]);
    }

    public function plans(Request $r): Response
    {
        return Response::json(['data' => ['tours' => $this->catalog->list('tours', $r->query, (int) $r->attribute('user')['id'])]]);
    }

    public function assign(Request $r): Response
    {
        $data = $r->json();
        Input::fields($data, ['guide_id']);
        $this->catalog->assignment(Input::integer($r->param('id'), 'id'), Input::integer($data['guide_id'] ?? null, 'guide_id'), $r->attribute('user'), false);
        return Response::json(['data' => ['message' => 'Guide assigned.']], 201);
    }

    public function unassign(Request $r): Response
    {
        $this->catalog->assignment(Input::integer($r->param('id'), 'id'), Input::integer($r->param('guideId'), 'guideId'), $r->attribute('user'), true);
        return Response::json(['data' => ['message' => 'Guide unassigned.']]);
    }
}
