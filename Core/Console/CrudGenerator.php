<?php

// Generates an admin CRUD from an existing table
class CrudGenerator
{
    private string $entity; // blog_posts => BlogPosts
    private string $slug;   // blog_posts => blog-posts
    /** @var TableColumn[] */
    private array $columns = [];

    public function __construct(private string $table)
    {
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $table)) {
            throw new InvalidArgumentException('Give a table name, for example: php bin/jx make:crud products');
        }
        $this->entity = str_replace('_', '', ucwords($table, '_'));
        $this->slug = str_replace('_', '-', $table);
        $this->readColumns();
    }

    public function generate(): void
    {
        $files = [
            "Src/Entity/$this->entity.php" => $this->entityCode(),
            "Src/Controller/Admin/{$this->entity}Controller.php" => $this->stub('controller'),
            "Src/View/Admin/$this->entity/index.php" => $this->stub('index'),
            "Src/View/Admin/$this->entity/form.php" => $this->stub('form'),
        ];

        // Nothing is written if a file already exists: your changes are never lost
        $existing = array_filter(array_keys($files), 'file_exists');
        if (!empty($existing)) {
            throw new RuntimeException("These files already exist:\n  " . implode("\n  ", $existing));
        }

        foreach ($files as $path => $code) {
            if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
            file_put_contents($path, $code);
            echo "Created: $path\n";
        }
        echo "\nPage: /admin/$this->slug\n";
        echo "Menu: \$links['admin.$this->slug.index'] = '{$this->title()}';\n";
    }

    private function readColumns(): void
    {
        $db = (new DbManager())->db;
        $tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array($this->table, $tables, true)) {
            throw new RuntimeException("Unknown table: $this->table. Existing tables: " . implode(', ', $tables));
        }
        $links = $this->readLinks($db);
        foreach ($db->query("SHOW FULL COLUMNS FROM `$this->table`")->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $this->columns[] = new TableColumn($row, $links[$row['Field']] ?? null);
        }
        if (!in_array('id', array_column($this->columns, 'name'), true)) {
            throw new RuntimeException("The table $this->table needs an id column");
        }
    }

    // ['category_id' => ['table' => 'categories', 'label' => 'name']]
    private function readLinks(PDO $db): array
    {
        $statement = $db->prepare(
            'SELECT k.COLUMN_NAME, k.REFERENCED_TABLE_NAME, c.COLUMN_COMMENT
             FROM information_schema.KEY_COLUMN_USAGE k
             JOIN information_schema.COLUMNS c USING (TABLE_SCHEMA, TABLE_NAME, COLUMN_NAME)
             WHERE k.TABLE_SCHEMA = DATABASE() AND k.TABLE_NAME = ? AND k.REFERENCED_COLUMN_NAME = ?'
        );
        $statement->execute([$this->table, 'id']);

        $links = [];
        foreach ($statement->fetchAll(PDO::FETCH_NUM) as [$column, $table, $comment]) {
            $labels = self::labels($db, $table);
            $wanted = preg_replace('/^label:/', '', $comment); // written by make:table
            $links[$column] = ['table' => $table, 'label' => in_array($wanted, $labels, true) ? $wanted : $labels[0] ?? 'id'];
        }
        return $links;
    }

    // Short text columns of a table, which can represent a row in a list
    public static function labels(PDO $db, string $table): array
    {
        $labels = [];
        foreach ($db->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $isText = preg_match('/^(var)?char/', $row['Type']) === 1;
            if ($isText && !in_array($row['Field'], ['password', 'token'], true)) $labels[] = $row['Field'];
        }
        return $labels;
    }

    // The files already exist: shows the code to add for the new columns
    public function printCode(array $names): void
    {
        $columns = array_filter($this->columns, fn($column) => in_array($column->name, $names, true));
        $links = array_filter($columns, fn($column) => $column->isLink());
        $show = function (string $title, string $method, array $columns): void {
            $code = implode("\n", array_filter(array_map(fn($column) => rtrim($column->$method($this->table)), $columns)));
            if ($code !== '') echo "\n  $title\n\n$code\n";
        };

        echo "\nYour files were not modified. Code to add:\n";
        echo "\n===== Src/Entity/$this->entity.php =====\n";
        echo "\n  In \$fillable: '" . implode("', '", $names) . "'\n";
        $show('With the other properties:', 'property', $columns);
        $show('With the other methods:', 'accessors', $columns);

        echo "\n===== Src/Controller/Admin/{$this->entity}Controller.php =====\n";
        $show('In validate([...]):', 'rules', $columns);
        $show('In the data given to render(), in index() and handleForm():', 'optionsData', $links);

        echo "\n===== Src/View/Admin/$this->entity/index.php =====\n";
        $show('In <thead>:', 'header', array_filter($columns, fn($column) => $column->isInList()));
        $show('In <tbody>:', 'cell', array_filter($columns, fn($column) => $column->isInList()));

        echo "\n===== Src/View/Admin/$this->entity/form.php =====\n";
        $show('Before the button:', 'field', $columns);
    }

    public function hasFiles(): bool
    {
        return is_file("Src/Entity/$this->entity.php");
    }

    private function title(): string
    {
        return ucfirst(str_replace('_', ' ', $this->table));
    }

    private function stub(string $name): string
    {
        $inForm = array_filter($this->columns, fn($column) => $column->isInForm());
        $inList = array_slice(array_filter($this->columns, fn($column) => $column->isInList()), 0, 4);
        $links = array_filter($this->columns, fn($column) => $column->isLink());
        $join = fn(array $columns, string $method) => implode("\n", array_filter(array_map(fn($column) => $column->$method($this->table), $columns)));

        return strtr(file_get_contents(ROOT . "Core/Console/stubs/$name.stub"), [
            '%entity%' => $this->entity,
            '%slug%' => $this->slug,
            '%title%' => $this->title(),
            '%options%' => empty($links) ? '' : "\n" . $join($links, 'optionsData'),
            '%docs%' => empty($links) ? '' : "\n" . $join($links, 'optionsDoc'),
            '%rules%' => $join($inForm, 'rules'),
            '%fields%' => $join($inForm, 'field'),
            '%headers%' => $join($inList, 'header'),
            '%cells%' => $join($inList, 'cell'),
        ]);
    }

    private function entityCode(): string
    {
        $fillable = [];
        $properties = $methods = '';
        foreach ($this->columns as $column) {
            if ($column->isInForm()) $fillable[] = "'$column->name'";
            $properties .= $column->property();
            $methods .= $column->accessors();
        }
        return "<?php\n\nuse Core\\Entity\\Entity;\n\nclass $this->entity extends Entity\n{\n"
            . "    // Fields a form is allowed to fill\n"
            . '    protected array $fillable = [' . implode(', ', $fillable) . "];\n\n"
            . $properties . $methods . "}\n";
    }
}
