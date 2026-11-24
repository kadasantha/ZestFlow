<?php
/**
 * ZestFlow - Global Helper Functions
 * 
 * General utility functions for string sanitization, flash messages,
 * currency/date formatting, and UI status badges.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/icons.php';

/**
 * Clean and sanitize string for HTML output (XSS protection)
 */
function sanitize(?string $data): string {
    if ($data === null) return '';
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Format monetary amount with currency symbol
 */
function format_currency(float|int|string $amount): string {
    $num = (float)$amount;
    return CURRENCY_SYMBOL . number_format($num, 2);
}

/**
 * Format datetime into user-friendly format
 */
function format_datetime(?string $datetime, string $format = 'M d, Y h:i A'): string {
    if (!$datetime) return 'N/A';
    try {
        $dt = new DateTime($datetime);
        return $dt->format($format);
    } catch (Exception $e) {
        return $datetime;
    }
}

/**
 * Format date only
 */
function format_date(?string $date, string $format = 'M d, Y'): string {
    if (!$date) return 'N/A';
    try {
        $dt = new DateTime($date);
        return $dt->format($format);
    } catch (Exception $e) {
        return $date;
    }
}

/**
 * Set a session flash message
 */
function set_flash_message(string $type, string $message): void {
    if (!isset($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = [];
    }
    $_SESSION['flash_messages'][] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

/**
 * Get and clear flash messages from session
 */
function get_flash_messages(): array {
    if (!isset($_SESSION['flash_messages']) || empty($_SESSION['flash_messages'])) {
        return [];
    }
    $messages = $_SESSION['flash_messages'];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/**
 * Render Flash Messages as Dismissible Alert Badges
 */
function render_flash_messages(): string {
    $messages = get_flash_messages();
    if (empty($messages)) return '';

    $html = '<div class="flash-messages-container" style="margin-bottom: 1.5rem;">';
    foreach ($messages as $msg) {
        $type = sanitize($msg['type']);
        // Escape everything, but without double-encoding values that callers already
        // sanitized (so "&amp;" stays "&"), then re-allow only the <strong> emphasis tag.
        $text = htmlspecialchars(trim($msg['message']), ENT_QUOTES, 'UTF-8', false);
        $text = str_replace(['&lt;strong&gt;', '&lt;/strong&gt;'], ['<strong>', '</strong>'], $text);
        $icon = match($type) {
            'success' => icon('check-circle'),
            'danger'  => icon('x-circle'),
            'warning' => icon('alert-triangle'),
            default   => icon('info')
        };
        $html .= sprintf(
            '<div class="alert alert-%s">
                <span class="alert-icon">%s</span>
                <span class="alert-text">%s</span>
                <button type="button" class="alert-close" onclick="this.parentElement.remove();">&times;</button>
            </div>',
            $type,
            $icon,
            $text
        );
    }
    $html .= '</div>';
    return $html;
}

/**
 * Render a centred empty-state block (icon + message) for lists with no rows
 */
function empty_state(string $iconName, string $message, string $hint = ''): string {
    return sprintf(
        '<div class="empty-state"><div class="empty-state-icon">%s</div><p class="empty-state-title">%s</p>%s</div>',
        icon($iconName, 22),
        sanitize($message),
        $hint !== '' ? '<p class="empty-state-hint">' . sanitize($hint) . '</p>' : ''
    );
}

/**
 * Render the Cart -> Checkout -> Confirmation step indicator for the shop flow
 */
function checkout_steps(int $current): string {
    $steps = ['Cart', 'Checkout', 'Confirmation'];
    $html = '<ol class="checkout-steps">';
    foreach ($steps as $i => $label) {
        $n = $i + 1;
        $state = $n < $current ? 'done' : ($n === $current ? 'current' : '');
        $marker = $n < $current ? icon('check', 14) : $n;
        $html .= sprintf('<li class="%s"><span class="checkout-step-num">%s</span>%s</li>', $state, $marker, $label);
    }
    return $html . '</ol>';
}

/**
 * Generate HTML Status Badge for Job Cards
 */
function get_job_status_badge(string $status): string {
    $badgeClass = match($status) {
        'Received'          => 'badge-secondary',
        'Diagnostic'        => 'badge-warning',
        'Awaiting Approval' => 'badge-info',
        'In-Repair'         => 'badge-primary',
        'Ready for Pickup'  => 'badge-success',
        'Completed'         => 'badge-dark',
        'Cancelled'         => 'badge-danger',
        default             => 'badge-secondary'
    };

    return sprintf(
        '<span class="badge %s"><span class="badge-dot"></span>%s</span>',
        $badgeClass,
        sanitize($status)
    );
}

/**
 * Generate HTML Status Badge for Appointments
 */
function get_appointment_status_badge(string $status): string {
    $badgeClass = match($status) {
        'Pending'   => 'badge-warning',
        'Confirmed' => 'badge-info',
        'Completed' => 'badge-dark',
        'Cancelled' => 'badge-danger',
        default     => 'badge-secondary'
    };

    return sprintf(
        '<span class="badge %s"><span class="badge-dot"></span>%s</span>',
        $badgeClass,
        sanitize($status)
    );
}

/**
 * Generate HTML Status Badge for Invoices
 */
function get_invoice_status_badge(string $status): string {
    $badgeClass = match($status) {
        'Paid'      => 'badge-success',
        'Unpaid'    => 'badge-danger',
        'Partial'   => 'badge-warning',
        'Cancelled' => 'badge-dark',
        default     => 'badge-secondary'
    };

    return sprintf(
        '<span class="badge %s"><span class="badge-dot"></span>%s</span>',
        $badgeClass,
        sanitize($status)
    );
}

/**
 * Safe redirect helper
 */
function redirect(string $path): void {
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        header("Location: " . $path);
    } else {
        header("Location: " . BASE_URL . '/' . ltrim($path, '/'));
    }
    exit;
}

/**
 * Check if the current page URL matches the given path (for active nav links)
 */
function is_active_route(string $route): string {
    $currentUri = $_SERVER['REQUEST_URI'] ?? '';
    return (strpos($currentUri, $route) !== false) ? 'active' : '';
}

/**
 * Generate a unique reference ID in the app's PREFIX-YYYYMMDD-XXXXXX format
 * (e.g. JOB-20260914-A1B2C3, ORD-20260914-C3D4E5). Six hex characters give
 * 16.7M combinations per day, so same-day collisions are practically impossible.
 */
function generate_reference_id(string $prefix): string {
    $datePrefix = strtoupper($prefix) . '-' . date('Ymd') . '-';
    $randomSuffix = strtoupper(bin2hex(random_bytes(3)));
    return $datePrefix . $randomSuffix;
}

/**
 * Generate HTML Status Badge for Shop Orders
 */
function get_order_status_badge(string $status): string {
    $badgeClass = match($status) {
        'Pending'          => 'badge-warning',
        'Processing'       => 'badge-info',
        'Ready for Pickup' => 'badge-primary',
        'Shipped'          => 'badge-primary',
        'Delivered'        => 'badge-success',
        'Completed'        => 'badge-dark',
        'Cancelled'        => 'badge-danger',
        default            => 'badge-secondary'
    };

    return sprintf(
        '<span class="badge %s"><span class="badge-dot"></span>%s</span>',
        $badgeClass,
        sanitize($status)
    );
}

/**
 * Generate HTML Status Badge for Technician Payout Requests
 */
function get_payout_status_badge(string $status): string {
    $badgeClass = match($status) {
        'Pending'  => 'badge-warning',
        'Approved' => 'badge-info',
        'Paid'     => 'badge-success',
        'Rejected' => 'badge-danger',
        default    => 'badge-secondary'
    };

    return sprintf(
        '<span class="badge %s"><span class="badge-dot"></span>%s</span>',
        $badgeClass,
        sanitize($status)
    );
}
