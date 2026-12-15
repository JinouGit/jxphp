<?php
class ValidationManager
{
    private array $errors = [];

    // $rules: ['title' => ['notEmpty', 'maxLength:150', new CustomRule()]]
    public function validate(array $data, array $rules, array $messages = []): bool
    {
        $this->errors = [];
        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? '';
            if (is_string($value)) $value = trim($value);
            $isEmpty = $value === '' || $value === [];

            foreach ($fieldRules as $definition) {
                $rule = $this->createRule($definition);
                $rule->setData($data);

                if ($isEmpty && $rule->skipEmpty()) continue;
                if (!$rule->isValid($value)) {
                    $this->errors[$field] = $messages[$field . '.' . $this->ruleName($rule)] ?? $rule->message();
                    break; // one error per field is enough
                }
            }
        }
        return empty($this->errors);
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    // 'maxLength:150' => new MaxLengthRule('150')
    private function createRule(string|ValidationRule $definition): ValidationRule
    {
        if ($definition instanceof ValidationRule) return $definition;

        [$name, $param] = array_pad(explode(':', $definition, 2), 2, '');
        $class = ucfirst($name) . 'Rule';
        if (!is_subclass_of($class, ValidationRule::class)) {
            throw new InvalidArgumentException("Unknown validation rule: $name");
        }
        return new $class($param);
    }

    // MaxLengthRule => maxLength
    private function ruleName(ValidationRule $rule): string
    {
        return lcfirst(preg_replace('/Rule$/', '', $rule::class));
    }
}