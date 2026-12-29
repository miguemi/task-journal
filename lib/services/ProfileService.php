<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/input.php';

final class ProfileService
{
    public function handle(string $operation, array $input, array $data): array
    {
        if ($operation !== 'update') {
            throw new InvalidArgumentException('Acción no válida.');
        }
        $data['profile'] = $this->validate($input);
        return $data;
    }

    public function validate(array $input): array
    {
        return [
            'name' => field($input, 'name', 100),
            'role' => field($input, 'role', 100),
            'area' => field($input, 'area', 100),
        ];
    }
}
