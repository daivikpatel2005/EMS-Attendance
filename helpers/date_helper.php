<?php
// ============================================================
// Date & Time Formatting & Calculation Helpers
// ============================================================

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 5)    return 'just now';
    if ($diff < 60)   return $diff . 's ago';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    return date('M d, Y', strtotime($datetime));
}

function formatTime(?string $time): string {
    if (!$time) return 'N/A';
    return date('h:i A', strtotime($time));
}

function formatDate(?string $date): string {
    if (!$date) return 'N/A';
    return date('M d, Y', strtotime($date));
}

function calculateHours(string $startTime, string $endTime): float {
    $start = strtotime($startTime);
    $end = strtotime($endTime);
    if ($end < $start) {
        $end += 86400; // Handle overnight shifts
    }
    $diffSeconds = $end - $start;
    return round($diffSeconds / 3600, 2);
}

function calculateOvertime(float $workingHours): float {
    $standardHours = 8.00;
    if ($workingHours > $standardHours) {
        return round($workingHours - $standardHours, 2);
    }
    return 0.00;
}
