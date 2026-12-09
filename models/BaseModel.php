<?php

// BaseModel is the parent class of every model (INHERITANCE).
// It holds the code that all models share: saving, deleting,
// finding records, validation helpers and database error handling.
abstract class BaseModel extends Database
{
    protected string $table;        // set by each child class
    protected string $primaryKey;   // set by each child class

    private ?int $id = null;

    public function __construct()
    {
        parent::__construct();
        $this->connect();
    }

    // ----- Methods every child must write its own way (POLYMORPHISM) -----

    // Copies form input into the object using the setters.
    abstract public function fill(array $input): void;

    // Returns a list of error messages. An empty list means valid.
    abstract public function validate(): array;

    // Returns [column => value] for INSERT and UPDATE.
    abstract protected function toRow(): array;

    // Returns the records shown in the list page.
    abstract public function getAll(): array;

    // Children override these to give friendlier database error messages.
    protected function duplicateMessages(): array
    {
        return [];   // [constraint name => message]
    }

    protected function inUseMessage(): string
    {
        return 'This record cannot be deleted because other records still use it.';
    }

    // ----- Getter and setter -----

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    // ----- Shared database operations -----

    public function find(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id";
        $row = $this->query($sql, ['id' => $id])->fetch();
        return $row ?: null;
    }

    // Loads an existing record into the object. Returns false if not found.
    public function load(int $id): bool
    {
        $row = $this->find($id);
        if ($row === null) {
            return false;
        }
        $this->fill($row);   // form field names are the same as column names
        $this->setId($id);
        return true;
    }

    // Validates, then inserts (no id) or updates (has id).
    // Returns a list of errors. An empty list means success.
    public function save(): array
    {
        $errors = $this->validate();
        if ($errors) {
            return $errors;
        }

        // Column names come from the model code, never from the user.
        // All values are sent separately using a prepared statement.
        $row     = $this->toRow();
        $columns = array_keys($row);
        $isInsert = $this->id === null;

        if ($isInsert) {
            $sql = "INSERT INTO {$this->table} (" . implode(', ', $columns) . ")
                    VALUES (:" . implode(', :', $columns) . ")
                    RETURNING {$this->primaryKey}";
        } else {
            $pairs = array_map(fn ($column) => "$column = :$column", $columns);
            $sql = "UPDATE {$this->table} SET " . implode(', ', $pairs)
                 . " WHERE {$this->primaryKey} = :record_id";
            $row['record_id'] = $this->id;
        }

        try {
            $statement = $this->query($sql, $row);
            if ($isInsert) {
                $this->setId((int) $statement->fetchColumn());
            }
            return [];
        } catch (PDOException $e) {
            return [$this->explainError($e)];
        }
    }

    // Returns a list of errors. An empty list means success.
    public function delete(int $id): array
    {
        try {
            $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = :id";
            $this->query($sql, ['id' => $id]);
            return [];
        } catch (PDOException $e) {
            return [$this->explainError($e, true)];
        }
    }

    // Runs a prepared statement (protects against SQL injection).
    protected function query(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->conn->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    // Turns a PostgreSQL error code (SQLSTATE) into a friendly message.
    private function explainError(PDOException $e, bool $deleting = false): string
    {
        error_log($e->getMessage());

        switch ((string) $e->getCode()) {
            case '23505':   // UNIQUE violation
                foreach ($this->duplicateMessages() as $constraint => $message) {
                    if (str_contains($e->getMessage(), '"' . $constraint . '"')) {
                        return $message;
                    }
                }
                return 'That record already exists.';
            case '23503':   // FOREIGN KEY violation
            case '23001':   // RESTRICT violation
                return $deleting
                    ? $this->inUseMessage()
                    : 'A selected item no longer exists. Reload the page and try again.';
            case '23502':   // NOT NULL violation
                return 'A required value is missing.';
            case '23514':   // CHECK violation
                return 'A value is not allowed by the database rules.';
            default:
                return 'The database could not complete the request. Please try again.';
        }
    }

    // ----- Shared input cleaning and validation helpers -----

    // Makes any form input a safe, trimmed string.
    protected function clean(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $text = str_replace("\0", '', (string) $value);
        return mb_check_encoding($text, 'UTF-8') ? trim($text) : '';
    }

    // Returns a positive whole number, or 0 if the input is not valid.
    protected function toId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        return $id === false ? 0 : $id;
    }

    protected function checkText(array &$errors, string $value, string $label,
                                 int $max, bool $required = true): void
    {
        if ($required && $value === '') {
            $errors[] = "$label is required.";
        } elseif (mb_strlen($value) > $max) {
            $errors[] = "$label must not be longer than $max characters.";
        }
    }

    protected function isDate(string $value): bool
    {
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value
            && $value >= '1900-01-01';
    }

    // A positive number with up to $digits whole digits and 2 decimals.
    protected function isMeasurement(string $value, int $digits): bool
    {
        return preg_match('/^\d{1,' . $digits . '}(\.\d{1,2})?$/D', $value) === 1
            && (float) $value > 0;
    }
}
