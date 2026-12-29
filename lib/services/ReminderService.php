<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/input.php';
require_once dirname(__DIR__) . '/reminders.php';

final class ReminderService
{
    public function create(array $reminders, array $input): array
    {
        if (count($reminders) >= 1000) {
            throw new InvalidArgumentException('Se admite un máximo de 1000 recordatorios.');
        }
        $reminders[] = ['id' => bin2hex(random_bytes(12)), ...validatedReminder($input)];
        return $reminders;
    }

    public function update(array $reminders, array $input): array
    {
        $index = $this->find($reminders, $input);
        $reminders[$index] = ['id' => $reminders[$index]['id'], ...validatedReminder($input)];
        return $reminders;
    }

    public function delete(array $reminders, array $input): array
    {
        $index = $this->find($reminders, $input);
        if (($input['confirmed'] ?? false) !== true) {
            throw new InvalidArgumentException('Confirma la eliminación del recordatorio.');
        }
        array_splice($reminders, $index, 1);
        return $reminders;
    }

    public function complete(array $reminders, array $input): array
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
}
