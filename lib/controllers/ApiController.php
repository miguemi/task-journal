<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/ApiService.php';

final class ApiController
{
    public function __construct(private readonly ApiService $service)
    {
    }

    public function handle(): void
    {
        $this->service->handle()->send();
    }
}
