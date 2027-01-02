<?php
declare(strict_types=1);
namespace Tour\Integrations;

use Tour\Core\HttpException;
use Tour\Utils\Input;

abstract class ServiceDefinition
{
    abstract public function operations(): array;

    public function validate(string $operation, array $input): array
    {
        $fields = $this->operations()[$operation] ?? null;
        if ($fields === null) { throw new HttpException(404, 'not_found', 'Service operation not found.'); }
        Input::fields($input, array_keys($fields));
        $result = [];
        foreach ($fields as $name => $type) {
            $value = $input[$name] ?? null;
            if ($type === 'integer') { $result[$name] = Input::integer($value, $name, 100); }
            elseif ($type === 'date') {
                $value = Input::text($value, $name, 10);
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                if (!$date || $date->format('Y-m-d') !== $value) { Input::fail($name, 'Use YYYY-MM-DD.'); }
                $result[$name] = $value;
            } elseif ($type === 'time') {
                if (!is_string($value) || !preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/D', $value)) {
                    Input::fail($name, 'Use HH:MM.');
                }
                $result[$name] = $value;
            } else { $result[$name] = Input::text($value, $name, 200); }
        }
        if (isset($result['check_in'], $result['check_out']) && $result['check_out'] <= $result['check_in']) {
            Input::fail('check_out', 'Check-out must follow check-in.');
        }
        return $result;
    }

    public function normalize(string $operation, array $result): array
    {
        // Only the internal fields below cross the API boundary.
        $shape = match ($operation) {
            'search' => ['items', 'list'],
            'details' => ['item', 'item'],
            'availability' => ['availability', 'availability'],
            'reserve', 'status' => ['reservation', 'reservation'],
            default => throw new HttpException(404, 'not_found', 'Service operation not found.')
        };
        [$key, $type] = $shape;
        $value = $result[$key] ?? null;
        if ($type === 'list') {
            if (!is_array($value) || !array_is_list($value) || count($value) > 200) { $this->invalid(); }
            return [$key => array_map(fn ($item) => $this->item($item, 'item'), $value)];
        }
        return [$key => $this->item($value, $type)];
    }

    private function item(mixed $value, string $type): array
    {
        if (!is_array($value)) { $this->invalid(); }
        $fields = match ($type) {
            'item' => ['id','name','description'],
            'reservation' => ['id','status','description'],
            'availability' => ['description']
        };
        $out = [];
        foreach ($fields as $field) {
            if (!is_string($value[$field] ?? null) || trim($value[$field]) === '' || strlen($value[$field]) > 2000) {
                $this->invalid();
            }
            $out[$field] = $value[$field];
        }
        if ($type === 'availability') {
            if (!is_bool($value['available'] ?? null)) { $this->invalid(); }
            $out['available'] = $value['available'];
        }
        if (in_array($type, ['item','availability'], true) && (isset($value['price']) || isset($value['currency']))) {
            if (!is_string($value['price'] ?? null) || !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $value['price'])
                || !is_string($value['currency'] ?? null) || !preg_match('/^[A-Z]{3}$/D', $value['currency'])) {
                $this->invalid();
            }
            $out['price'] = $value['price'];
            $out['currency'] = $value['currency'];
        }
        return $out;
    }

    private function invalid(): never
    {
        throw new HttpException(502, 'external_invalid_response', 'Invalid external service response.');
    }
}
