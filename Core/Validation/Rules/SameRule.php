<?php
class SameRule extends ValidationRule
{
    // 'same:password' => the value must be equal to the password field
    public function isValid(mixed $value): bool
    {
        $other = $this->data[$this->param] ?? null;
        // ValidationManager trims $value, so the other field is trimmed the same way
        if (is_string($other)) $other = trim($other);
        return $value === $other;
    }

    public function message(): string
    {
        return 'Les deux valeurs sont différentes.';
    }
}