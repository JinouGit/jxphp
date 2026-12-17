<?php

// php jx make:module images: creates ../jxphp-images, a module ready to be installed
class ModuleGenerator
{
    private const VENDOR = 'jinougit';
    private const VENDOR_NAMESPACE = 'Jinougit';

    private string $studly;    // password-reset => PasswordReset
    private string $folder;    // /mnt/.../jxphp-password-reset
    private string $package;   // jinougit/jxphp-password-reset
    private string $namespace; // Jinougit\JxphpPasswordReset

    public function __construct(private string $name)
    {
        if (!preg_match('/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/D', $name) || strlen($name) > 40) {
            throw new InvalidArgumentException('Give a name in lowercase, for example: php jx make:module images');
        }
        $this->studly = str_replace('-', '', ucwords($name, '-'));
        $this->folder = dirname(ROOT) . "/jxphp-$name";
        $this->package = self::VENDOR . "/jxphp-$name";
        $this->namespace = self::VENDOR_NAMESPACE . '\\Jxphp' . $this->studly;
    }

    public function generate(): void
    {
        // Never written over: an existing module is never lost
        if (file_exists($this->folder)) {
            throw new RuntimeException("The folder $this->folder already exists");
        }

        $files = [
            '.gitignore' => $this->stub('gitignore'),
            'LICENSE' => file_get_contents(dirname(CORE) . '/LICENSE'),
            'README.md' => $this->stub('readme'),
            'composer.json' => $this->composerJson(),
            "src/{$this->studly}Module.php" => $this->stub('module'),
            "src/Controller/{$this->studly}Controller.php" => $this->stub('controller'),
            "View/$this->studly/index.php" => $this->stub('view'),
            'Migrations/.gitkeep' => '', // Git does not keep empty folders
        ];
        foreach ($files as $path => $content) {
            $path = "$this->folder/$path";
            if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
            file_put_contents($path, $content);
            echo "Created: $path\n";
        }

        echo <<<TEXT

            Module ready: $this->folder

            To try it in this website:

            1. In composer.json, add to "repositories":
               { "type": "path", "url": "../jxphp-$this->name", "options": { "symlink": true } }

            2. composer require $this->package:*@dev

            3. In Config/modules.php:
               $this->namespace\\{$this->studly}Module::class,

            4. Open /$this->name

            TEXT;
    }

    // Built with json_encode: the backslashes of the namespace must be doubled in JSON
    private function composerJson(): string
    {
        $composer = [
            'name' => $this->package,
            'description' => "Jxphp module: $this->name",
            'type' => 'library',
            'license' => 'MIT',
            'require' => ['php' => '>=8.4', 'jinougit/jxphp' => '*'],
            'autoload' => ['psr-4' => [$this->namespace . '\\' => 'src/']],
        ];
        return json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    }

    private function stub(string $name): string
    {
        return strtr(file_get_contents(CORE . "Console/stubs/module/$name.stub"), [
            '%name%' => $this->name,
            '%title%' => ucfirst(str_replace('-', ' ', $this->name)),
            '%studly%' => $this->studly,
            '%package%' => $this->package,
            '%namespace%' => $this->namespace,
        ]);
    }
}
