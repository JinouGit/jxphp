<?php
class DateRule extends ValidationRule
{
    // 'date' (2026-12-31) or 'date:Y-m-d\TH:i' for another format
    public function isValid(mixed $value): bool
    {
        if (!is_string($value)) return false;

        $format = $this->param === '' ? 'Y-m-d' : $this->param;
        $date = DateTime::createFromFormat('!' . $format, $value);
        return $date !== false && $date->format($format) === $value;
    }

    public function message(): string
    {
        return "La date n'est pas valide.";
    }
}
