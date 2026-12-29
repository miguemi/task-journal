<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/input.php';
require_once dirname(__DIR__) . '/scripts.php';

final class ScriptService
{
    public function create(array $scripts, array $input): array
    {
        if (count($scripts) >= 1000) {
            throw new InvalidArgumentException('Tu biblioteca admite hasta 1000 scripts.');
        }
        $scripts[] = ['id' => bin2hex(random_bytes(12)), ...validatedScript($input)];
        return $scripts;
    }

    public function update(array $scripts, array $input): array
    {
        $index = $this->find($scripts, $input);
        $scripts[$index] = ['id' => $scripts[$index]['id'], ...validatedScript($input)];
        return $scripts;
    }

    public function delete(array $scripts, array $input): array
    {
        $index = $this->find($scripts, $input);
        if (($input['confirmed'] ?? false) !== true) {
            throw new InvalidArgumentException('Confirma la eliminación del script.');
        }
        array_splice($scripts, $index, 1);
        return $scripts;
    }

    public function favorite(array $scripts, array $input): array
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
}
