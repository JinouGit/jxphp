<?php
class NumberRule extends ValidationRule
{
    // 'number' or 'number:0,9999.99' (minimum, maximum)
    public function isValid(mixed $value): bool
    {
        if (!is_numeric($value)) return false;
        if ($this->param === '') return true;

        [$min, $max] = array_map('floatval', explode(',', $this->param));
        return $value >= $min && $value <= $max;
    }

    public function message(): string
    {
        return $this->param === '' ? 'Un nombre est attendu.' : 'Un nombre entre ' . str_replace(',', ' et ', $this->param) . ' est attendu.';
    }
}
