<?php

// Cookies of the website, with safe settings by default
// A visitor can read and change a cookie: never store a secret or a right in it
class Cookie
{
    public static function set(string $name, string $value, int $days = 30, bool $readableByJavascript = false): void
    {
        setcookie(self::checkName($name), $value, [
            'expires' => time() + $days * 86400,
            'path' => '/',
            'secure' => self::isHttps(),
            'httponly' => !$readableByJavascript,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[$name] = $value; // readable during this request too
    }

    public static function get(string $name, ?string $default = null): ?string
    {
        $value = $_COOKIE[self::checkName($name)] ?? null;
        return is_string($value) ? $value : $default;
    }

    public static function delete(string $name): void
    {
        setcookie(self::checkName($name), '', ['expires' => 1, 'path' => '/', 'secure' => self::isHttps(), 'httponly' => true, 'samesite' => 'Lax']);
        unset($_COOKIE[$name]);
    }

    // Signed: the visitor can read the value, but cannot change it
    public static function setSigned(string $name, string $value, int $days = 30): void
    {
        self::set($name, $value . '.' . self::signature($value), $days);
    }

    // null if the cookie was changed by the visitor
    public static function getSigned(string $name): ?string
    {
        $cookie = self::get($name);
        if ($cookie === null || !str_contains($cookie, '.')) return null;

        $position = strrpos($cookie, '.');
        $value = substr($cookie, 0, $position);
        return hash_equals(self::signature($value), substr($cookie, $position + 1)) ? $value : null;
    }

    public static function isHttps(): bool
    {
        return ($_SERVER['HTTPS'] ?? 'off') !== 'off';
    }

    private static function signature(string $value): string
    {
        $key = env()['APP_KEY'] ?? '';
        if (strlen($key) < 32) {
            throw new RuntimeException('APP_KEY is missing in .env, create one with: php jx key');
        }
        return hash_hmac('sha256', $value, $key);
    }

    private static function checkName(string $name): string
    {
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $name) || $name === session_name()) {
            throw new InvalidArgumentException("Invalid cookie name: $name");
        }
        return $name;
    }
}