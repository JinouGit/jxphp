<?php

// One column of a table, and the code it produces
class TableColumn
{
    private const INT_BITS = ['tinyint' => 8, 'smallint' => 16, 'mediumint' => 24, 'int' => 32, 'bigint' => 64];

    public readonly string $name;
    private string $type;      // varchar
    private string $size;      // 150
    private bool $unsigned;
    private bool $nullable;
    private bool $unique;
    private ?string $default;
    private bool $isEmail;
    private bool $automatic;   // filled by the database

    // $link: ['table' => 'categories', 'label' => 'name'] when the column points to another table
    public function __construct(array $row, private ?array $link = null)
    {
        if (!preg_match('/^[a-z][a-z0-9_]*$/i', $row['Field'])) {
            throw new RuntimeException("Unsupported column name: {$row['Field']}");
        }
        if (self::isForbidden($row['Field'])) {
            throw new RuntimeException("The column name {$row['Field']} is used by Jxphp, rename it");
        }
        preg_match('/^(\w+)(?:\((.*)\))?/', $row['Type'], $parts);
        $this->name = $row['Field'];
        $this->type = $parts[1];
        $this->size = $parts[2] ?? '';
        $this->unsigned = str_contains($row['Type'], 'unsigned');
        $this->nullable = $row['Null'] === 'YES';
        $this->unique = $row['Key'] === 'UNI';
        $this->isEmail = ($row['Comment'] ?? '') === 'email' || str_contains($row['Field'], 'email');
        $this->automatic = $row['Extra'] !== '' || str_contains(strtolower($row['Default'] ?? ''), 'current_timestamp');
        $this->default = $row['Default'] === 'NULL' ? null : $row['Default'];
    }

    // 'data' would create setData(), which already exists in Entity
    public static function isForbidden(string $name): bool
    {
        $method = str_replace('_', '', ucwords($name, '_'));
        return $name === 'fillable'
            || method_exists(Core\Entity\Entity::class, "get$method")
            || method_exists(Core\Entity\Entity::class, "set$method");
    }

    // link, bool, int, float, date, datetime, enum, text, string or other (not editable)
    private function kind(): string
    {
        return match (true) {
            $this->link !== null => 'link',
            $this->type === 'tinyint' && $this->size === '1' => 'bool',
            isset(self::INT_BITS[$this->type]) => 'int',
            in_array($this->type, ['decimal', 'float', 'double']) => 'float',
            $this->type === 'date' => 'date',
            in_array($this->type, ['datetime', 'timestamp']) => 'datetime',
            $this->type === 'enum' => 'enum',
            in_array($this->type, ['tinytext', 'text', 'mediumtext', 'longtext']) => 'text',
            in_array($this->type, ['char', 'varchar']) => 'string',
            default => 'other',
        };
    }

    public function isInForm(): bool
    {
        return !$this->automatic && !in_array($this->name, ['id', 'password', 'token']) && $this->kind() !== 'other';
    }

    public function isInList(): bool
    {
        return !in_array($this->name, ['id', 'password', 'token']) && !in_array($this->kind(), ['text', 'other']);
    }

    // ---------- Entity ----------

    private function phpType(): string
    {
        return match ($this->kind()) {
            'link', 'bool', 'int' => 'int',
            'float' => 'float',
            'date', 'datetime' => 'DateTime',
            default => 'string',
        };
    }

    // An id, a link or a date has no value before the insertion
    private function canBeNull(): bool
    {
        return $this->nullable || $this->name === 'id' || $this->link !== null || $this->phpType() === 'DateTime';
    }

    public function property(): string
    {
        $type = $this->phpType();
        $default = match (true) {
            $this->canBeNull() => 'null',
            $type === 'int' => (string) (int) $this->default,
            $type === 'float' => var_export((float) $this->default, true),
            default => var_export($this->default ?? '', true),
        };
        return '    private ' . ($this->canBeNull() ? '?' : '') . "$type \$$this->name = $default;\n";
    }

    public function accessors(): string
    {
        $type = ($this->canBeNull() ? '?' : '') . $this->phpType();
        return "\n    public function get{$this->method()}(): $type\n    {\n        return \$this->$this->name;\n    }\n"
            . "\n    public function set{$this->method()}($type \$$this->name): self\n    {\n        \$this->$this->name = \$$this->name;\n        return \$this;\n    }\n";
    }

    private function method(): string
    {
        return str_replace('_', '', ucwords($this->name, '_'));
    }

    // ---------- Validation ----------

    public function rules(string $table): string
    {
        $rules = $this->isRequired() ? ["'notEmpty'"] : [];
        $rules[] = match ($this->kind()) {
            'link' => "new ExistsRule('{$this->link['table']}')",
            'bool' => "'in:0,1'",
            'int' => "'int:" . implode(',', $this->intLimits()) . "'",
            'float' => "'number" . $this->floatLimits() . "'",
            'date' => "'date'",
            'datetime' => "'date:Y-m-d\\TH:i'",
            'enum' => var_export('in:' . implode(',', $this->enumValues()), true),
            'string' => "'maxLength:$this->size'",
            'text' => $this->type === 'text' ? "'maxLength:16000'" : '',
            default => '',
        };
        if ($this->kind() === 'string' && $this->isEmail) $rules[] = "'email'";
        if ($this->unique) $rules[] = "new UniqueRule('$table', '$this->name', \$item->getId())";

        $rules = array_filter($rules);
        return empty($rules) ? '' : "                '$this->name' => [" . implode(', ', $rules) . '],';
    }

    private function isRequired(): bool
    {
        return !$this->nullable && $this->default === null;
    }

    private function intLimits(): array
    {
        $bits = self::INT_BITS[$this->type];
        if ($this->unsigned) return [0, $bits === 64 ? PHP_INT_MAX : 2 ** $bits - 1];
        return $bits === 64 ? [PHP_INT_MIN, PHP_INT_MAX] : [-(2 ** ($bits - 1)), 2 ** ($bits - 1) - 1];
    }

    // decimal(6,2) => 9999.99
    private function floatLimits(): string
    {
        if ($this->type !== 'decimal') return '';
        [$digits, $decimals] = array_map('intval', explode(',', $this->size));
        $max = str_repeat('9', max(1, $digits - $decimals)) . ($decimals > 0 ? '.' . str_repeat('9', $decimals) : '');
        return ':' . ($this->unsigned ? '0' : "-$max") . ",$max";
    }

    private function enumValues(): array
    {
        return str_getcsv($this->size, ',', "'", '');
    }

    // ---------- Links ----------

    public function isLink(): bool
    {
        return $this->link !== null;
    }

    // category_id => categoryOptions
    private function optionsName(): string
    {
        return lcfirst(str_replace('_', '', ucwords(preg_replace('/_id$/', '', $this->name), '_'))) . 'Options';
    }

    public function optionsData(): string
    {
        $model = str_replace('_', '', ucwords($this->link['table'], '_'));
        return "            '{$this->optionsName()}' => \$this->getModel('$model')->options('{$this->link['label']}'),";
    }

    public function optionsDoc(): string
    {
        return " * @var array \${$this->optionsName()}";
    }

    // ---------- Views ----------

    private function label(): string
    {
        $name = $this->link === null ? $this->name : preg_replace('/_id$/', '', $this->name);
        return ucfirst(str_replace('_', ' ', $name));
    }

    public function field(): string
    {
        $required = $this->isRequired() ? ", 'required' => true" : '';
        $select = fn(string $values) => "select('$this->name', ['class' => 'form-control form-select', 'options' => ['values' => $values]])";
        $date = fn(string $type, string $format) => "input('$this->name', ['type' => '$type', 'value' => \$item->get{$this->method()}()?->format('$format')$required])";

        $input = match ($this->kind()) {
            'link' => "select('$this->name', ['class' => 'form-control form-select', 'options' => ['placeholder' => 'Choisir...', 'values' => \${$this->optionsName()}]$required])",
            'bool' => $select("[1 => 'Oui', 0 => 'Non']"),
            'enum' => $select('[' . implode(', ', array_map(fn($v) => var_export($v, true) . ' => ' . var_export(mb_ucfirst($v), true), $this->enumValues())) . ']'),
            'int' => "input('$this->name', ['type' => 'number'$required])",
            'float' => "input('$this->name', ['type' => 'number', 'data' => ['step' => 'any']$required])",
            'date' => $date('date', 'Y-m-d'),
            'datetime' => $date('datetime-local', 'Y-m-d\TH:i'),
            'text' => "textarea('$this->name', [" . ltrim($required, ', ') . '])',
            default => "input('$this->name', ['type' => '" . ($this->isEmail ? 'email' : 'text') . "'$required])",
        };
        return "        <div class=\"mb-3\">\n            <label class=\"form-label\" for=\"$this->name\">{$this->label()}</label>\n            <?= \$form->$input ?>\n        </div>";
    }

    public function header(): string
    {
        return "                    <th>{$this->label()}</th>";
    }

    public function cell(): string
    {
        $value = "\$item->get{$this->method()}()";
        $code = match ($this->kind()) {
            'link' => "e(\${$this->optionsName()}[$value ?? 0] ?? '')",
            'bool' => "$value ? 'Oui' : 'Non'",
            'date' => "e({$value}?->format('d/m/Y'))",
            'datetime' => "e({$value}?->format('d/m/Y H:i'))",
            default => "e($value)",
        };
        return "                        <td><?= $code ?></td>";
    }
}
