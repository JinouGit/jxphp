<?php
// The code is one level above: only this folder is reachable from a browser
define('ROOT', dirname(__DIR__) . '/');
require ROOT . 'vendor/autoload.php';
App::run();
