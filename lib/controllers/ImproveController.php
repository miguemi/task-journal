<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/ImproveService.php';

final class ImproveController
{
    public function __construct(private readonly ImproveService $service)
    {
    }

    public function handle(): void
    {
        $this->service->handle()->send();
    }
}
