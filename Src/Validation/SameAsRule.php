<?php
class SameAsRule extends ValidationRule
{
    public function isValid(mixed $value): bool
    {
        $other = $this->data[$this->param] ?? '';
        return is_string($other) && $value === trim($other);
    }

    public function message(): string
    {
        return 'Les deux champs sont différents.';
    }

    // An empty confirmation must be refused too
    public function skipEmpty(): bool
    {
        return false;
    }
}