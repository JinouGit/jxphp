<?php
class ErrorHandler
{
    private const FATAL_ERRORS = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];

    private static bool $debug = false;

    public static function register(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', '0');              // PHP never writes errors in the page itself
        ini_set('zend.exception_ignore_args', '1');  // no password in the logs

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);

        // Without APP_ENV=dev in .env, details stay hidden
        self::$debug = (env()['APP_ENV'] ?? 'prod') === 'dev';
    }

    // Warnings, notices, deprecations
    public static function handleError(int $level, string $message, string $file, int $line): bool
    {
        if (!(error_reporting() & $level)) return false; // silenced with @

        $error = new ErrorException($message, 0, $level, $file, $line);
        $isDeprecation = in_array($level, [E_DEPRECATED, E_USER_DEPRECATED], true);
        if (self::$debug && !$isDeprecation) throw $error;

        self::log($error);
        return true;
    }

    // Everything that was not caught
    public static function handleException(Throwable $error): void
    {
        set_error_handler(null); // a warning in the error page must not create a new error
        $reference = self::log($error);

        while (ob_get_level() > 0) ob_end_clean(); // drops the half-built page
        if (!headers_sent()) http_response_code(500);
        
        include self::$debug ? CORE . 'Includes/debug.php' : ROOT . 'Src/View/Error/500.php';
    }

    // Errors that stop PHP immediately (memory, time limit...)
    public static function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error !== null && in_array($error['type'], self::FATAL_ERRORS, true)) {
            ini_set('memory_limit', '256M'); // the memory may be full
            self::handleException(new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']));
        }
    }

    // One file per day in var/log, returns a reference to find the error again
    private static function log(Throwable $error): string
    {
        $reference = bin2hex(random_bytes(4));
        $folder = ROOT . 'var/log';
        if (!is_dir($folder)) @mkdir($folder, 0770, true);

        $entry = sprintf(
            "[%s] %s %s %s\n%s: %s\n%s:%d\n%s\n\n",
            date('H:i:s'),
            $reference,
            $_SERVER['REQUEST_METHOD'] ?? 'CLI',
            strtok($_SERVER['REQUEST_URI'] ?? '', '?'),
            $error::class,
            $error->getMessage(),
            $error->getFile(),
            $error->getLine(),
            $error->getTraceAsString()
        );
        if (!@error_log($entry, 3, $folder . '/' . date('Y-m-d') . '.log')) error_log($entry);

        return $reference;
    }
}
