<?php
declare(strict_types=1);
namespace Tour\Integrations;

use Tour\Core\HttpException;
use Tour\Core\Session;
use Tour\Models\ExternalRequestHistory;
use Tour\Utils\Input;

final class ExternalGateway
{
    private array $definitions;
    public function __construct(private array $config, private Session $session, private ExternalRequestHistory $history)
    {
        $this->definitions = ['hotel'=>new HotelService(), 'restaurant'=>new RestaurantService(), 'taxi'=>new TaxiService()];
    }

    public function services(): array
    {
        return ['mode'=>$this->config['mode'], 'services'=>array_map(
            fn ($definition) => array_keys($definition->operations()), $this->definitions
        )];
    }

    public function history(int $userId, array $query): array
    {
        Input::fields($query, ['limit','offset']);
        [$limit, $offset] = Input::pagination($query);
        return $this->history->list($userId, $limit, $offset);
    }

    public function execute(string $service, string $operation, array $input, int $userId): array
    {
        $definition = $this->definitions[$service] ?? null;
        if (!$definition) { throw new HttpException(404, 'not_found', 'Service not found.'); }
        $input = $definition->validate($operation, $input);
        $mode = $this->config['mode'];
        if ($operation === 'status' && in_array($mode, ['mock','real'], true)) {
            $record = $this->history->find($userId, $service, $mode, $input['id']);
            if (!$record) { throw new HttpException(404, 'not_found', 'Reservation not found.'); }
            if ($mode === 'mock' && !$this->config['production']) {
                return ['mode'=>'mock', 'service'=>$service, 'result'=>['reservation'=>[
                    'id'=>$record['reference_id'], 'status'=>$record['status_snapshot'],
                    'description'=>'Simulated request only'
                ]]];
            }
        }
        if ($mode === 'mock' && !$this->config['production']) {
            $provider = new MockProvider($service, $this->config['scenario'], $this->session);
        } elseif ($mode === 'real') {
            $settings = $this->config['providers'][$service];
            $file = __DIR__ . '/../config/external-contracts.local.php';
            $contracts = is_file($file) ? require $file : [];
            if ($settings['base_url'] === '' || !is_array($contracts) || !isset($contracts[$service])) {
                throw new HttpException(503, 'external_configuration', 'External service contract is unavailable.');
            }
            if (($settings['header_name'] === '') !== ($settings['header_value'] === '')) {
                throw new HttpException(503, 'external_configuration', 'External service is not configured.');
            }
            $headers = [];
            if ($settings['header_name'] !== '' && $settings['header_value'] !== '') {
                $headers[$settings['header_name']] = $settings['header_value'];
            }
            $provider = new ContractProvider(new HttpClient($settings['base_url'], $headers,
                $this->config['connect_ms'], $this->config['timeout_ms'], $this->config['production']), $contracts[$service]);
        } else {
            throw new HttpException(503, 'external_unavailable', 'External service is not configured.');
        }
        $result = $definition->normalize($operation, $provider->execute($operation, $input, $userId));
        if ($operation === 'reserve' || $operation === 'status') {
            $reservation = $result['reservation'];
            if (strlen($reservation['id']) > 200 || strlen($reservation['status']) > 200) {
                throw new HttpException(502, 'external_invalid_response', 'Invalid external service response.');
            }
            try { $this->history->record($userId, $service, $mode, $reservation); }
            catch (\PDOException) {
                throw new HttpException(503, 'external_history_unavailable',
                    'The request may have been submitted. Contact support before retrying.');
            }
        }
        return ['mode'=>$mode, 'service'=>$service, 'result'=>$result];
    }
}
