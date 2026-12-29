<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/input.php';
require_once dirname(__DIR__) . '/notes.php';

final class NoteService
{
    public function create(array $notes, array $input): array
    {
        if (count($notes) >= 1000) {
            throw new InvalidArgumentException('Se admite un máximo de 1000 notas.');
        }
        $notes[] = ['id' => bin2hex(random_bytes(12)), ...validatedNote($input)];
        return $notes;
    }

    public function update(array $notes, array $input): array
    {
        $index = $this->find($notes, $input);
        $notes[$index] = ['id' => $notes[$index]['id'], ...validatedNote($input)];
        return $notes;
    }

    public function delete(array $notes, array $input): array
    {
        $index = $this->find($notes, $input);
        if (($input['confirmed'] ?? false) !== true) {
            throw new InvalidArgumentException('Confirma la eliminación de la nota.');
        }
        array_splice($notes, $index, 1);
        return $notes;
    }

    private function find(array $notes, array $input): int
    {
        return recordIndex($notes, field($input, 'id', 64), 'Esta nota ya no existe. Recarga la página.');
    }
}
