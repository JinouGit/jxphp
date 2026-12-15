<?php

// Starts the website: called by public/index.php
class App
{
    public static function run(): void
    {
        chdir(ROOT);
        date_default_timezone_set(config('app')['timezone'] ?? 'Europe/Paris');
        ErrorHandler::register();

        session_start([
            'cookie_httponly' => true,  // JavaScript cannot read the cookie
            'cookie_samesite' => 'Lax', // not sent by forms of other websites
            'cookie_secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off', // HTTPS only, when available
            'use_strict_mode' => true,  // refuses a session id invented by the visitor
        ]);

        define('WEBROOT', str_replace('index.php', '', $_SERVER['SCRIPT_NAME']));
        define('STYLE_DIR', ROOT . 'public/css/');
        define('LAYOUT', 'Src/View/Layout/');

        $route = new Route();
        require ROOT . 'Config/routes.php';
        echo $route->dispatch(explode('?', $_SERVER['REQUEST_URI'])[0]);
    }
}