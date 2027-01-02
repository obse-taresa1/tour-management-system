<?php
declare(strict_types=1);

namespace Tour\Controllers;

use Tour\Core\Request;
use Tour\Core\Response;
use Tour\Services\BookingService;
use Tour\Utils\Input;

final class BookingController
{
    public function __construct(private BookingService $service) {}

    private function id(Request $r): int { return Input::integer($r->param('id'), 'id'); }
    private function actor(Request $r): array { return $r->attribute('user'); }

    public function index(Request $r): Response
    {
        return Response::data(['bookings' => $this->service->list($this->actor($r), $r->query)]);
    }

    public function show(Request $r): Response
    {
        return Response::data(['booking' => $this->service->get($this->id($r), $this->actor($r))]);
    }

    public function create(Request $r): Response
    {
        $result = $this->service->create($this->actor($r), $r->json());
        $booking = $result['booking'];
        return Response::data(['booking' => $booking], $result['created'] ? 201 : 200,
            $result['created'] ? ['Location' => 'bookings/' . $booking['id']] : []);
    }

    public function status(Request $r): Response
    {
        return Response::data(['booking' => $this->service->status($this->id($r), $this->actor($r), $r->json())]);
    }

    public function participants(Request $r): Response
    {
        return Response::data(['booking' => $this->service->participants($this->id($r), $this->actor($r), $r->json())]);
    }

    public function scheduleParticipants(Request $r): Response
    {
        return Response::data(['participants' => $this->service->scheduleParticipants($this->id($r), $this->actor($r))]);
    }
}
