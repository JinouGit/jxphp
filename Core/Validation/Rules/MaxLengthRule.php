<?php
class MaxLengthRule extends ValidationRule
{
    public function isValid(mixed $value): bool
    {
        return is_string($value) && mb_strlen($value) <= (int) $this->param;
    }

    public function message(): string
    {
        return "$this->param caractères maximum.";
    }
}