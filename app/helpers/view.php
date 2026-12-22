<?php

/*
|--------------------------------------------------------------------------
| VIEW HELPERS (escaping, formatting, CSRF)
|--------------------------------------------------------------------------
*/

function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatStatus($status)
{
    return ucwords(str_replace('_', ' ', (string) $status));
}

function statusClass($status)
{
    return preg_replace('/[^a-z0-9-]/', '', strtolower(str_replace('_', '-', (string) $status)));
}

function statusPill($status)
{
    return '<span class="pill pill--' . statusClass($status) . '">' . e(formatStatus($status)) . '</span>';
}

function money($amount)
{
    return 'Rs ' . number_format((float) $amount, 0);
}

function formatDate($value, $format = 'd M Y, h:i A')
{
    if (empty($value)) {
        return '—';
    }

    $time = strtotime((string) $value);

    return $time ? date($format, $time) : '—';
}

function timeAgo($value)
{
    $time = strtotime((string) $value);

    if (!$time) {
        return '';
    }

    $seconds = time() - $time;

    if ($seconds < 60) {
        return 'just now';
    }

    if ($seconds < 3600) {
        return floor($seconds / 60) . ' min ago';
    }

    if ($seconds < 86400) {
        return floor($seconds / 3600) . ' h ago';
    }

    return floor($seconds / 86400) . ' d ago';
}

/*
| One CSRF token per session, used by every portal form and every JSON API
| (sent in the X-CSRF-Token header by assets/js/api.js).
*/
function csrf_token()
{
    if (empty($_SESSION['navix_csrf'])) {
        $_SESSION['navix_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['navix_csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid($submitted)
{
    $expected = $_SESSION['navix_csrf'] ?? '';

    return $expected !== '' && is_string($submitted) && hash_equals($expected, $submitted);
}

/*
| Flash messages survive one redirect (Post/Redirect/Get).
*/
function flash($type, $message)
{
    $_SESSION['navix_flash'] = ['type' => $type, 'message' => $message];
}

function take_flash()
{
    $flash = $_SESSION['navix_flash'] ?? null;
    unset($_SESSION['navix_flash']);

    return $flash;
}

/**
 * SLA state -> coloured pill. States: on_time, due_soon, overdue, met, missed, none.
 */
function sla_badge($state)
{
    $map = [
        'on_time'  => ['delivered', 'On time'],
        'due_soon' => ['medium', 'Due soon'],
        'overdue'  => ['failed', 'Overdue'],
        'met'      => ['delivered', 'On time'],
        'missed'   => ['failed', 'Late'],
        'none'     => ['cancelled', '—']
    ];
    $pill = $map[$state] ?? $map['none'];

    if ($state === 'none') {
        return '<span class="muted">—</span>';
    }

    return '<span class="pill pill--' . $pill[0] . '">' . e($pill[1]) . '</span>';
}
