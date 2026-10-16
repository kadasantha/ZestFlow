<?php
/**
 * ZestFlow - Admin Invoices & Billing Management
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_role(ROLE_ADMIN);
$db = Database::getConnection();

$invoices = $db->query("
    SELECT i.*, u.full_name AS customer_name, j.device_brand, j.device_model
    FROM invoices i
    JOIN users u ON i.customer_id = u.user_id
    JOIN job_cards j ON i.job_id = j.job_id
    ORDER BY i.created_at DESC
")->fetchAll();

$pageTitle = "Invoices & Billing Ledger";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= icon('credit-card') ?> Billing &amp; Invoices Ledger</h3>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Job Card</th>
                            <th>Customer</th>
                            <th>Device</th>
                            <th>Labor</th>
                            <th>Parts</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Payment Method</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invoices as $inv): ?>
                            <tr>
                                <td><strong class="font-mono"><?= sanitize($inv['invoice_number']) ?></strong></td>
                                <td><a href="<?= BASE_URL ?>/index.php?job_query=<?= urlencode($inv['job_id']) ?>#tracker" class="font-mono" target="_blank"><?= sanitize($inv['job_id']) ?></a></td>
                                <td><?= sanitize($inv['customer_name']) ?></td>
                                <td><?= sanitize($inv['device_brand']) ?> <?= sanitize($inv['device_model']) ?></td>
                                <td><?= format_currency($inv['labor_cost']) ?></td>
                                <td><?= format_currency($inv['parts_cost']) ?></td>
                                <td><strong style="color: var(--primary);"><?= format_currency($inv['total_amount']) ?></strong></td>
                                <td><?= get_invoice_status_badge($inv['payment_status']) ?></td>
                                <td><?= sanitize($inv['payment_method'] ?? 'Unpaid') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
