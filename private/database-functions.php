<?php
// PDO helpers for the legacy site's query/result calling conventions.
// New queries should use PDO::prepare() with bound values.
function db_query($connectionOrSql, $sqlOrConnection = null)
{
    $connection = $connectionOrSql instanceof PDO ? $connectionOrSql : ($sqlOrConnection instanceof PDO ? $sqlOrConnection : $GLOBALS['conn']);
    $sql = $connectionOrSql instanceof PDO ? $sqlOrConnection : $connectionOrSql;
    try {
        $statement = $connection->query($sql);
        $GLOBALS['db_affected_rows'] = $statement->rowCount();
        $GLOBALS['db_last_error'] = '';
        return $statement;
    } catch (PDOException $exception) {
        $GLOBALS['db_affected_rows'] = -1;
        $GLOBALS['db_last_error'] = 'Database query failed.';
        error_log('Database query failed (code ' . $exception->getCode() . ').');
        return false;
    }
}

function db_fetch_assoc($statement, $unused = null)
{
    return $statement instanceof PDOStatement && $statement->columnCount() > 0 ? $statement->fetch(PDO::FETCH_ASSOC) : false;
}

function db_fetch_array($statement, $mode = PDO::FETCH_BOTH)
{
    return $statement instanceof PDOStatement && $statement->columnCount() > 0 ? $statement->fetch($mode) : false;
}

function db_num_rows($statement)
{
    // MySQL buffered SELECT statements report their complete result count.
    return $statement instanceof PDOStatement ? $statement->rowCount() : 0;
}

function db_insert_id($connection = null)
{
    return ($connection ?: $GLOBALS['conn'])->lastInsertId();
}

function db_escape_string($connection, $value)
{
    // Existing SQL surrounds escaped values with single quotes.
    return substr($connection->quote((string) $value), 1, -1);
}

function db_affected_rows($connection = null)
{
    return $GLOBALS['db_affected_rows'] ?? 0;
}

function db_error($connection = null)
{
    return $GLOBALS['db_last_error'] ?? '';
}

/** Execute SQL with bound values. Placeholders must not be used for identifiers. */
function db_execute(PDO $connection, string $sql, array $parameters = [])
{
    try {
        $statement = $connection->prepare($sql);
        foreach ($parameters as $name => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : (is_bool($value) ? PDO::PARAM_BOOL : ($value === null ? PDO::PARAM_NULL : PDO::PARAM_STR));
            $statement->bindValue(is_int($name) ? $name + 1 : $name, $value, $type);
        }
        $statement->execute();
        $GLOBALS['db_affected_rows'] = $statement->rowCount();
        $GLOBALS['db_last_error'] = '';
        return $statement;
    } catch (PDOException $exception) {
        $GLOBALS['db_affected_rows'] = -1;
        $GLOBALS['db_last_error'] = 'Database query failed.';
        error_log('Database query failed (code ' . $exception->getCode() . ').');
        return false;
    }
}
