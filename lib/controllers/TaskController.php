<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/TaskService.php';

final class TaskController
{
    public function handle(string $operation, array $input, array $data): array
    {
        $service = new TaskService();
        $data['tasks'] = match ($operation) {
            'create' => $service->create($data['tasks'], $data['categories'], $input),
            'update' => $service->update($data['tasks'], $data['categories'], $input),
            'delete' => $service->delete($data['tasks'], $input),
            default => throw new InvalidArgumentException('Acción no válida.'),
        };
        return $data;
    }
}
