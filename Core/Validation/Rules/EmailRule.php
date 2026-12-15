<?php
class EmailRule extends ValidationRule
{
    public function isValid(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function message(): string
    {
        return "L'adresse email n'est pas valide.";
    }
}