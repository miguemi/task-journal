<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/controllers/ImproveController.php';

(new ImproveController(new ImproveService(dirname(__DIR__) . '/config/ai.local.php')))->handle();
