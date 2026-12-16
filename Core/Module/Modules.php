<?php

// Reads Config/modules.php and keeps one instance of each module
class Modules
{
    /** @var array<string, ModuleInterface> */
    private static ?array $modules = null;

    /** @return array<string, ModuleInterface> keyed by name */
    public static function all(): array
    {
        if (self::$modules !== null) return self::$modules;

        self::$modules = [];
        foreach (config('modules') as $class) {
            if (!class_exists($class)) {
                throw new RuntimeException("Module not installed: $class (run composer require)");
            }
            $module = new $class();
            if (!$module instanceof ModuleInterface) {
                throw new RuntimeException("$class must implement ModuleInterface");
            }
            if (isset(self::$modules[$module->name()])) {
                throw new RuntimeException("Two modules are named '{$module->name()}'");
            }
            self::$modules[$module->name()] = $module;
        }
        return self::$modules;
    }

    public static function get(string $name): ModuleInterface
    {
        return self::all()[$name] ?? throw new RuntimeException("Unknown module: $name");
    }

    // Site copy first (Src/View/Modules/<name>/), then the module's own view
    public static function viewFile(?string $module, string $path): string
    {
        if ($module === null) {
            return ROOT . "Src/View/$path.php";
        }

        $candidates = [
            ROOT . "Src/View/Modules/$module/$path.php",
            rtrim(self::get($module)->path(), '/') . "/View/$path.php",
            ROOT . "Src/View/$path.php",
        ];
        foreach ($candidates as $file) {
            if (is_file($file)) return $file;
        }
        return $candidates[1]; // not found: the error names the module view
    }
}
