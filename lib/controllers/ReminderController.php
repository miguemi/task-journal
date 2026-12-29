<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/ReminderService.php';

final class ReminderController
{
    public function handle(string $operation, array $input, array $data): array
    {
        $service = new ReminderService();
        $data['reminders'] = match ($operation) {
            'create' => $service->create($data['reminders'], $input),
            'update' => $service->update($data['reminders'], $input),
            'delete' => $service->delete($data['reminders'], $input),
            'complete' => $service->complete($data['reminders'], $input),
            default => throw new InvalidArgumentException('Acción no válida.'),
        };
        return $data;
    }
}
