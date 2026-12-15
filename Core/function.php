<?php
// Folder of the framework, wherever Composer installed it
define('CORE', __DIR__ . '/');

// Classes of the website (the Core is loaded by Composer)
spl_autoload_register(function (string $class) {
    foreach (['Entity', 'Validation', 'Components', 'Model'] as $folder) {
        $file = ROOT . "Src/$folder/$class.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

function dd($var, $die=true)
{
    $trace = debug_backtrace();
    echo '<pre style="padding:10px; background-color:#000; color:#fff">';
    if (isset($trace[0])) {
        $caller = $trace[0];
        echo "{$caller['file']} line {$caller['line']}\n";
    }
    echo nl2br(htmlspecialchars(print_r($var, true)), false);
    echo '</pre>';
    if($die) die();
}

function env($key=''){
    $env = parse_ini_file(ROOT . '.env');
    if($key != ''){
        return $env[$key];
    }
    return $env;
}

function config(string $name): array
{
    static $files = [];
    return $files[$name] ??= is_file(ROOT . "Config/$name.php") ? require ROOT . "Config/$name.php" : [];
}

function getUserIpAddr() {
    return $_SERVER['REMOTE_ADDR'];
}

function e($value): string
{
    $value = htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return str_replace(['{', '}'], ['&#123;', '&#125;'], $value);
}