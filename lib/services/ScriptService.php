<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/input.php';

final class ScriptService
{
    public function handle(string $operation, array $input, array $data): array
    {
        $data['scripts'] = match ($operation) {
            'create' => $this->create($data['scripts'], $input),
            'update' => $this->update($data['scripts'], $input),
            'delete' => $this->delete($data['scripts'], $input),
            'favorite' => $this->favorite($data['scripts'], $input),
            default => throw new InvalidArgumentException('Acción no válida.'),
        };
        return $data;
    }

    public static function validateList(mixed $scripts): array
    {
        if (!is_array($scripts) || !array_is_list($scripts) || count($scripts) > 1000) {
            throw new InvalidArgumentException('El respaldo admite una lista de hasta 1000 scripts.');
        }
        $result = [];
        $ids = [];
        foreach ($scripts as $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException('El respaldo contiene un script no válido.');
            }
            $id = field($item, 'id', 64);
            if (isset($ids[$id])) {
                throw new InvalidArgumentException('El respaldo contiene identificadores de script duplicados.');
            }
            $ids[$id] = true;
            $result[] = ['id' => $id, ...self::validate($item)];
        }
        return $result;
    }

    private function create(array $scripts, array $input): array
    {
        if (count($scripts) >= 1000) {
            throw new InvalidArgumentException('Tu biblioteca admite hasta 1000 scripts.');
        }
        $scripts[] = ['id' => bin2hex(random_bytes(12)), ...self::validate($input)];
        return $scripts;
    }

    private function update(array $scripts, array $input): array
    {
        $index = $this->find($scripts, $input);
        $scripts[$index] = ['id' => $scripts[$index]['id'], ...self::validate($input)];
        return $scripts;
    }

    private function delete(array $scripts, array $input): array
    {
        $index = $this->find($scripts, $input);
        if (($input['confirmed'] ?? false) !== true) {
            throw new InvalidArgumentException('Confirma la eliminación del script.');
        }
        array_splice($scripts, $index, 1);
        return $scripts;
    }

    private function favorite(array $scripts, array $input): array
    {
        $index = $this->find($scripts, $input);
        if (!isset($input['favorite']) || !is_bool($input['favorite'])) {
            throw new InvalidArgumentException('El favorito del script no es válido.');
        }
        $scripts[$index]['favorite'] = $input['favorite'];
        return $scripts;
    }

    private function find(array $scripts, array $input): int
    {
        return recordIndex($scripts, field($input, 'id', 64), 'Este script ya no existe. Recarga la página.');
    }

    private static function validate(array $input): array
    {
        $language = field($input, 'language', 20);
        if (!in_array($language, ['bash', 'powershell', 'python', 'javascript', 'typescript', 'php', 'kotlin', 'json', 'sql', 'other'], true)) {
            throw new InvalidArgumentException('Selecciona un lenguaje válido para el script.');
        }
        $code = $input['code'] ?? null;
        if (!is_string($code) || preg_match('//u', $code) !== 1 || trim($code) === ''
            || preg_match_all('/./us', $code) > 100000) {
            throw new InvalidArgumentException('El código es obligatorio y admite hasta 100000 caracteres.');
        }
        if (isset($input['favorite']) && !is_bool($input['favorite'])) {
            throw new InvalidArgumentException('El favorito del script no es válido.');
        }
        return [
            'title' => field($input, 'title', 120),
            'description' => field($input, 'description', 2000, false),
            'language' => $language,
            'tags' => field($input, 'tags', 200, false),
            'code' => $code,
            'favorite' => $input['favorite'] ?? false,
        ];
    }
}
