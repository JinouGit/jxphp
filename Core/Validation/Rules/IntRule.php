<?php
class IntRule extends ValidationRule
{
    // 'int' or 'int:0,255' (minimum, maximum)
    public function isValid(mixed $value): bool
    {
        [$min, $max] = $this->param === '' ? [PHP_INT_MIN, PHP_INT_MAX] : array_map('intval', explode(',', $this->param));
        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]) !== false;
    }

    public function message(): string
    {
        return $this->param === '' ? 'Un nombre entier est attendu.' : 'Un nombre entier entre ' . str_replace(',', ' et ', $this->param) . ' est attendu.';
    }
}
