<?php

// Copies the Core of this project into a website, and can undo it
class SiteUpdater
{
    // Files of the framework. Src, Config, public and .env belong to the website: never touched
    private const FILES = ['Core', 'bin/jx', 'bin/create-admin.php', 'autoload.php'];

    private string $backups;

    // $isUndo: undo is run inside the website itself
    public function __construct(private string $site, bool $isUndo = false)
    {
        $site = realpath($site);
        if ($site === false || !is_file("$site/Core/VERSION") || !is_file("$site/bin/jx")) {
            throw new RuntimeException('Not a Jxphp website, for example: php bin/jx update ../my-website');
        }
        if (!$isUndo && $site . '/' === ROOT) {
            throw new RuntimeException('This project cannot update itself');
        }
        $this->site = $site;
        $this->backups = "$site/var/backup";
    }

    public function update(): void
    {
        $from = self::version($this->site . '/');
        $to = self::version(ROOT);
        $changes = $this->changes();

        if (version_compare($from, $to, '>')) {
            throw new RuntimeException("The website has a newer Core ($from) than this project ($to)");
        }
        if (empty($changes)) {
            echo "Already up to date (Core $to).\n";
            return;
        }
        if ($from === $to) {
            echo "Warning: same version $to, but files are different. Were they changed in the website?\n";
        }

        echo "Core $from -> $to\n\n" . implode("\n", $changes) . "\n\n";
        if (!$this->confirm('Update the website?')) {
            echo "Cancelled, nothing was changed.\n";
            return;
        }

        $backup = "$this->backups/" . date('Y-m-d_His') . "_core-$from";
        foreach (self::FILES as $file) {
            self::copy("$this->site/$file", "$backup/$file");
        }
        foreach (self::FILES as $file) {
            self::delete("$this->site/$file");
            self::copy(ROOT . $file, "$this->site/$file");
        }

        $broken = $this->brokenFiles();
        if (!empty($broken)) {
            $this->restore($backup);
            throw new RuntimeException("Syntax errors, the old Core was put back:\n  " . implode("\n  ", $broken));
        }

        echo "\nDone. Old Core saved in " . str_replace("$this->site/", '', $backup) . "\n";
        echo "To go back: php bin/jx update:undo (in the website)\n";
        $this->printNotes($from, $to);
        echo "\nThen, in the website: php bin/jx migrate\n";
    }

    // Puts back the last saved Core
    public function undo(): void
    {
        $backups = glob("$this->backups/*_core-*", GLOB_ONLYDIR);
        if (empty($backups)) {
            throw new RuntimeException('No saved Core to put back');
        }
        $backup = end($backups);
        echo 'Put back ' . basename($backup) . ' instead of Core ' . self::version($this->site . '/') . "?\n";
        if (!$this->confirm('Continue?')) {
            echo "Cancelled, nothing was changed.\n";
            return;
        }
        $this->restore($backup);
        rename($backup, "$backup.restored"); // the next undo goes one step further back
        echo 'Done, Core ' . self::version($this->site . '/') . " is back.\n";
    }

    private function restore(string $backup): void
    {
        foreach (self::FILES as $file) {
            self::delete("$this->site/$file");
            if (file_exists("$backup/$file")) self::copy("$backup/$file", "$this->site/$file");
        }
    }

    // "+ Core/X.php" (added), "- Core/Y.php" (removed), "~ Core/Z.php" (changed)
    private function changes(): array
    {
        $new = self::listFiles(ROOT);
        $old = self::listFiles($this->site . '/');
        $changes = [];
        foreach ($new as $file => $hash) {
            if (!isset($old[$file])) $changes[] = "+ $file";
            elseif ($old[$file] !== $hash) $changes[] = "~ $file";
        }
        foreach (array_diff_key($old, $new) as $file => $hash) {
            $changes[] = "- $file";
        }
        sort($changes);
        return $changes;
    }

    // ['Core/Model.php' => hash] for every framework file of a project
    private static function listFiles(string $root): array
    {
        $files = [];
        foreach (self::FILES as $file) {
            $paths = is_dir($root . $file)
                ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . $file, FilesystemIterator::SKIP_DOTS))
                : [new SplFileInfo($root . $file)];
            foreach ($paths as $path) {
                if ($path->isFile()) $files[substr($path->getPathname(), strlen($root))] = md5_file($path->getPathname());
            }
        }
        return $files;
    }

    private function brokenFiles(): array
    {
        $broken = [];
        foreach (array_keys(self::listFiles($this->site . '/')) as $file) {
            if (!str_ends_with($file, '.php') && $file !== 'bin/jx') continue;
            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg("$this->site/$file") . ' 2>&1', $output, $code);
            if ($code !== 0) $broken[] = $file;
        }
        return $broken;
    }

    // Shows the "To do in Src" notes of the versions in between
    private function printNotes(string $from, string $to): void
    {
        $changelog = @file_get_contents(ROOT . 'Core/CHANGELOG.md') ?: '';
        foreach (preg_split('/^## /m', $changelog) as $section) {
            $version = strtok($section, "\n");
            if (version_compare($version, $from, '>') && version_compare($version, $to, '<=')) {
                echo "\n== $version ==\n" . trim(substr($section, strlen($version))) . "\n";
            }
        }
    }

    private static function version(string $root): string
    {
        return trim(file_get_contents($root . 'Core/VERSION'));
    }

    private function confirm(string $question): bool
    {
        $answer = readline("$question [y/N]: ");
        return in_array(strtolower(trim((string) $answer)), ['y', 'yes', 'o', 'oui'], true);
    }

    private static function copy(string $from, string $to): void
    {
        if (is_dir($from)) {
            if (!is_dir($to)) mkdir($to, 0775, true);
            foreach (array_diff(scandir($from), ['.', '..']) as $file) {
                self::copy("$from/$file", "$to/$file");
            }
            return;
        }
        if (!is_dir(dirname($to))) mkdir(dirname($to), 0775, true);
        if (!copy($from, $to)) throw new RuntimeException("Cannot copy $from");
        chmod($to, fileperms($from) & 0777);
    }

    private static function delete(string $path): void
    {
        if (is_dir($path)) {
            foreach (array_diff(scandir($path), ['.', '..']) as $file) {
                self::delete("$path/$file");
            }
            rmdir($path);
        } elseif (file_exists($path)) {
            unlink($path);
        }
    }
}
