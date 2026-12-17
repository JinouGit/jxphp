<?php

// The jx commands
class Console
{
    private const HELP = <<<TEXT
        Usage: php jx <command>

          new <name>                         Creates a new website next to this one
          make:module <name>                 Creates a new module next to this website
          key                                Creates a secret key for APP_KEY in .env
          setup                              Prepares a new website (run by Composer)
          make:admin                         Creates an administrator account
          make:table <table>                 Asks for the fields, then creates the table
          make:field <table>                 Adds fields to an existing table
          make:crud <table>                  Creates the entity, the admin controller and the views
          make:migration <name> [<table>]    Creates a migration, empty or copied from an existing table
          migrate                            Runs the new migrations
          migrate:status                     Shows which migrations were executed

        TEXT;

    public static function run(array $argv): int
    {
        if (PHP_SAPI !== 'cli') return 1;

        chdir(ROOT);
        date_default_timezone_set(config('app')['timezone'] ?? 'Europe/Paris');
        [$command, $first, $second] = array_pad(array_slice($argv, 1), 3, '');

        try {
            match ($command) {
                'new' => SiteGenerator::create($first),
                'make:module' => (new ModuleGenerator($first))->generate(),
                'setup' => SiteGenerator::setup(),
                'key' => print('APP_KEY="' . bin2hex(random_bytes(32)) . "\"\n"),
                'make:admin' => self::makeAdmin(),
                'make:table' => (new TableWizard($first))->run(),
                'make:field' => (new TableWizard($first, false))->run(),
                'make:crud' => (new CrudGenerator($first))->generate(),
                'make:migration' => (new Migrator())->create($first, $second),
                'migrate' => (new Migrator())->migrate(),
                'migrate:status' => (new Migrator())->status(),
                default => print(self::HELP),
            };
            return 0;
        } catch (Throwable $error) {
            fwrite(STDERR, 'Error: ' . $error->getMessage() . "\n");
            return 1;
        }
    }

    private static function makeAdmin(): void
    {
        $username = trim((string) readline('Username: '));
        $email = trim((string) readline('Email: '));
        $password = (string) readline('Password (12 characters minimum): ');

        if ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 12) {
            throw new InvalidArgumentException('Invalid username, email or password.');
        }

        (new DbManager())->db
            ->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)')
            ->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), 'admin']);

        echo "Admin created.\n";
    }
}
