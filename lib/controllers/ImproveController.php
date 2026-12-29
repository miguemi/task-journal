<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/ApiException.php';
require_once dirname(__DIR__) . '/JsonResponse.php';
require_once dirname(__DIR__) . '/services/ImproveService.php';

final class ImproveController
{
    public function __construct(private readonly ImproveService $service)
    {
    }

    public function handle(): void
    {
        session_start();
        JsonResponse::headers();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Allow: POST');
            JsonResponse::send(['error' => 'Método no permitido.'], 405);
            return;
        }
        if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            JsonResponse::send(['error' => 'La sesión expiró. Recarga la página antes de continuar.'], 403);
            return;
        }

        try {
            $source = $this->service->source($this->readInput());
            $config = $this->service->configuration();
            if (time() - ($_SESSION['aiLastRequest'] ?? 0) < 5) {
                header('Retry-After: 5');
                throw new ApiException('Espera unos segundos antes de generar otra propuesta.', 429);
            }
            $_SESSION['aiLastRequest'] = time();
            session_write_close();

            $suggestion = $this->service->suggest($source, $config['key'], $config['model']);
            JsonResponse::send(['suggestion' => $suggestion]);
        } catch (ApiException $exception) {
            JsonResponse::send(['error' => $exception->getMessage()], $exception->getCode());
        } catch (InvalidArgumentException $exception) {
            JsonResponse::send(['error' => $exception->getMessage()], 422);
        } catch (Throwable) {
            JsonResponse::send(['error' => 'No se pudo preparar la propuesta. Revisa la configuración de DeepSeek e intenta nuevamente.'], 502);
        }
    }

    private function readInput(): array
    {
        if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 32768) {
            throw new ApiException('El texto es demasiado grande.', 413);
        }
        $raw = file_get_contents('php://input', false, null, 0, 32769);
        if ($raw === false || strlen($raw) > 32768) {
            throw new ApiException('El texto es demasiado grande.', 413);
        }
        try {
            $input = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ApiException('La solicitud no contiene un JSON válido.', 422);
        }
        if (!is_array($input)) {
            throw new InvalidArgumentException('La solicitud no es válida.');
        }
        return $input;
    }
}
