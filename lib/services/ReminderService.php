<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/input.php';

final class ReminderService
{
    public function handle(string $operation, array $input, array $data): array
    {
        $data['reminders'] = match ($operation) {
            'create' => $this->create($data['reminders'], $input),
            'update' => $this->update($data['reminders'], $input),
            'delete' => $this->delete($data['reminders'], $input),
            'complete' => $this->complete($data['reminders'], $input),
            default => throw new InvalidArgumentException('Acción no válida.'),
        };
        return $data;
    }

    public static function validateList(mixed $reminders): array
    {
        if (!is_array($reminders) || !array_is_list($reminders) || count($reminders) > 1000) {
            throw new InvalidArgumentException('El respaldo admite una lista de hasta 1000 recordatorios.');
        }
        $result = [];
        $ids = [];
        foreach ($reminders as $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException('El respaldo contiene un recordatorio no válido.');
            }
            $id = field($item, 'id', 64);
            if (isset($ids[$id])) {
                throw new InvalidArgumentException('El respaldo contiene identificadores de recordatorio duplicados.');
            }
            $ids[$id] = true;
            $result[] = ['id' => $id, ...self::validate($item)];
        }
        return $result;
    }

    private function create(array $reminders, array $input): array
    {
        if (count($reminders) >= 1000) {
            throw new InvalidArgumentException('Se admite un máximo de 1000 recordatorios.');
        }
        $reminders[] = ['id' => bin2hex(random_bytes(12)), ...self::validate($input)];
        return $reminders;
    }

    private function update(array $reminders, array $input): array
    {
        $index = $this->find($reminders, $input);
        $reminders[$index] = ['id' => $reminders[$index]['id'], ...self::validate($input)];
        return $reminders;
    }

    private function delete(array $reminders, array $input): array
    {
        $index = $this->find($reminders, $input);
        if (($input['confirmed'] ?? false) !== true) {
            throw new InvalidArgumentException('Confirma la eliminación del recordatorio.');
        }
        array_splice($reminders, $index, 1);
        return $reminders;
    }

    private function complete(array $reminders, array $input): array
    {
        $index = $this->find($reminders, $input);
        if (!isset($input['completed']) || !is_bool($input['completed'])) {
            throw new InvalidArgumentException('El estado del recordatorio no es válido.');
        }
        $reminders[$index]['completed'] = $input['completed'];
        return $reminders;
    }

    private function find(array $reminders, array $input): int
    {
        return recordIndex($reminders, field($input, 'id', 64), 'Este recordatorio ya no existe. Recarga la página.');
    }

    private static function validate(array $input): array
    {
        $date = field($input, 'date', 10, false);
        if ($date !== '') {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < '2000-01-01' || $date > '2100-12-31') {
                throw new InvalidArgumentException('Selecciona una fecha válida entre 2000 y 2100.');
            }
        }
        if (isset($input['completed']) && !is_bool($input['completed'])) {
            throw new InvalidArgumentException('El estado del recordatorio no es válido.');
        }
        return [
            'title' => field($input, 'title', 200),
            'description' => field($input, 'description', 2000, false),
            'date' => $date,
            'completed' => $input['completed'] ?? false,
        ];
    }
}
