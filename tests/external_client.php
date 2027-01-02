<?php
declare(strict_types=1);
require __DIR__ . '/../backend/bootstrap.php';

use Tour\Core\HttpException;
use Tour\Integrations\HttpClient;
use Tour\Integrations\HotelService;
use Tour\Integrations\RestaurantService;
use Tour\Integrations\TaxiService;
use Tour\Integrations\MockProvider;
use Tour\Core\Session;

function check(bool $condition, string $message): void
{
    if (!$condition) { throw new RuntimeException($message); }
}
function failure(callable $call, int $status, string $code): void
{
    try { $call(); }
    catch (HttpException $e) {
        check($e->status === $status && $e->errorCode === $code, 'Unexpected error: ' . $e->errorCode);
        return;
    }
    throw new RuntimeException('Expected an HTTP exception.');
}
$url = $argv[1] ?? '';
check(str_starts_with($url, 'http://127.0.0.1:'), 'Local fixture required.');
$client = new HttpClient($url, ['X-Test-Auth'=>'fixture-token'], 500, 1500, false);
foreach (['GET','POST','PUT','PATCH','DELETE'] as $method) {
    $body = $method === 'GET' ? null : ['value'=>'hello'];
    $result = $client->request($method, 'echo', ['q'=>'a b'], $body);
    check($result['method'] === $method && $result['auth'] === true && $result['query'] === 'a b', 'HTTP method or header failed.');
    check($result['body'] === $body, 'JSON body failed.');
}
failure(fn () => $client->request('GET', 'invalid'), 502, 'external_invalid_response');
failure(fn () => $client->request('GET', 'error'), 502, 'external_error');
failure(fn () => $client->request('GET', 'redirect'), 502, 'external_error');
failure(fn () => $client->request('GET', 'large'), 502, 'external_invalid_response');
failure(fn () => $client->request('GET', '../escape'), 500, 'external_contract');
failure(fn () => (new HttpClient($url, [], 100, 100, false))->request('GET', 'slow'), 504, 'external_timeout');
$closed = (int) ($argv[2] ?? 0);
check($closed > 0 && $closed <= 65535, 'Closed fixture port required.');
failure(fn () => (new HttpClient('http://127.0.0.1:' . $closed, [], 5000, 7000, false))->request('GET', 'echo'), 503, 'external_unavailable');
failure(fn () => new HttpClient($url), 503, 'external_configuration');
failure(fn () => (new HttpClient($url, ['X-Test'=>"bad\r\nheader"], 100, 200, false))->request('GET', 'echo'), 503, 'external_configuration');

$hotel = new HotelService();
check($hotel->validate('availability', ['id'=>'h','check_in'=>'2030-01-01','check_out'=>'2030-01-02','guests'=>'2'])['guests'] === 2, 'Hotel validation failed.');
failure(fn () => $hotel->validate('reserve', ['id'=>'h','check_in'=>'2030-01-02','check_out'=>'2030-01-01','guests'=>2]), 422, 'validation_failed');
failure(fn () => (new RestaurantService())->validate('availability', ['id'=>'r','date'=>'2030-01-01','time'=>'25:00','party_size'=>2]), 422, 'validation_failed');
failure(fn () => (new TaxiService())->validate('reserve', ['pickup'=>'A','destination'=>'B','passengers'=>0]), 422, 'validation_failed');
failure(fn () => $hotel->normalize('search', ['items'=>[['id'=>'x']]]), 502, 'external_invalid_response');
$session = new Session(false);
foreach (['invalid_request'=>422,'invalid_response'=>502,'unavailable'=>503,'authentication'=>502,'timeout'=>504,'server_error'=>502] as $scenario=>$status) {
    try { (new MockProvider('hotel', $scenario, $session))->execute('search', ['location'=>'A'], 1); }
    catch (HttpException $e) { check($e->status === $status, 'Unexpected mock failure.'); continue; }
    throw new RuntimeException('Expected mock failure.');
}
check((new MockProvider('hotel', 'empty', $session))->execute('search', ['location'=>'A'], 1)['items'] === [], 'Empty mock failed.');
// Synthetic loopback contract exercises the adapter without assuming a provider contract.
$contract = [
    'status'=>[
        'method'=>'GET',
        'request'=>static fn (array $input, int $user) => ['path'=>'echo','query'=>['q'=>$input['id']]],
        'response'=>static fn (array $raw) => ['received'=>$raw['query']],
        'authorize'=>static fn (array $raw, int $user) => $user === 7 && $raw['auth'] === true
    ]
];
$adapter = new Tour\Integrations\ContractProvider($client, $contract);
check($adapter->execute('status', ['id'=>'fixture-id'], 7)['received'] === 'fixture-id', 'Contract mapping failed.');
failure(fn () => $adapter->execute('status', ['id'=>'fixture-id'], 8), 404, 'not_found');
failure(fn () => $adapter->execute('reserve', [], 7), 503, 'external_configuration');
echo "External client and mock scenarios passed.\n";
