<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/NoteService.php';

final class NoteController
{
    public function handle(string $operation, array $input, array $data): array
    {
        return (new NoteService())->handle($operation, $input, $data);
    }
}
