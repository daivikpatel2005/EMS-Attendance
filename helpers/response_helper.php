<?php
// ============================================================
// AJAX JSON Response Helpers
// ============================================================

function jsonResponse(bool $success, string $message, array $data = []): void {
    header('Content-Type: application/json');
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $data));
    exit;
}

function jsonSuccess(string $message, array $data = []): void {
    jsonResponse(true, $message, $data);
}

function jsonError(string $message, array $data = []): void {
    jsonResponse(false, $message, $data);
}
