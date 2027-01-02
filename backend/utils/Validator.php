<?php
declare(strict_types=1);

namespace Tour\Utils;

use LogicException;
use Tour\Core\HttpException;

final class Validator
{
    public static function validate(array $data, array $rules): array
    {
        $errors = [];
        $validated = [];
        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $required = in_array('required', $fieldRules, true);
            if ($value === null || (is_string($value) && trim($value) === '')) {
                if ($required) {
                    $errors[$field] = 'This field is required.';
                } elseif (array_key_exists($field, $data)) {
                    $validated[$field] = $value;
                }
                continue;
            }
            foreach ($fieldRules as $rule) {
                [$name, $argument] = array_pad(explode(':', $rule, 2), 2, null);
                $numericRule = in_array('integer', $fieldRules, true);
                $size = $numericRule && (is_int($value) || (is_string($value) && filter_var($value, FILTER_VALIDATE_INT) !== false))
                    ? (int) $value
                    : (is_string($value) ? self::length($value) : (is_int($value) ? $value : null));
                $valid = match ($name) {
                    'required' => true,
                    'string' => is_string($value),
                    'integer' => is_int($value) || (is_string($value) && filter_var($value, FILTER_VALIDATE_INT) !== false),
                    'email' => is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
                    'min' => $size !== null && $size >= (int) $argument,
                    'max' => $size !== null && $size <= (int) $argument,
                    default => throw new LogicException('Unknown validation rule.'),
                };
                if (!$valid) {
                    $errors[$field] = 'Failed validation rule: ' . $name . '.';
                    break;
                }
            }
            if (!isset($errors[$field])) {
                $validated[$field] = $value;
            }
        }
        if ($errors !== []) {
            throw new HttpException(422, 'validation_failed', 'Please check the supplied fields.', $errors);
        }
        return $validated;
    }

    private static function length(string $value): int
    {
        $length = preg_match_all('/./us', $value);
        return $length === false ? strlen($value) : $length;
    }
}
