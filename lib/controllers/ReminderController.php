<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/ReminderService.php';

final class ReminderController
{
    public function handle(string $operation, array $input, array $data): array
    {
        return (new ReminderService())->handle($operation, $input, $data);
    }
}
