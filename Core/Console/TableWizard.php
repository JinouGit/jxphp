<?php

// Asks for the fields of a new table, or of an existing one, then writes the migration
class TableWizard
{
    private const TYPES = [
        'Short text', 'Long text', 'Email', 'Whole number', 'Decimal number',
        'Yes / No', 'List of choices', 'Date', 'Date and time', 'Link to another table',
    ];
    private const HIDDEN_TABLES = ['migrations', 'login_attempts'];

    /** @var string[] column name => SQL */
    private array $columns = [];
    /** @var string[] foreign keys */
    private array $links = [];
    private array $existing = ['id', 'created_at'];
    private bool $hasRows = false;
    private PDO $db;

    public function __construct(private string $table, private bool $isNew = true)
    {
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $table)) {
            throw new InvalidArgumentException('Give a table name in lowercase, for example: php bin/jx make:table products');
        }
        $this->db = (new DbManager())->db;
        $exists = in_array($table, $this->db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN), true);
        if (!$isNew) {
            if (!$exists) throw new RuntimeException("Unknown table: $table");
            $this->existing = $this->db->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
            $this->hasRows = $this->db->query("SELECT 1 FROM `$table` LIMIT 1")->fetchColumn() !== false;
            return;
        }
        if ($exists) {
            throw new RuntimeException("The table $table already exists. To add fields: php bin/jx make:field $table");
        }
        $entity = str_replace('_', '', ucwords($table, '_'));
        if (class_exists($entity) || $this->isReserved($entity)) {
            throw new RuntimeException("The name $entity is already used by PHP or Jxphp, choose another table name");
        }
    }

    public function run(): void
    {
        echo $this->isNew
            ? "New table: $this->table (id and created_at are added automatically)\n"
            : "New fields for the table $this->table\n";

        while (($name = $this->askName()) !== '') {
            $this->columns[$name] = $this->askColumn($name);
            echo "  -> $name {$this->columns[$name]}\n";
        }
        if (empty($this->columns)) {
            echo "No field, nothing was created.\n";
            return;
        }

        $sql = $this->sql();
        echo "\n$sql\n";
        if (!$this->confirm('Create this migration?')) {
            echo "Cancelled, nothing was created.\n";
            return;
        }

        $migrator = new Migrator();
        $names = array_keys($this->columns);
        $migrator->write($this->isNew ? "create_$this->table" : 'add_' . implode('_', array_slice($names, 0, 3)) . "_to_$this->table", $sql);

        echo "\nWaiting to be executed:\n  " . implode("\n  ", $migrator->pending()) . "\n";
        if (!$this->confirm('Run now?')) {
            echo "Later: php bin/jx migrate\n";
            return;
        }
        $migrator->migrate();

        $generator = new CrudGenerator($this->table);
        if ($generator->hasFiles()) {
            $generator->printCode($names);
        } elseif ($this->confirm("\nGenerate the admin pages?")) {
            $generator->generate();
        }
    }

    // ---------- Questions ----------

    private function askName(): string
    {
        while (true) {
            $name = $this->ask("\nField name (empty to finish)");
            if ($name === '') return '';

            if (!preg_match('/^[a-z][a-z0-9_]*$/', $name)) {
                echo "  Lowercase letters, numbers and _ only, for example: release_date\n";
            } elseif (isset($this->columns[$name]) || in_array($name, $this->existing, true)) {
                echo "  This field already exists\n";
            } elseif (TableColumn::isForbidden($name)) {
                echo "  This name is used by Jxphp, choose another one\n";
            } else {
                return $name;
            }
        }
    }

    private function askColumn(string $name): string
    {
        $type = $this->askItem('Type', self::TYPES);
        if ($type === 'Link to another table') return $this->askLink($name);

        $sqlType = match ($type) {
            'Short text' => 'VARCHAR(' . $this->askInt('Maximum length', 150, 1, 500) . ')',
            'Long text' => 'TEXT',
            'Email' => 'VARCHAR(190)',
            'Whole number' => $this->confirm('Allow negative numbers?', false) ? 'INT' : 'INT UNSIGNED',
            'Decimal number' => $this->askDecimal(),
            'Yes / No' => 'TINYINT(1)',
            'List of choices' => $this->askChoices(),
            'Date' => 'DATE',
            'Date and time' => 'DATETIME',
        };

        // These two always have a value
        if ($type === 'Yes / No') {
            return "$sqlType NOT NULL DEFAULT " . ($this->confirm('Yes by default?', false) ? 1 : 0);
        }
        if ($type === 'List of choices') {
            return "$sqlType NOT NULL DEFAULT " . strtok(substr($sqlType, 5), ',)');
        }

        // The rows already in the table have no value for a new date
        $isDate = in_array($type, ['Date', 'Date and time'], true);
        $sql = $sqlType . ($this->askRequired(!$isDate || !$this->hasRows) ? ' NOT NULL' : ' NULL');
        $canBeUnique = in_array($type, ['Short text', 'Email', 'Whole number'], true);
        if ($canBeUnique && $this->confirm('Unique (no duplicates)?', false)) $sql .= ' UNIQUE';
        return $sql . ($type === 'Email' ? " COMMENT 'email'" : ''); // read by make:crud
    }

    private function askRequired(bool $isPossible): bool
    {
        if ($isPossible) return $this->confirm('Required?');
        echo "  Optional: the rows already in $this->table have no value for it\n";
        return false;
    }

    private function askLink(string $name): string
    {
        $tables = [];
        foreach ($this->db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
            $hasId = $this->db->query("SHOW COLUMNS FROM `$table` LIKE 'id'")->fetch() !== false;
            if ($hasId && !in_array($table, self::HIDDEN_TABLES, true)) $tables[] = $table;
        }
        if (empty($tables)) throw new RuntimeException('There is no other table yet, create it first');
        $table = $this->askItem('Table', $tables);

        $labels = CrudGenerator::labels($this->db, $table);
        $label = count($labels) > 1 ? $this->askItem('Field to show in the list', $labels) : $labels[0] ?? 'id';

        $isRequired = $this->askRequired(!$this->hasRows);
        $onDelete = $isRequired ? 'RESTRICT' : 'SET NULL';
        $this->links[$name] = "FOREIGN KEY (`$name`) REFERENCES `$table` (`id`) ON DELETE $onDelete";

        // Both columns must have exactly the same type
        $type = $this->db->query("SHOW COLUMNS FROM `$table` LIKE 'id'")->fetch(PDO::FETCH_ASSOC)['Type'];
        return strtoupper($type) . ($isRequired ? ' NOT NULL' : ' NULL') . " COMMENT 'label:$label'";
    }

    private function askItem(string $question, array $items): string
    {
        foreach ($items as $i => $item) {
            echo '  ' . ($i + 1) . ". $item\n";
        }
        return $items[$this->askInt($question, 1, 1, count($items)) - 1];
    }

    private function askDecimal(): string
    {
        $before = $this->askInt('Digits before the decimal point', 6, 1, 20);
        $after = $this->askInt('Digits after the decimal point', 2, 1, 6);
        $unsigned = $this->confirm('Allow negative numbers?', false) ? '' : ' UNSIGNED';
        return 'DECIMAL(' . ($before + $after) . ",$after)$unsigned";
    }

    private function askChoices(): string
    {
        while (true) {
            $answer = $this->ask('Choices separated by commas (the first one is the default)');
            $choices = array_unique(array_filter(array_map('trim', explode(',', $answer)), fn($choice) => $choice !== ''));
            if (count($choices) >= 2 && !preg_match("/['\"()\\\;]/", $answer)) {
                return "ENUM('" . implode("','", $choices) . "')";
            }
            echo "  At least 2 choices, without quotes or parentheses, for example: draft, published\n";
        }
    }

    private function askInt(string $question, int $default, int $min, int $max): int
    {
        while (true) {
            $answer = $this->ask("$question [$default]");
            if ($answer === '') return $default;
            if (ctype_digit($answer) && $answer >= $min && $answer <= $max) return (int) $answer;
            echo "  A number between $min and $max\n";
        }
    }

    private function confirm(string $question, bool $default = true): bool
    {
        while (true) {
            $answer = strtolower($this->ask($question . ($default ? ' [Y/n]' : ' [y/N]')));
            if ($answer === '') return $default;
            if (in_array($answer, ['y', 'yes', 'o', 'oui'], true)) return true;
            if (in_array($answer, ['n', 'no', 'non'], true)) return false;
            echo "  Answer y or n\n";
        }
    }

    private function ask(string $question): string
    {
        $answer = readline("$question: ");
        if ($answer === false) {
            throw new RuntimeException('Interrupted'); // Ctrl+D
        }
        return trim($answer);
    }

    // ---------- Result ----------

    private function sql(): string
    {
        if (!$this->isNew) {
            $lines = [];
            foreach ($this->columns as $name => $definition) {
                $lines[] = "ADD `$name` $definition";
            }
            foreach ($this->links as $link) {
                $lines[] = "ADD $link";
            }
            return "ALTER TABLE `$this->table`\n    " . implode(",\n    ", $lines) . ";\n";
        }

        $lines = ['id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'];
        foreach ($this->columns as $name => $definition) {
            $lines[] = "`$name` $definition";
        }
        $lines[] = 'created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP';
        $lines = array_merge($lines, array_values($this->links));
        return "CREATE TABLE `$this->table` (\n    " . implode(",\n    ", $lines) . "\n);\n";
    }

    private function isReserved(string $class): bool
    {
        $types = ['int', 'float', 'bool', 'string', 'true', 'false', 'null', 'void', 'iterable', 'object', 'mixed', 'never', 'self', 'parent'];
        $isKeyword = token_get_all("<?php $class")[1][0] !== T_STRING; // class, list, public...
        return $isKeyword || in_array(strtolower($class), $types, true);
    }
}
