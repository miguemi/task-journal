<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/ScriptService.php';

final class ScriptController
{
    public function handle(string $operation, array $input, array $data): array
    {
        return (new ScriptService())->handle($operation, $input, $data);
    }
}
