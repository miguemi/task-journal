<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/TaskService.php';

final class TaskController
{
    public function handle(string $operation, array $input, array $data): array
    {
        return (new TaskService())->handle($operation, $input, $data);
    }
}
