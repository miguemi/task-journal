<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/CategoryService.php';

final class CategoryController
{
    public function handle(string $operation, array $input, array $data): array
    {
        return (new CategoryService())->handle($operation, $input, $data);
    }
}
