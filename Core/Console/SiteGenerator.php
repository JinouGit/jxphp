<?php

// Creates a new website, and prepares it after its installation
class SiteGenerator
{
    // The model of a new website (its own repository)
    public const SKELETON = 'git@github.com:JinouGit/jxphp-skeleton.git';

    // php jx new my-website: same as the composer create-project command
    public static function create(string $name): void
    {
        if (!preg_match('/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/', $name) || strlen($name) > 60) {
            throw new InvalidArgumentException('Give a name in lowercase, for example: php jx new my-website');
        }
        $path = dirname(ROOT) . "/$name";
        if (file_exists($path)) {
            throw new RuntimeException("The folder $path already exists");
        }

        $repository = json_encode(['type' => 'git', 'url' => self::SKELETON], JSON_UNESCAPED_SLASHES);
        passthru('composer create-project jinougit/jxphp-skeleton ' . escapeshellarg($path) . ' --repository=' . escapeshellarg($repository), $code);
        if ($code !== 0) {
            throw new RuntimeException('The website could not be created, see the message above');
        }
    }

    // php jx setup: run by Composer once the website is downloaded
    public static function setup(): void
    {
        if (is_file(ROOT . '.env')) {
            echo "Already set up: .env exists.\n";
            return;
        }

        $folder = basename(ROOT);
        $database = substr(preg_replace('/[^a-z0-9_]/', '_', strtolower($folder)), 0, 64);
        $password = bin2hex(random_bytes(16));
        $values = [
            '%title%' => ucfirst(str_replace(['-', '_'], ' ', $folder)),
            '%database%' => $database,
            '%password%' => $password,
            '%key%' => bin2hex(random_bytes(32)),
        ];
        foreach (['env' => '.env', 'app' => 'Config/app.php'] as $stub => $file) {
            file_put_contents(ROOT . $file, strtr(file_get_contents(CORE . "Console/stubs/site/$stub.stub"), $values));
        }
        chmod(ROOT . '.env', 0600); // it contains the database password
        foreach (['var/cache', 'var/log'] as $path) {
            if (!is_dir(ROOT . $path)) mkdir(ROOT . $path, 0775, true);
        }

        // The website is no longer the skeleton
        $composer = json_decode(file_get_contents(ROOT . 'composer.json'), true);
        $composer['name'] = "local/$database";
        unset($composer['description'], $composer['scripts']);
        file_put_contents(ROOT . 'composer.json', json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");

        $root = rtrim(ROOT, '/');
        echo <<<TEXT

            Website ready: $root

            1. Create its database, in "sudo mariadb":

            CREATE DATABASE $database CHARACTER SET utf8mb4;
            CREATE USER '$database'@'localhost' IDENTIFIED BY '$password';
            GRANT ALL ON $database.* TO '$database'@'localhost';

            2. Then, in the website folder:

            php jx migrate
            php jx make:admin
            ./start.sh

            TEXT;
    }
}
