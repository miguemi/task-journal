<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/controllers/ApiController.php';

(new ApiController(new ReportJsonStore(dirname(__DIR__) . '/storage')))->handle();
