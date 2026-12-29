<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/controllers/ApiController.php';
require_once dirname(__DIR__) . '/lib/controllers/BackupController.php';
require_once dirname(__DIR__) . '/lib/controllers/CategoryController.php';
require_once dirname(__DIR__) . '/lib/controllers/NoteController.php';
require_once dirname(__DIR__) . '/lib/controllers/ProfileController.php';
require_once dirname(__DIR__) . '/lib/controllers/ReminderController.php';
require_once dirname(__DIR__) . '/lib/controllers/ScriptController.php';
require_once dirname(__DIR__) . '/lib/controllers/TaskController.php';

$routes = [
    'backup' => (new BackupController())->handle(...),
    'category' => (new CategoryController())->handle(...),
    'note' => (new NoteController())->handle(...),
    'profile' => (new ProfileController())->handle(...),
    'reminder' => (new ReminderController())->handle(...),
    'script' => (new ScriptController())->handle(...),
    'task' => (new TaskController())->handle(...),
];

$service = new ApiService(new ReportJsonStore(dirname(__DIR__) . '/storage'), $routes);
(new ApiController($service))->handle();
