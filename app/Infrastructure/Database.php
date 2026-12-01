<?php

namespace App\Infrastructure;

use PDO;
use PDOException;
use App\Infrastructure\Http\Response;

class Database
{
    private static ?PDO $instance = null;

    /**
     * Returns the single PDO instance (Singleton).
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $host    = getenv('DB_HOST') ?: 'db';
            $db      = getenv('DB_DATABASE') ?: 'astro_core';
            $user    = getenv('DB_USER') ?: 'astro_user';
            $pass    = getenv('DB_PASSWORD') ?: 'astro_password';
            $charset = 'utf8mb4';

            $dsn = "mysql:host={$host};dbname={$db};charset={$charset}";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, $user, $pass, $options);
            } catch (PDOException $e) {
                Response::json(['error' => 'Database connection failed'], 500);
            }
        }

        return self::$instance;
    }
}