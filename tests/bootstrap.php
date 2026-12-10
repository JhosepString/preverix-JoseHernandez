<?php
declare(strict_types=1);

define('APP_DIR', dirname(__DIR__) . '/app');
require APP_DIR . '/models/Database.php';
require APP_DIR . '/models/ExtraccionModel.php';
require APP_DIR . '/services/Texto.php';
require APP_DIR . '/services/VigenciaService.php';
require APP_DIR . '/services/SchemaValidator.php';
require APP_DIR . '/services/VerificadorService.php';
require APP_DIR . '/services/AuditorService.php';
require APP_DIR . '/services/PlanValidator.php';
require APP_DIR . '/views/helpers.php';
