<?php
declare(strict_types=1);

/** One shared PDO connection configured from environment variables. */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            env('DB_HOST', '127.0.0.1'),
            env('DB_PORT', '3306'),
            env('DB_NAME', 'glamifydb')
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        // Managed MySQL services (Aiven, TiDB Cloud, ...) require TLS.
        if (filter_var(env('DB_SSL', 'false'), FILTER_VALIDATE_BOOLEAN)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = env('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt');
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] =
                filter_var(env('DB_SSL_VERIFY', 'true'), FILTER_VALIDATE_BOOLEAN);
        }

        self::$pdo = new PDO($dsn, (string)env('DB_USER', 'root'), (string)env('DB_PASS', ''), $options);
        return self::$pdo;
    }
}
