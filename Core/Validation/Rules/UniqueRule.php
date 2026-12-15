<?php
// new UniqueRule('users', 'email', $user->getId())
class UniqueRule extends ValidationRule
{
    // $ignoredId: the row being edited, which may keep its own value
    public function __construct(private string $table, private string $column, private ?int $ignoredId = null)
    {
    }

    public function isValid(mixed $value): bool
    {
        if (!is_string($value)) return false;

        $model = new Model();
        $model->table = $this->table;
        return $model->count([$this->column => $value, 'id !=' => $this->ignoredId ?? 0])['count'] == 0;
    }

    public function message(): string
    {
        return 'Cette valeur est déjà utilisée.';
    }
}