<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/ProfileService.php';

final class ProfileController
{
    public function handle(string $operation, array $input, array $data): array
    {
        return (new ProfileService())->handle($operation, $input, $data);
    }
}
