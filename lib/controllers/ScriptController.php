<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/ScriptService.php';

final class ScriptController
{
    public function handle(string $operation, array $input, array $data): array
    {
        $service = new ScriptService();
        $data['scripts'] = match ($operation) {
            'create' => $service->create($data['scripts'], $input),
            'update' => $service->update($data['scripts'], $input),
            'delete' => $service->delete($data['scripts'], $input),
            'favorite' => $service->favorite($data['scripts'], $input),
            default => throw new InvalidArgumentException('Acción no válida.'),
        };
        return $data;
    }
}
