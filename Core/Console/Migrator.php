<?php

// Runs the .sql files that this database has not received yet
class Migrator
{

    private PDO $db;

    public function __construct()
    {
        $this->db = (new DbManager())->db;
        $this->db->setAttribute(PDO::ATTR_EMULATE_PREPARES, true); // allows several queries in one file
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(190) NOT NULL UNIQUE,
                executed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
    }

    public function migrate(): void
    {
        $pending = array_intersect_key($this->files(), array_flip($this->pending()));
        if (empty($pending)) {
            echo "Nothing to do, the database is up to date.\n";
            return;
        }

        foreach ($pending as $name => $path) {
            $this->run($name, $path);
            $this->db->prepare('INSERT INTO migrations (name) VALUES (?)')->execute([$name]);
            echo "Done: $name\n";
        }
    }

    /** @return string[] names of the migrations to execute */
    public function pending(): array
    {
        return array_keys(array_diff_key($this->files(), $this->executed()));
    }

    public function status(): void
    {
        $files = $this->files();
        $executed = $this->executed();

        foreach ($files as $name => $path) {
            echo str_pad($executed[$name] ?? 'PENDING', 21) . "$name\n";
        }
        foreach (array_diff_key($executed, $files) as $name => $date) {
            echo str_pad($date, 21) . "$name (file missing)\n";
        }

        $last = array_key_last($executed);
        echo "\nLast executed: " . ($last === null ? 'none' : "$last ($executed[$last])") . "\n";
        echo 'Pending: ' . count($this->pending()) . "\n";
    }

    // $table: existing table to copy into the migration (optional)
    public function create(string $name, string $table = ''): void
    {
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $name)) {
            throw new InvalidArgumentException('Give a name, for example: php jx make:migration create_products');
        }

        $this->write($name, $table === '' ? "-- Write your SQL here, every query ends with ;\n" : $this->tableSql($table));
    }

    public function write(string $name, string $sql): void
    {
        $path = ROOT . 'Src/Migrations/' . date('Y_m_d_His') . "_$name.sql";
        if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
        file_put_contents($path, $sql);
        echo "Created: $path\n";
    }

    private function run(string $name, string $path): void
    {
        $done = 0;
        try {
            $statement = $this->db->query(file_get_contents($path));
            do {
                $done++;
            } while ($statement->nextRowset()); // an error in the 2nd, 3rd... query appears here
        } catch (PDOException $error) {
            $message = "$name failed at query " . ($done + 1) . ":\n  " . $error->getMessage();
            if ($done > 0) $message .= "\n  The $done previous query(ies) were applied: remove them from the file before trying again.";
            throw new RuntimeException($message);
        }
    }

    // Core first, then each module, then the website: each one may use the tables of the previous ones
    private function files(): array
    {
        $files = $this->scan(CORE . 'Migrations');
        foreach (Modules::all() as $module) {
            $files += $this->scan(rtrim($module->path(), '/') . '/Migrations', $module->name() . '/');
        }
        return $files + $this->scan(ROOT . 'Src/Migrations');
    }

    // ['password-reset/001_create_password_resets' => '/full/path.sql'], sorted by name
    private function scan(string $folder, string $prefix = ''): array
    {
        $files = [];
        foreach (glob("$folder/*.sql") as $path) {
            $files[$prefix . basename($path, '.sql')] = $path;
        }
        ksort($files);
        return $files;
    }

    // ['2026_01_01_000001_create_users' => '2026-12-14 20:00:00'], in order of execution
    private function executed(): array
    {
        return $this->db->query('SELECT name, executed_at FROM migrations ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    private function tableSql(string $table): string
    {
        $tables = $this->db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array($table, $tables, true)) {
            throw new RuntimeException("Unknown table: $table");
        }
        $sql = $this->db->query("SHOW CREATE TABLE `$table`")->fetchColumn(1);
        // The collation depends on the server version: let each server use its own
        $sql = preg_replace(['/ AUTO_INCREMENT=\d+/', '/ COLLATE[= ]\w+/'], '', $sql);
        return preg_replace('/^CREATE TABLE/', 'CREATE TABLE IF NOT EXISTS', $sql) . ";\n";
    }
}
