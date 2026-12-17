<?php

// Copies of whole pages for visitors who are not logged in (ALLOW_CACHE in .env)
class HtmlCache
{
    private const LIFETIME = 86400; // seconds
    private const FOLDER = 'var/cache/pages/';

    // Only a page that is the same for every visitor can be copied
    public static function isAllowed(): bool
    {
        return !empty(env()['ALLOW_CACHE'])
            && $_SERVER['REQUEST_METHOD'] === 'GET'
            && !str_contains($_SERVER['REQUEST_URI'], '?') // endless ?x=1, ?x=2... would fill the disk
            && http_response_code() === 200                // error pages are never copied
            && Session::userId() === null
            && !Session::hasFlashes();
    }

    public static function get(): ?string
    {
        $file = self::file();
        if (!is_file($file) || time() - filemtime($file) >= self::LIFETIME) return null;
        return file_get_contents($file);
    }

    public static function save(string $html): void
    {
        if (!is_dir(ROOT . self::FOLDER)) mkdir(ROOT . self::FOLDER, 0775, true);
        file_put_contents(self::file(), $html, LOCK_EX);
    }

    // After a change of content, every copy is out of date
    public static function clear(): void
    {
        array_map('unlink', glob(ROOT . self::FOLDER . '*.html') ?: []);
    }

    // One copy per address
    private static function file(): string
    {
        return ROOT . self::FOLDER . md5($_SERVER['REQUEST_URI']) . '.html';
    }
}