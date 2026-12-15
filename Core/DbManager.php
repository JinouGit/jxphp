<?php
class DbManager
{
    private static ?PDO $connection = null;
    public $db;

    public function __construct()
    {
        if (self::$connection === null) {
            $env = env();
            self::$connection = new PDO($env['DSN'], $env['DB_USER'], $env['DB_PASS'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
        $this->db = self::$connection;
    }
}