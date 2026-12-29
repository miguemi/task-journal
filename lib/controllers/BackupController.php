<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/BackupService.php';

final class BackupController
{
    public function handle(string $operation, array $input, array $data): array
    {
        if ($operation !== 'import') {
            throw new InvalidArgumentException('Acción no válida.');
        }
        return (new BackupService())->import($data, $input);
    }
}
