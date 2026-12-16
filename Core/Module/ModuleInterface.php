<?php

// A module: a Composer package that adds pages, views and migrations
interface ModuleInterface
{
    // Short unique name, used in routes and view overrides: 'images'
    public function name(): string;

    // Root folder of the module, which holds src/, View/ and Migrations/
    public function path(): string;

    // Declares the module routes, the same way as Config/routes.php
    public function routes(Route $route): void;
}