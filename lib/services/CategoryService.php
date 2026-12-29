<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/categories.php';
require_once dirname(__DIR__) . '/input.php';

final class CategoryService
{
    public function create(array $data, array $input): array
    {
        $data['categories'] = validatedCategories([
            ...$data['categories'],
            ['name' => field($input, 'name', 30), 'color' => field($input, 'color', 20)],
        ]);
        return $data;
    }

    public function update(array $data, array $input): array
    {
        $originalName = field($input, 'originalName', 30);
        $index = $this->find($data['categories'], $originalName);
        $name = field($input, 'name', 30);
        $data['categories'][$index] = ['name' => $name, 'color' => field($input, 'color', 20)];
        $data['categories'] = validatedCategories($data['categories']);
        foreach ($data['tasks'] as $key => $task) {
            if ($task['category'] === $originalName) {
                $data['tasks'][$key]['category'] = $name;
            }
        }
        return $data;
    }

    public function delete(array $data, array $input): array
    {
        if (($input['confirmed'] ?? false) !== true) {
            throw new InvalidArgumentException('Confirma la eliminación de la categoría.');
        }
        $name = field($input, 'name', 30);
        $index = $this->find($data['categories'], $name);
        if (count($data['categories']) < 2) {
            throw new InvalidArgumentException('Debe quedar al menos una categoría. Crea otra antes de eliminar esta.');
        }
        $used = false;
        foreach ($data['tasks'] as $task) {
            if ($task['category'] === $name) {
                $used = true;
                break;
            }
        }
        if ($used) {
            $replacement = field($input, 'replacement', 30);
            if ($replacement === $name || categoryIndex($data['categories'], $replacement) === null) {
                throw new InvalidArgumentException('Elige otra categoría para reasignar las tareas.');
            }
            foreach ($data['tasks'] as $key => $task) {
                if ($task['category'] === $name) {
                    $data['tasks'][$key]['category'] = $replacement;
                }
            }
        }
        array_splice($data['categories'], $index, 1);
        return $data;
    }

    private function find(array $categories, string $name): int
    {
        $index = categoryIndex($categories, $name);
        if ($index === null) {
            throw new InvalidArgumentException('La categoría ya no existe. Recarga la página.');
        }
        return $index;
    }
}
