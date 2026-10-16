<?php
/**
 * ZestFlow - Customer Invoices & Receipts
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_role(ROLE_CUSTOMER);
$user = current_user();

$db = Database::getConnection();
$stmt = $db->prepare("
    SELECT i.*, j.device_brand, j.device_model, j.device_type
    FROM invoices i
    JOIN job_cards j ON i.job_id = j.job_id
    WHERE i.customer_id = :cust_id
    ORDER BY i.created_at DESC
");
$stmt->execute([':cust_id' => $user['id']]);
$invoices = $stmt->fetchAll();

$pageTitle = "My Invoices & Receipts";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= icon('receipt') ?> Billing &amp; Payment Receipts</h3>
            </div>

            <?php if (empty($invoices)): ?>
                <?= empty_state('receipt', 'No invoices generated for your account yet.', 'Invoices appear here once a repair or order is billed.') ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Job ID</th>
                                <th>Device</th>
                                <th>Labor</th>
                                <th>Parts</th>
                                <th>Total Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($invoices as $inv): ?>
                                <tr>
                                    <td><strong class="font-mono"><?= sanitize($inv['invoice_number']) ?></strong></td>
                                    <td><a href="<?= BASE_URL ?>/index.php?job_query=<?= urlencode($inv['job_id']) ?>#tracker" class="font-mono"><?= sanitize($inv['job_id']) ?></a></td>
                                    <td><?= sanitize($inv['device_brand']) ?> <?= sanitize($inv['device_model']) ?></td>
                                    <td><?= format_currency($inv['labor_cost']) ?></td>
                                    <td><?= format_currency($inv['parts_cost']) ?></td>
                                    <td><strong style="color: var(--primary);"><?= format_currency($inv['total_amount']) ?></strong></td>
                                    <td><?= get_invoice_status_badge($inv['payment_status']) ?></td>
                                    <td><?= format_date($inv['created_at']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
