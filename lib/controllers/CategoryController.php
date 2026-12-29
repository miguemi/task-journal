<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/CategoryService.php';

final class CategoryController
{
    public function handle(string $operation, array $input, array $data): array
    {
        $service = new CategoryService();
        return match ($operation) {
            'create' => $service->create($data, $input),
            'update' => $service->update($data, $input),
            'delete' => $service->delete($data, $input),
            default => throw new InvalidArgumentException('Acción no válida.'),
        };
    }
}
