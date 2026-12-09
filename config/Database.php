
<?php

class Database
{
    private string $host;
    private string $port;
    private string $dbname;
    private string $username;
    private string $password;
    private string $sslmode;

    private static ?PDO $sharedConnection = null;
    protected ?PDO $conn = null;

    public function __construct()
    {
        // Load local .env values when the file exists.
        $this->loadEnv(__DIR__ . '/../.env');

        // Environment variables override local defaults.
        $this->host     = getenv('DB_HOST') ?: 'localhost';
        $this->port     = getenv('DB_PORT') ?: '5432';
        $this->dbname   = getenv('DB_NAME') ?: 'greenledger_db';
        $this->username = getenv('DB_USER') ?: 'postgres';
        $this->password = getenv('DB_PASSWORD') ?: '';
        $this->sslmode  = getenv('DB_SSLMODE') ?: 'prefer';
    }

    private function loadEnv(string $path): void
    {
        if (!is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);

            if (
                $line === '' ||
                str_starts_with($line, '#') ||
                !str_contains($line, '=')
            ) {
                continue;
            }

            [$name, $value] = array_map(
                'trim',
                explode('=', $line, 2)
            );

            $value = trim($value, "\"'");

            if ($name !== '' && getenv($name) === false) {
                putenv($name . '=' . $value);
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }

    public function connect(): PDO
    {
        if (self::$sharedConnection === null) {
            $dsn = "pgsql:host={$this->host};"
                 . "port={$this->port};"
                 . "dbname={$this->dbname};"
                 . "sslmode={$this->sslmode}";

            try {
                $pdo = new PDO(
                    $dsn,
                    $this->username,
                    $this->password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );

                $pdo->exec("SET TIME ZONE 'Asia/Manila'");

            } catch (PDOException $e) {
                error_log(
                    'Database connection failed: ' . $e->getMessage()
                );

                throw new RuntimeException(
                    'Cannot connect to the database. Check the '
                    . 'database environment variables and PostgreSQL '
                    . 'connection settings.'
                );
            }

            self::$sharedConnection = $pdo;
        }

        $this->conn = self::$sharedConnection;

        return $this->conn;
    }
}
