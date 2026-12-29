<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/input.php';

final class ProfileService
{
    public function validate(array $input): array
    {
        return [
            'name' => field($input, 'name', 100),
            'role' => field($input, 'role', 100),
            'area' => field($input, 'area', 100),
        ];
    }
}
