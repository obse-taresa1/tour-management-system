<?php
declare(strict_types=1);
namespace Tour\Integrations;

interface Provider
{
    /** Return the internal, validated representation for an operation. */
    public function execute(string $operation, array $input, int $userId): array;
}
