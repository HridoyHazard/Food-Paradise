<?php
/**
 * Food Paradise — database layer.
 * mysqli with prepared statements everywhere; no string interpolation of user input.
 */

/**
 * Returns a shared mysqli connection.
 */
function db(): mysqli
{
    static $conn = null;
    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        } catch (mysqli_sql_exception $e) {
            http_response_code(500);
            error_log('DB connection failed: ' . $e->getMessage());
            die('Database connection failed. Please verify the database service is running and the credentials in includes/config.local.php or the FP_DB_* environment variables are correct.');
        }
        $conn->set_charset('utf8mb4');
        // Keep MySQL's NOW() in the same timezone as PHP so stored and
        // displayed timestamps (bookings, messages, "requested" stamps) agree.
        try {
            $offset = (new DateTimeImmutable('now', new DateTimeZone(date_default_timezone_get())))->format('P');
            if (preg_match('/^[+-]\d{2}:\d{2}$/', $offset)) {
                $conn->query("SET time_zone = '$offset'");
            }
        } catch (Throwable $e) {
            // Non-fatal: some hosts restrict SET time_zone; fall back to server default.
        }
    }
    return $conn;
}

/**
 * Prepare + execute a statement with bound parameters.
 *
 * @param string $sql    SQL with '?' placeholders.
 * @param array  $params Positional parameters (empty array allowed).
 * @return mysqli_stmt
 */
function db_stmt(string $sql, array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($params) {
        $types = '';
        foreach ($params as $p) {
            if (is_int($p))      $types .= 'i';
            elseif (is_float($p)) $types .= 'd';
            else                 $types .= 's';
        }
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

/** Fetch all rows as an associative array. */
function db_all(string $sql, array $params = []): array
{
    $rows = db_stmt($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
    return $rows ?: [];
}

/** Fetch a single row (or null). */
function db_one(string $sql, array $params = []): ?array
{
    $row = db_stmt($sql, $params)->get_result()->fetch_assoc();
    return $row ?: null;
}

/** Fetch a single scalar value (or null). */
function db_val(string $sql, array $params = [])
{
    $row = db_stmt($sql, $params)->get_result()->fetch_row();
    return $row ? $row[0] : null;
}

/** Execute a write query; returns affected row count. */
function db_exec(string $sql, array $params = []): int
{
    $stmt = db_stmt($sql, $params);
    return $stmt->affected_rows;
}

/** Execute an INSERT; returns the new id. */
function db_insert(string $sql, array $params = []): int
{
    $stmt = db_stmt($sql, $params);
    return $stmt->insert_id;
}
