<?php

// Only this folder is reachable from a browser, the code stays one level above
define('ROOT', dirname(__DIR__) . '/');
chdir(ROOT);

date_default_timezone_set('Europe/Paris');

require_once 'Core/function.php';
require_once 'Core/ErrorHandler.php';
ErrorHandler::register();

session_start([
    'cookie_httponly' => true,  // JavaScript cannot read the cookie
    'cookie_samesite' => 'Lax', // not sent by forms of other websites
    'cookie_secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off', // HTTPS only, when available
    'use_strict_mode' => true,  // refuses a session id invented by the visitor
]);

require_once 'vendor/autoload.php';
require_once 'Core/Interfaces/RequestInterface.php';
require_once 'Core/Request.php';
require_once 'Core/Query.php';
require_once 'Core/HttpRequest.php';
require_once 'Config/routes.php';
require_once 'autoload.php';
require_once 'Core/Cache.php';
require_once 'Core/Components/Component.php';
require_once 'Core/Components/FormComponent.php';
require_once 'Core/Controller.php';
require_once 'Core/Entity.php';
require_once 'Core/Model.php';
require_once 'Core/ErrorController.php';
require_once 'Core/DbManager.php';

define('WEBROOT', str_replace('index.php', '', $_SERVER['SCRIPT_NAME']));
define('STYLE_DIR', ROOT . 'public/css/');
define('LAYOUT', 'Src/View/Layout/');

$routeParams = explode('?', $_SERVER['REQUEST_URI']);
$content = $route->dispatch($routeParams[0]);

?>

<?= $content ?>
