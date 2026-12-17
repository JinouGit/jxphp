<?php

// The session of the visitor: use it instead of $_SESSION
class Session
{
    private const IDLE_MINUTES = 120; // logged out after 2 hours without activity

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;

        session_name('jx_session');
        session_set_cookie_params(self::cookieOptions());
        session_start([
            'use_strict_mode' => true,              // refuses a session id invented by the visitor
            'gc_maxlifetime' => self::IDLE_MINUTES * 60,
        ]);

        $lastActivity = $_SESSION['_last_activity'] ?? time();
        if (time() - $lastActivity > self::IDLE_MINUTES * 60) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['_last_activity'] = time();
    }

    // ---------- For the websites ----------

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[self::checkKey($key)] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[self::checkKey($key)] = $value;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[self::checkKey($key)]);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[self::checkKey($key)]);
    }

    // Reads a value and removes it: useful for a value needed only once
    public static function pull(string $key, mixed $default = null): mixed
    {
        $value = self::get($key, $default);
        self::remove($key);
        return $value;
    }

    // ---------- For the framework: keys starting with _ ----------

    public static function userId(): ?int
    {
        return $_SESSION['_user_id'] ?? null;
    }

    public static function sessionVersion(): int
    {
        return $_SESSION['_session_version'] ?? 0;
    }

    // After a login: new session id, a stolen one becomes useless
     public static function login(int $userId, int $sessionVersion): void
    {
        session_regenerate_id(true);
        unset($_SESSION['_csrf_token']);
        $_SESSION['_user_id'] = $userId;
        $_SESSION['_session_version'] = $sessionVersion;
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        setcookie(session_name(), '', ['expires' => 1] + self::cookieOptions());
        session_destroy();
    }

    public static function csrfToken(): string
    {
        return $_SESSION['_csrf_token'] ??= bin2hex(random_bytes(32));
    }

    public static function isCsrfValid(mixed $received): bool
    {
        $expected = $_SESSION['_csrf_token'] ?? '';
        return $expected !== '' && is_string($received) && hash_equals($expected, $received);
    }

    public static function addFlash(string $type, string $message): void
    {
        if (!in_array($type, ['success', 'danger', 'warning', 'info'], true)) {
            throw new InvalidArgumentException("Unknown message type: $type");
        }
        $_SESSION['_flash'][] = [$type, $message];
    }

    // The messages, removed once read
    public static function takeFlashes(): array
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $messages;
    }

    public static function hasFlashes(): bool
    {
        return !empty($_SESSION['_flash']);
    }

    private static function cookieOptions(): array
    {
        return [
            'path' => '/',
            'secure' => Cookie::isHttps(), // sent only over HTTPS, when available
            'httponly' => true,             // JavaScript cannot read it
            'samesite' => 'Lax',            // not sent by forms of other websites
        ];
    }

    private static function checkKey(string $key): string
    {
        if (str_starts_with($key, '_')) {
            throw new InvalidArgumentException("Session keys starting with _ are reserved to Jxphp: $key");
        }
        return $key;
    }
}
