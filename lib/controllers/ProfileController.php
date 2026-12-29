<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/ProfileService.php';

final class ProfileController
{
    public function handle(string $operation, array $input, array $data): array
    {
        if ($operation !== 'update') {
            throw new InvalidArgumentException('Acción no válida.');
        }
        $data['profile'] = (new ProfileService())->validate($input);
        return $data;
    }
}
