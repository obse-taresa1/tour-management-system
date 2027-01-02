<?php
declare(strict_types=1);
namespace Tour\Integrations;

use Tour\Core\HttpException;
use Tour\Core\Session;

final class MockProvider implements Provider
{
    public function __construct(private string $service, private string $scenario, private Session $session) {}

    public function execute(string $operation, array $input, int $userId): array
    {
        // Scenarios are controlled by server configuration, never by a browser.
        $failure = match ($this->scenario) {
            'invalid_request' => [422,'external_mock_invalid_request','Mock provider rejected the request.'],
            'invalid_response' => [502,'external_invalid_response','Invalid mock service response.'],
            'unavailable' => [503,'external_unavailable','Mock service is unavailable.'],
            'authentication' => [502,'external_error','Mock provider authentication failed.'],
            'timeout' => [504,'external_timeout','Mock service timed out.'],
            'server_error' => [502,'external_error','Mock provider could not complete the request.'],
            default => null
        };
        if ($failure) { throw new HttpException(...$failure); }
        $item = ['id'=>'mock-' . $this->service . '-1', 'name'=>'Mock ' . ucfirst($this->service),
            'description'=>'Synthetic development example'];
        if ($operation === 'search') { return ['items'=>$this->scenario === 'empty' ? [] : [$item]]; }
        if ($operation === 'details') { return ['item'=>array_merge($item, ['id'=>$input['id']])]; }
        if ($operation === 'availability') {
            return ['availability'=>['available'=>$this->scenario !== 'empty','description'=>'Simulated availability',
                'price'=>'75.00','currency'=>'USD']];
        }
        $key = 'external_mock_reservations';
        $records = $this->session->get($key) ?? [];
        if ($operation === 'reserve') {
            if (array_sum(array_map('count', $records[$userId] ?? [])) >= 100) { throw new HttpException(409, 'mock_limit', 'Mock session limit reached.'); }
            $id = 'mock-' . bin2hex(random_bytes(8));
            $reservation = ['id'=>$id,'status'=>'requested','description'=>'Simulated request only'];
            $records[$userId][$this->service][$id] = $reservation;
            $this->session->set($key, $records);
            return ['reservation'=>$reservation];
        }
        $reservation = $records[$userId][$this->service][$input['id']] ?? null;
        if (!$reservation || !str_starts_with($reservation['id'], 'mock-')) {
            throw new HttpException(404, 'not_found', 'Mock reservation not found.');
        }
        return ['reservation'=>$reservation];
    }
}
