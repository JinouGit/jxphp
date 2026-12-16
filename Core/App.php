<?php

class App
{
    public static function run(): void
    {
        chdir(ROOT);
        date_default_timezone_set(config('app')['timezone'] ?? 'Europe/Paris');
        ErrorHandler::register();

        Session::start();

        define('WEBROOT', str_replace('index.php', '', $_SERVER['SCRIPT_NAME']));
        define('STYLE_DIR', ROOT . 'public/css/');
        define('LAYOUT', 'Src/View/Layout/');

        $route = new Route();
        require ROOT . 'Config/routes.php';
        foreach (Modules::all() as $module) {
            $route->loadModule($module);
        }
        echo $route->dispatch(explode('?', $_SERVER['REQUEST_URI'])[0]);
    }
}
