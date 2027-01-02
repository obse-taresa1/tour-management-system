<?php
declare(strict_types=1);
namespace Tour\Integrations;

use Tour\Core\HttpException;

final class ContractProvider implements Provider
{
    public function __construct(private HttpClient $client, private array $operations) {}

    public function execute(string $operation, array $input, int $userId): array
    {
        // Each operator-supplied contract maps internal input to the actual provider
        // request and validates/maps its response. No provider paths are assumed.
        $contract = $this->operations[$operation] ?? null;
        if (!is_array($contract) || !is_callable($contract['request'] ?? null)
            || !is_callable($contract['response'] ?? null) || !is_string($contract['method'] ?? null)) {
            throw new HttpException(503, 'external_configuration', 'External service contract is unavailable.');
        }
        if ($operation === 'status' && !is_callable($contract['authorize'] ?? null)) {
            throw new HttpException(503, 'external_configuration', 'External service contract is unavailable.');
        }
        $request = $contract['request']($input, $userId);
        if (!is_array($request) || !is_string($request['path'] ?? null)
            || !is_array($request['query'] ?? []) || (isset($request['body']) && !is_array($request['body']))) {
            throw new HttpException(500, 'external_contract', 'External service contract is invalid.');
        }
        $raw = $this->client->request($contract['method'], $request['path'], $request['query'] ?? [], $request['body'] ?? null);
        try { $result = $contract['response']($raw); }
        catch (\Throwable) { throw new HttpException(502, 'external_invalid_response', 'Invalid external service response.'); }
        if ($operation === 'status' && (!is_callable($contract['authorize'] ?? null)
            || $contract['authorize']($raw, $userId) !== true)) {
            throw new HttpException(404, 'not_found', 'Reservation not found.');
        }
        if (!is_array($result)) { throw new HttpException(502, 'external_invalid_response', 'Invalid external service response.'); }
        return $result;
    }
}
