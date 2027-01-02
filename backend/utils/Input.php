<?php
declare(strict_types=1);

namespace Tour\Utils;

use DateTimeImmutable;
use DateTimeZone;
use Tour\Core\HttpException;

final class Input
{
    public static function fail(string $field, string $message): never
    {
        throw new HttpException(422, 'validation_failed', 'Please check the supplied fields.', [$field => $message]);
    }

    public static function fields(array $data, array $allowed): void
    {
        if (array_diff(array_keys($data), $allowed)) {
            throw new HttpException(422, 'validation_failed', 'Unexpected fields were supplied.');
        }
    }

    public static function text(mixed $value, string $field, int $max): string
    {
        if (!is_string($value) || trim($value) === '' || str_contains($value, "\0")) {
            self::fail($field, 'A nonempty text value is required.');
        }
        $value = trim($value);
        $length = preg_match_all('/./us', $value);
        if ($length === false || $length > $max) {
            self::fail($field, 'Text exceeds the allowed length or is invalid UTF-8.');
        }
        return $value;
    }

    public static function integer(mixed $value, string $field, int $max = PHP_INT_MAX): int
    {
        if ((!is_int($value) && !(is_string($value) && ctype_digit($value)))
            || (float) $value > $max || (int) $value < 1) {
            self::fail($field, 'A positive integer is required.');
        }
        return (int) $value;
    }

    public static function choice(mixed $value, string $field, array $choices): string
    {
        if (!is_string($value) || !in_array($value, $choices, true)) {
            self::fail($field, 'Invalid value.');
        }
        return $value;
    }

    public static function boolean(mixed $value, string $field): int
    {
        if (!is_bool($value)) {
            self::fail($field, 'A JSON boolean is required.');
        }
        return (int) $value;
    }

    public static function ids(mixed $value, string $field): array
    {
        if (!is_array($value) || !array_is_list($value) || $value === [] || count($value) > 100) {
            self::fail($field, 'Provide 1-100 IDs.');
        }
        $ids = array_map(static fn ($id) => self::integer($id, $field), $value);
        if (count(array_unique($ids)) !== count($ids)) {
            self::fail($field, 'Duplicate IDs are not allowed.');
        }
        return $ids;
    }

    public static function date(mixed $value, string $field): string
    {
        if (!is_string($value)) {
            self::fail($field, 'Use a UTC timestamp such as 2030-05-01T09:00:00Z.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}(?:T\d{2}:\d{2}:\d{2}Z| \d{2}:\d{2}:\d{2})$/D', $value)) {
            self::fail($field, 'Invalid UTC timestamp.');
        }
        $format = str_contains($value, 'T') ? '!Y-m-d\TH:i:s\Z' : '!Y-m-d H:i:s';
        $date = DateTimeImmutable::createFromFormat($format, $value, new DateTimeZone('UTC'));
        $expected = $format === '!Y-m-d\TH:i:s\Z' ? 'Y-m-d\TH:i:s\Z' : 'Y-m-d H:i:s';
        if (!$date || $date->format($expected) !== $value || (int) $date->format('Y') < 1000) {
            self::fail($field, 'Invalid UTC timestamp.');
        }
        return $date->format('Y-m-d H:i:s');
    }

    public static function price(mixed $value): string
    {
        if ((!is_string($value) && !is_int($value)) || !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', (string) $value)) {
            self::fail('price_per_person', 'Use a nonnegative decimal string with at most two decimal places.');
        }
        return (string) $value;
    }

    public static function pagination(array $query): array
    {
        $limit = self::integer($query['limit'] ?? 50, 'limit', 100);
        $offset = $query['offset'] ?? 0;
        if ((!is_int($offset) && !(is_string($offset) && ctype_digit($offset))) || (float) $offset > 10000000 || (int) $offset < 0) {
            self::fail('offset', 'Invalid offset.');
        }
        return [$limit, (int) $offset];
    }

    public static function participants(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value) || count($value) < 1 || count($value) > 1000) {
            self::fail('participants', 'Provide 1-1000 participants.');
        }
        $names = [];
        foreach ($value as $participant) {
            if (!is_array($participant)) {
                self::fail('participants', 'Each participant must be an object with full_name.');
            }
            self::fields($participant, ['full_name']);
            $names[] = self::text($participant['full_name'] ?? null, 'full_name', 160);
        }
        return $names;
    }
}
