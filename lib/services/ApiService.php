<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/ApiException.php';
require_once dirname(__DIR__) . '/JsonResponse.php';
require_once dirname(__DIR__) . '/ReportJsonStore.php';
require_once __DIR__ . '/CategoryService.php';
require_once __DIR__ . '/NoteService.php';
require_once __DIR__ . '/ReminderService.php';
require_once __DIR__ . '/ScriptService.php';

final class ApiService
{
    /** @param array<string, callable> $routes */
    public function __construct(
        private readonly ReportJsonStore $store,
        private readonly array $routes,
    ) {
    }

    public function handle(): JsonResponse
    {
        session_start();

        $method = $_SERVER['REQUEST_METHOD'];
        if (!in_array($method, ['GET', 'POST'], true)) {
            return new JsonResponse(['error' => 'Método no permitido.'], 405, ['Allow: GET, POST']);
        }
        if ($method === 'POST' && (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
            return new JsonResponse(['error' => 'La sesión expiró. Recarga la página antes de guardar.'], 403);
        }
        session_write_close();

        try {
            $data = $method === 'GET' ? $this->normalize($this->store->read()) : $this->update();
            return new JsonResponse($data);
        } catch (ApiException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], $exception->getCode());
        } catch (InvalidArgumentException | JsonException $exception) {
            return new JsonResponse(['error' => 'Datos no válidos: ' . $exception->getMessage()], 422);
        } catch (Throwable $exception) {
            error_log('Bitácora: ' . $exception->getMessage());
            return new JsonResponse(['error' => 'No se pudo leer o guardar el JSON. Revisa el archivo y los permisos de storage/.'], 500);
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
        return $this->store->update(
            fn (mixed $data): array => $this->dispatch($action, $input, $this->normalize($data)),
            $checkSize,
        );
    }

    private function dispatch(string $action, array $input, array $data): array
    {
        [$module, $operation] = explode('.', $action, 2);
        $handler = $this->routes[$module] ?? throw new InvalidArgumentException('Acción no válida.');
        $data = $handler($operation, $input, $data);
        $data['updatedAt'] = gmdate('c');
        return $data;
    }

    private function normalize(mixed $data): array
    {
        if (!is_array($data) || !isset($data['profile'], $data['tasks'])) {
            throw new RuntimeException('El archivo de datos no tiene el formato esperado.');
        }
        $data['categories'] = CategoryService::validateList($data['categories'] ?? CategoryService::defaults());
        $data['scripts'] = ScriptService::validateList($data['scripts'] ?? []);
        $data['notes'] = NoteService::validateList($data['notes'] ?? []);
        $data['reminders'] = ReminderService::validateList($data['reminders'] ?? []);
        return $data;
    }
}
