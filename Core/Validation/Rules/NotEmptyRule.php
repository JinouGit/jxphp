<?php
class NotEmptyRule extends ValidationRule
{
    public function isValid(mixed $value): bool
    {
        return $value !== '' && $value !== [];
    }

    public function message(): string
    {
        return 'Ce champ est obligatoire.';
    }

    public function skipEmpty(): bool
    {
        return false;
    }
}