<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/input.php';

final class CategoryService
{
    public function handle(string $operation, array $input, array $data): array
    {
        return match ($operation) {
            'create' => $this->create($data, $input),
            'update' => $this->update($data, $input),
            'delete' => $this->delete($data, $input),
            default => throw new InvalidArgumentException('Acción no válida.'),
        };
    }

    public static function defaults(): array
    {
        return [
            ['name' => 'Desarrollo', 'color' => 'info'],
            ['name' => 'Corrección', 'color' => 'error'],
            ['name' => 'Soporte', 'color' => 'warning'],
            ['name' => 'Despliegue', 'color' => 'success'],
            ['name' => 'Monitoreo', 'color' => 'secondary'],
            ['name' => 'Otros', 'color' => 'accent'],
        ];
    }

    public static function validateList(mixed $categories): array
    {
        if (!is_array($categories) || !array_is_list($categories) || count($categories) < 1 || count($categories) > 50) {
            throw new InvalidArgumentException('Debe haber entre 1 y 50 categorías.');
        }
        $result = [];
        foreach ($categories as $category) {
            if (!is_array($category) || !is_string($category['name'] ?? null) || !is_string($category['color'] ?? null)) {
                throw new InvalidArgumentException('La categoría debe tener nombre y color.');
            }
            $name = trim($category['name']);
            if ($name === '' || preg_match('//u', $name) !== 1 || preg_match_all('/./us', $name) > 30
                || preg_match('/[\x00-\x1F\x7F]/u', $name) || preg_match('/\ATodas\z/iu', $name)) {
                throw new InvalidArgumentException('Usa un nombre de categoría de 1 a 30 caracteres, diferente de «Todas».');
            }
            if (!in_array($category['color'], ['neutral', 'info', 'error', 'warning', 'success', 'secondary', 'accent', 'orange', 'violet', 'purple', 'indigo', 'lime', 'emerald', 'cyan', 'brown'], true)) {
                throw new InvalidArgumentException('Selecciona un color de categoría válido.');
            }
            foreach ($result as $existing) {
                if (preg_match('/\A' . preg_quote($name, '/') . '\z/iu', $existing['name'])) {
                    throw new InvalidArgumentException('Ya existe una categoría con ese nombre.');
                }
            }
            $result[] = ['name' => $name, 'color' => $category['color']];
        }
        return $result;
    }

    public static function index(array $categories, string $name): ?int
    {
        foreach ($categories as $index => $category) {
            if ($category['name'] === $name) {
                return $index;
            }
        }
        return null;
    }

    private function create(array $data, array $input): array
    {
        $data['categories'] = self::validateList([
            ...$data['categories'],
            ['name' => field($input, 'name', 30), 'color' => field($input, 'color', 20)],
        ]);
        return $data;
    }

    private function update(array $data, array $input): array
    {
        $originalName = field($input, 'originalName', 30);
        $index = $this->find($data['categories'], $originalName);
        $name = field($input, 'name', 30);
        $data['categories'][$index] = ['name' => $name, 'color' => field($input, 'color', 20)];
        $data['categories'] = self::validateList($data['categories']);
        foreach ($data['tasks'] as $key => $task) {
            if ($task['category'] === $originalName) {
                $data['tasks'][$key]['category'] = $name;
            }
        }
        return $data;
    }

    private function delete(array $data, array $input): array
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
            if ($replacement === $name || self::index($data['categories'], $replacement) === null) {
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
        $index = self::index($categories, $name);
        if ($index === null) {
            throw new InvalidArgumentException('La categoría ya no existe. Recarga la página.');
        }
        return $index;
    }
}
