<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/ApiException.php';
require_once dirname(__DIR__) . '/JsonResponse.php';
require_once dirname(__DIR__) . '/ReportJsonStore.php';
require_once __DIR__ . '/BackupController.php';
require_once __DIR__ . '/CategoryController.php';
require_once __DIR__ . '/NoteController.php';
require_once __DIR__ . '/ProfileController.php';
require_once __DIR__ . '/ReminderController.php';
require_once __DIR__ . '/ScriptController.php';
require_once __DIR__ . '/TaskController.php';

final class ApiController
{
    public function __construct(private readonly ReportJsonStore $store)
    {
    }

    public function handle(): void
    {
        session_start();
        JsonResponse::headers();

        $method = $_SERVER['REQUEST_METHOD'];
        if (!in_array($method, ['GET', 'POST'], true)) {
            header('Allow: GET, POST');
            JsonResponse::send(['error' => 'Método no permitido.'], 405);
            return;
        }
        if ($method === 'POST' && (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
            JsonResponse::send(['error' => 'La sesión expiró. Recarga la página antes de guardar.'], 403);
            return;
        }
        session_write_close();

        try {
            $data = $method === 'GET' ? $this->store->read() : $this->update();
            JsonResponse::send($data);
        } catch (ApiException $exception) {
            JsonResponse::send(['error' => $exception->getMessage()], $exception->getCode());
        } catch (InvalidArgumentException | JsonException $exception) {
            JsonResponse::send(['error' => 'Datos no válidos: ' . $exception->getMessage()], 422);
        } catch (Throwable $exception) {
            error_log('Bitácora: ' . $exception->getMessage());
            JsonResponse::send(['error' => 'No se pudo leer o guardar el JSON. Revisa el archivo y los permisos de storage/.'], 500);
        }
    }

    private function update(): array
    {
        $limit = ReportJsonStore::MAX_BYTES + 1024;
        if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit) {
            throw new ApiException('El respaldo supera el límite de 20 MB.', 413);
        }
        $raw = file_get_contents('php://input', false, null, 0, $limit + 1);
        if ($raw === false || strlen($raw) > $limit) {
            throw new ApiException('El respaldo supera el límite de 20 MB.', 413);
        }
        $input = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($input)) {
            throw new InvalidArgumentException('La solicitud no es válida.');
        }
        $action = $input['action'] ?? '';
        $requestLimit = match ($action) {
            'script.create', 'script.update' => 1024 * 1024,
            'note.create', 'note.update' => 5 * 1024 * 1024,
            default => 32768,
        };
        if ($action !== 'backup.import' && strlen($raw) > $requestLimit) {
            throw new ApiException('La solicitud es demasiado grande.', 413);
        }
        if (!is_string($action) || !str_contains($action, '.')) {
            throw new InvalidArgumentException('Acción no válida.');
        }
        $checkSize = in_array($action, ['note.create', 'note.update', 'reminder.create', 'reminder.update', 'backup.import'], true);
        return $this->store->update(fn (array $data): array => $this->dispatch($action, $input, $data), $checkSize);
    }

    private function dispatch(string $action, array $input, array $data): array
    {
        [$module, $operation] = explode('.', $action, 2);
        $controller = match ($module) {
            'backup' => new BackupController(),
            'category' => new CategoryController(),
            'note' => new NoteController(),
            'profile' => new ProfileController(),
            'reminder' => new ReminderController(),
            'script' => new ScriptController(),
            'task' => new TaskController(),
            default => throw new InvalidArgumentException('Acción no válida.'),
        };
        return $controller->handle($operation, $input, $data);
    }
}
