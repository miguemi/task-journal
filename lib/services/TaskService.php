<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/input.php';
require_once __DIR__ . '/CategoryService.php';

final class TaskService
{
    public function handle(string $operation, array $input, array $data): array
    {
        $data['tasks'] = match ($operation) {
            'create' => $this->create($data['tasks'], $data['categories'], $input),
            'update' => $this->update($data['tasks'], $data['categories'], $input),
            'delete' => $this->delete($data['tasks'], $input),
            default => throw new InvalidArgumentException('Acción no válida.'),
        };
        return $data;
    }

    private function create(array $tasks, array $categories, array $input): array
    {
        $tasks[] = $this->task($input, $categories, bin2hex(random_bytes(12)));
        return $tasks;
    }

    private function update(array $tasks, array $categories, array $input): array
    {
        $index = $this->find($tasks, $input);
        $tasks[$index] = $this->task($input, $categories, $tasks[$index]['id']);
        return $tasks;
    }

    private function delete(array $tasks, array $input): array
    {
        $index = $this->find($tasks, $input);
        array_splice($tasks, $index, 1);
        return $tasks;
    }

    private function find(array $tasks, array $input): int|string
    {
        return recordIndex($tasks, field($input, 'id', 64), 'Esta tarea ya no existe. Recarga la página.');
    }

    private function task(array $input, array $categories, string $id): array
    {
        $date = field($input, 'date', 10);
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < '2000-01-01' || $date > '2100-12-31') {
            throw new InvalidArgumentException('Selecciona una fecha válida entre 2000 y 2100.');
        }
        if ((int) $parsed->format('N') > 5) {
            throw new InvalidArgumentException('Selecciona un día hábil, de lunes a viernes.');
        }
        $category = field($input, 'category', 30);
        if (CategoryService::index($categories, $category) === null) {
            throw new InvalidArgumentException('Selecciona una categoría válida.');
        }
        return [
            'id' => $id,
            'date' => $date,
            'title' => field($input, 'title', 600),
            'description' => field($input, 'description', 4000, false),
            'category' => $category,
        ];
    }
}
