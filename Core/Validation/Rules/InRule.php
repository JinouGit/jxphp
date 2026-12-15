<?php
class InRule extends ValidationRule
{
    // 'in:0,1' => the value must be '0' or '1'
    public function isValid(mixed $value): bool
    {
        $allowed = explode(',', $this->param);
        return array_diff((array) $value, $allowed) === [];
    }

    public function message(): string
    {
        return "Ce choix n'est pas valide.";
    }
}