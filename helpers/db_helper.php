<?php
// ============================================================
// Database helper functions using prepared statements
// ============================================================

require_once __DIR__ . '/../config/db.php';

function dbQuery(string $sql, string $types = '', array $params = []): array {
    $conn = db();
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Query preparation failed: " . $conn->error . " | SQL: " . $sql);
    }
    if ($types && $params) {
        $stmt->bind_param($types, ...$params);
    }
    if (!$stmt->execute()) {
        die("Query execution failed: " . $stmt->error);
    }
    $result = $stmt->get_result();
    $rows = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    $stmt->close();
    return $rows;
}

function dbFetch(string $sql, string $types = '', array $params = []): ?array {
    $rows = dbQuery($sql, $types, $params);
    return !empty($rows) ? $rows[0] : null;
}

function dbValue(string $sql, string $types = '', array $params = []) {
    $row = dbFetch($sql, $types, $params);
    if ($row) {
        return reset($row);
    }
    return null;
}

function dbExecute(string $sql, string $types = '', array $params = []): bool {
    $conn = db();
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Statement preparation failed: " . $conn->error . " | SQL: " . $sql);
    }
    if ($types && $params) {
        $stmt->bind_param($types, ...$params);
    }
    $success = $stmt->execute();
    if (!$success) {
        die("Statement execution failed: " . $stmt->error);
    }
    $stmt->close();
    return $success;
}

function dbInsert(string $sql, string $types = '', array $params = []): int {
    $conn = db();
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Insert preparation failed: " . $conn->error . " | SQL: " . $sql);
    }
    if ($types && $params) {
        $stmt->bind_param($types, ...$params);
    }
    if (!$stmt->execute()) {
        die("Insert execution failed: " . $stmt->error);
    }
    $insertId = $conn->insert_id;
    $stmt->close();
    return $insertId;
}

function dbBeginTransaction(): void {
    db()->begin_transaction();
}

function dbCommit(): void {
    db()->commit();
}

function dbRollback(): void {
    db()->rollback();
}
