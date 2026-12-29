<?php
declare(strict_types=1);

require_once __DIR__ . '/ApiException.php';

function field(array $input, string $key, int $max, bool $required = true): string
{
    $value = $input[$key] ?? '';
    if (!is_string($value) || preg_match('//u', $value) !== 1) {
        throw new InvalidArgumentException('El campo ' . $key . ' no es válido.');
    }
    $value = trim($value);
    if (($required && $value === '') || preg_match_all('/./us', $value) > $max) {
        throw new InvalidArgumentException('Revisa el campo ' . $key . ' (máximo ' . $max . ' caracteres).');
    }
    return $value;
}

function recordIndex(array $records, string $id, string $missingMessage): int|string
{
    foreach ($records as $index => $record) {
        if ($record['id'] === $id) {
            return $index;
        }
    }
    throw new ApiException($missingMessage, 404);
}
