<?php

// Creates a new website next to this one, with its own copy of the Core
class SiteGenerator
{
    // Copied as they are. Articles, products... of this project are never copied
    private const COPIED = [
        'Core', 'bin', 'vendor', 'public', 'autoload.php', 'start.sh', '.htaccess',
        'composer.json', 'composer.lock', 'composer.phar', 'Config/roles.php',
        'Src/.htaccess', 'Src/Entity/Users.php',
        'Src/Controller/UsersController.php', 'Src/Controller/Admin/UsersController.php',
        'Src/View/Users', 'Src/View/Admin/Users', 'Src/View/Error',
    ];

    // Written from Core/Console/stubs/site
    private const GENERATED = [
        'env' => '.env',
        'app' => 'Config/app.php',
        'routes' => 'Config/routes.php',
        'home_controller' => 'Src/Controller/HomeController.php',
        'home_view' => 'Src/View/Home/index.php',
        'base' => 'Src/View/Layout/base.php',
        'menu' => 'Src/View/Layout/includes/menu.php',
    ];

    private string $path;
    private string $database; // mon-site => mon_site

    public function __construct(private string $name)
    {
        if (!preg_match('/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/', $name) || strlen($name) > 60) {
            throw new InvalidArgumentException('Give a name in lowercase, for example: php bin/jx new my-website');
        }
        $this->path = dirname(ROOT) . "/$name";
        $this->database = str_replace('-', '_', $name);
        if (file_exists($this->path)) {
            throw new RuntimeException("The folder $this->path already exists");
        }
        $missing = array_filter(self::COPIED, fn($file) => !file_exists(ROOT . $file));
        if (!empty($missing)) {
            throw new RuntimeException("Missing files:\n  " . implode("\n  ", $missing));
        }
    }

    public function generate(): void
    {
        foreach (self::COPIED as $file) {
            $this->copy(ROOT . $file, "$this->path/$file");
        }
        foreach (['Src/Migrations', 'Src/Model', 'Src/Components', 'Src/Validation', 'var/cache', 'var/log'] as $folder) {
            $this->makeFolder("$this->path/$folder");
        }

        $password = bin2hex(random_bytes(16));
        $values = [
            '%title%' => ucfirst(str_replace('-', ' ', $this->name)),
            '%database%' => $this->database,
            '%password%' => $password,
        ];
        foreach (self::GENERATED as $stub => $file) {
            $this->makeFolder(dirname("$this->path/$file"));
            file_put_contents("$this->path/$file", strtr(file_get_contents(ROOT . "Core/Console/stubs/site/$stub.stub"), $values));
        }
        chmod("$this->path/.env", 0600); // it contains the database password

        echo <<<TEXT
            Website created: $this->path (Core {$this->version()})

            1. Create its database, in "sudo mariadb":

            CREATE DATABASE $this->database CHARACTER SET utf8mb4;
            CREATE USER '$this->database'@'localhost' IDENTIFIED BY '$password';
            GRANT ALL ON $this->database.* TO '$this->database'@'localhost';

            2. Then, in a terminal:

            cd $this->path
            php bin/jx migrate
            php bin/create-admin.php
            ./start.sh

            TEXT;
    }

    private function version(): string
    {
        return trim(file_get_contents(ROOT . 'Core/VERSION'));
    }

    private function copy(string $from, string $to): void
    {
        if (is_dir($from)) {
            $this->makeFolder($to);
            foreach (array_diff(scandir($from), ['.', '..']) as $file) {
                $this->copy("$from/$file", "$to/$file");
            }
            return;
        }
        $this->makeFolder(dirname($to));
        if (!copy($from, $to)) throw new RuntimeException("Cannot copy $from");
        chmod($to, fileperms($from) & 0777); // start.sh and jx stay executable
    }

    private function makeFolder(string $path): void
    {
        if (!is_dir($path) && !mkdir($path, 0775, true)) {
            throw new RuntimeException("Cannot create $path");
        }
    }
}
