<?php
require_once 'Core/Route.php';

$route = new Route();

# PUBLIC
$route->route(['name' => 'home.index', 'url' => '/', 'controller' => 'TestController', 'action' => 'index']);