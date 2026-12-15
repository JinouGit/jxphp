<?php
// new ExistsRule('categories'): the value must be the id of a category
class ExistsRule extends ValidationRule
{
    public function __construct(private string $table)
    {
    }

    public function isValid(mixed $value): bool
    {
        if (!is_string($value) || !ctype_digit($value)) return false;

        $model = new Model();
        $model->table = $this->table;
        return $model->count(['id' => $value])['count'] > 0;
    }

    public function message(): string
    {
        return "Ce choix n'existe pas.";
    }
}
