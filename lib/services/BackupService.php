<?php
declare(strict_types=1);

require_once __DIR__ . '/ProfileService.php';
require_once __DIR__ . '/CategoryService.php';
require_once __DIR__ . '/ScriptService.php';
require_once __DIR__ . '/NoteService.php';
require_once __DIR__ . '/ReminderService.php';
require_once dirname(__DIR__) . '/input.php';

final class BackupService
{
    public function handle(string $operation, array $input, array $data): array
    {
        if ($operation !== 'import') {
            throw new InvalidArgumentException('Acción no válida.');
        }
        $backup = $input['backup'] ?? null;
        if (($input['confirmed'] ?? false) !== true) {
            throw new InvalidArgumentException('Confirma el reemplazo de tus datos.');
        }
        if (!is_array($backup) || !isset($backup['profile'], $backup['tasks'])
            || !is_array($backup['profile']) || !is_array($backup['tasks'])
            || !array_is_list($backup['tasks']) || count($backup['tasks']) > 10000) {
            throw new InvalidArgumentException('El respaldo debe contener un perfil y una lista de hasta 10000 tareas.');
        }
        $imported = [
            'profile' => (new ProfileService())->validate($backup['profile']),
            'tasks' => [],
            'categories' => CategoryService::validateList($backup['categories'] ?? CategoryService::defaults()),
            'scripts' => ScriptService::validateList(array_key_exists('scripts', $backup) ? $backup['scripts'] : $data['scripts']),
            'notes' => NoteService::validateList(array_key_exists('notes', $backup) ? $backup['notes'] : $data['notes']),
            'reminders' => ReminderService::validateList(array_key_exists('reminders', $backup) ? $backup['reminders'] : $data['reminders']),
        ];
        $ids = [];
        foreach ($backup['tasks'] as $number => $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException('La tarea ' . ($number + 1) . ' no es válida.');
            }
            $id = field($item, 'id', 64);
            if (isset($ids[$id])) {
                throw new InvalidArgumentException('El respaldo contiene identificadores de tarea duplicados.');
            }
            $ids[$id] = true;
            $date = field($item, 'date', 10);
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < '2000-01-01' || $date > '2100-12-31'
                || (int) $parsed->format('N') > 5) {
                throw new InvalidArgumentException('La tarea ' . ($number + 1) . ' debe tener una fecha válida de lunes a viernes entre 2000 y 2100.');
            }
            $category = field($item, 'category', 30);
            if (CategoryService::index($imported['categories'], $category) === null) {
                throw new InvalidArgumentException('La tarea ' . ($number + 1) . ' tiene una categoría no válida.');
            }
            $imported['tasks'][] = [
                'id' => $id,
                'date' => $date,
                'title' => field($item, 'title', 600),
                'description' => field($item, 'description', 4000, false),
                'category' => $category,
            ];
        }
        return $imported;
    }
}
