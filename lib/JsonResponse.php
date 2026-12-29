<?php
declare(strict_types=1);

final class JsonResponse
{
    private readonly string $body;

    public function __construct(
        array $data,
        private readonly int $status = 200,
        private readonly array $headers = [],
    ) {
        $this->body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public function send(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        foreach ($this->headers as $header) {
            header($header);
        }
        http_response_code($this->status);
        echo $this->body;
    }
}
