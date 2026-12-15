<?php
abstract class ValidationRule
{
    // All the submitted fields, to compare one with another
    protected array $data = [];

    // 'maxLength:150' => $param = '150'
    public function __construct(protected string $param = '')
    {
    }

    abstract public function isValid(mixed $value): bool;

    abstract public function message(): string;

    // An empty optional field is not checked (NotEmptyRule changes this)
    public function skipEmpty(): bool
    {
        return true;
    }

    public function setData(array $data): void
    {
        $this->data = $data;
    }
}