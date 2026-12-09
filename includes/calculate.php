<?php
/**
 * Core attendance calculation logic.
 * Pure function — no side effects, no validation.
 * Validation is handled in index.php before calling this.
 */

function calculateAttendance(
    int $previousTotal,
    int $previousAttended,
    int $newHeld,
    int $newAttended,
    int $target = 75
): ?array {
    $total    = $previousTotal + $newHeld;
    $attended = $previousAttended + $newAttended;

    if ($total === 0) {
        return null;
    }

    $previousPercent = $previousTotal > 0
        ? ($previousAttended / $previousTotal) * 100
        : 0;
    $currentPercent = ($attended / $total) * 100;

    // Safe bunk: how many classes can be missed while staying >= target
    // +1e-10 fixes floating point precision (e.g. 0.9999 -> 1)
    $safeBunk = $target > 0
        ? max(0, (int) floor(($attended * 100 / $target) - $total + 1e-10))
        : 0;

    // Required consecutive attended classes to reach target
    $requiredToReachTarget = 0;
    if ($currentPercent < $target) {
        $requiredToReachTarget = max(
            0,
            (int) ceil(($target * $total - 100 * $attended) / (100 - $target) - 1e-10)
        );
    }

    $status = match (true) {
        $currentPercent >= 90 => 'elite',
        $currentPercent >= 85 => 'excellent',
        $currentPercent >= 80 => 'strong',
        $currentPercent >= 75 => 'safe',
        $currentPercent >= 70 => 'warning',
        $currentPercent >= 60 => 'danger',
        $currentPercent >= 50 => 'critical',
        default               => 'disaster',
    };

    return [
        'previous' => [
            'total'      => $previousTotal,
            'attended'   => $previousAttended,
            'percentage' => number_format($previousPercent, 2),
        ],
        'newClasses' => [
            'held'       => $newHeld,
            'attended'   => $newAttended,
        ],
        'final' => [
            'total'      => $total,
            'attended'   => $attended,
            'percentage' => number_format($currentPercent, 2),
        ],
        'target'               => $target,
        'safeBunk'             => $safeBunk,
        'requiredToReachTarget' => $requiredToReachTarget,
        'status'               => $status,
    ];
}