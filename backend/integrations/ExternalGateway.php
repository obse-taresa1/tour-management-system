<?php
declare(strict_types=1);
namespace Tour\Integrations;

use Tour\Core\HttpException;
use Tour\Core\Session;

final class ExternalGateway
{
    private array $definitions;
    public function __construct(private array $config, private Session $session)
    {
        $this->definitions = ['hotel'=>new HotelService(), 'restaurant'=>new RestaurantService(), 'taxi'=>new TaxiService()];
    }

    public function services(): array
    {
        return ['mode'=>$this->config['mode'], 'services'=>array_map(
            fn ($definition) => array_keys($definition->operations()), $this->definitions
        )];
    }

    public function execute(string $service, string $operation, array $input, int $userId): array
    {
        $definition = $this->definitions[$service] ?? null;
        if (!$definition) { throw new HttpException(404, 'not_found', 'Service not found.'); }
        $input = $definition->validate($operation, $input);
        $mode = $this->config['mode'];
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
        return ['mode'=>$mode, 'service'=>$service, 'result'=>$result];
    }
}
