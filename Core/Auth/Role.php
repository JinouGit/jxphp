<?php

// #[Role('admin', 'editor')]: only these roles, #[Role]: any logged in user
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final class Role
{
    public array $roles;

    public function __construct(string ...$roles)
    {
        $this->roles = $roles;
    }
}