<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/NoteService.php';

final class NoteController
{
    public function handle(string $operation, array $input, array $data): array
    {
        $service = new NoteService();
        $data['notes'] = match ($operation) {
            'create' => $service->create($data['notes'], $input),
            'update' => $service->update($data['notes'], $input),
            'delete' => $service->delete($data['notes'], $input),
            default => throw new InvalidArgumentException('Acción no válida.'),
        };
        return $data;
    }
}
