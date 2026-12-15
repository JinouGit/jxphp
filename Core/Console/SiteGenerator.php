<?php

// Creates a new website next to the current folder, from the skeleton of the package
class SiteGenerator
{
    private string $path;
    private string $database; // my-website => my_website

    public function __construct(private string $name)
    {
        if (!preg_match('/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/', $name) || strlen($name) > 60) {
            throw new InvalidArgumentException('Give a name in lowercase, for example: php jx new my-website');
        }
        $this->path = dirname(ROOT) . "/$name";
        $this->database = str_replace('-', '_', $name);
        if (file_exists($this->path)) {
            throw new RuntimeException("The folder $this->path already exists");
        }
    }

    public function generate(): void
    {
        $this->copy(CORE . '../skeleton', $this->path);
        foreach (['var/cache', 'var/log'] as $folder) {
            mkdir("$this->path/$folder", 0775, true);
        }

        $password = bin2hex(random_bytes(16));
        $values = [
            '%name%' => $this->name,
            '%title%' => ucfirst(str_replace('-', ' ', $this->name)),
            '%database%' => $this->database,
            '%password%' => $password,
            '%repository%' => $this->repository(),
            '%version%' => implode('.', array_slice(explode('.', trim(file_get_contents(CORE . 'VERSION'))), 0, 2)),
        ];
        foreach (['env' => '.env', 'app' => 'Config/app.php', 'composer' => 'composer.json'] as $stub => $file) {
            file_put_contents("$this->path/$file", strtr(file_get_contents(CORE . "Console/stubs/site/$stub.stub"), $values));
        }
        chmod("$this->path/.env", 0600); // it contains the database password

        echo <<<TEXT
            Website created: $this->path

            1. Install the framework:

            cd $this->path
            composer install

            2. Create its database, in "sudo mariadb":

            CREATE DATABASE $this->database CHARACTER SET utf8mb4;
            CREATE USER '$this->database'@'localhost' IDENTIFIED BY '$password';
            GRANT ALL ON $this->database.* TO '$this->database'@'localhost';

            3. Then:

            php jx migrate
            php jx make:admin
            ./start.sh

            TEXT;
    }

    // The Git address of this package, read in its repository
    private function repository(): string
    {
        $url = trim((string) shell_exec('git -C ' . escapeshellarg(CORE . '..') . ' remote get-url origin 2>/dev/null'));
        return $url !== '' ? $url : 'git@github.com:JinouGit/jxphp.git';
    }

    private function copy(string $from, string $to): void
    {
        if (is_dir($from)) {
            if (!is_dir($to)) mkdir($to, 0775, true);
            foreach (array_diff(scandir($from), ['.', '..']) as $file) {
                $this->copy("$from/$file", "$to/$file");
            }
            return;
        }
        if (!copy($from, $to)) throw new RuntimeException("Cannot copy $from");
        chmod($to, fileperms($from) & 0777); // jx and start.sh stay executable
    }
}
