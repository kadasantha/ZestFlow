<?php
/**
 * ZestFlow - Public Landing Page & Live Repair Tracker
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$searchQuery = trim($_GET['job_query'] ?? '');
$searchedJob = null;
$searchError = '';

if (!empty($searchQuery)) {
    try {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT j.*, u.full_name AS customer_name
            FROM job_cards j
            JOIN users u ON j.customer_id = u.user_id
            WHERE j.job_id = :job_id OR j.serial_number = :serial_num
            LIMIT 1
        ");
        $stmt->execute([
            ':job_id'      => $searchQuery,
            ':serial_num'  => $searchQuery
        ]);
        $searchedJob = $stmt->fetch();

        if (!$searchedJob) {
            $searchError = "No repair record found matching '<strong>" . sanitize($searchQuery) . "</strong>'. Please check your Job ID or Serial Number.";
        }
    } catch (PDOException $e) {
        $searchError = "Database search error: " . $e->getMessage();
    }
}

$featuredProducts = Database::getConnection()->query("SELECT * FROM products WHERE is_active = 1 ORDER BY created_at DESC LIMIT 4")->fetchAll();

// Icon + short label for each of the 6 visible tracker stages
$stageSteps = [
    ['inbox',          'Received'],
    ['activity',       'Diagnostic'],
    ['clipboard-list', 'Approval'],
    ['settings',       'In-Repair'],
    ['check-circle',   'Ready'],
    ['shield-check',   'Completed'],
];

$pageTitle = "Hardware Sales & 6-Stage Repair Tracking";
require_once __DIR__ . '/includes/header.php';
?>

<?php
// Hero slides: banner art lives in assets/images/hero/ (1920x760, products on the right, left side kept dark for copy)
$bookUrl = is_logged_in() ? BASE_URL . '/customer/book-appointment.php' : BASE_URL . '/auth/register.php';
$heroSlides = [
    [
        'image'   => 'hero-shop.webp',
        'eyebrow' => 'Gaming laptops in stock',
        'title'   => 'Play harder on <span class="text-brand">RTX 4060</span> laptops.',
        'text'    => 'ASUS ROG, MSI and more, ready to take home today. Pay cash on delivery or at pickup.',
        'ctas'    => [
            ['Shop Laptops', BASE_URL . '/shop/index.php?category=Laptop', 'btn-primary', 'shopping-bag'],
            ['Browse All Products', BASE_URL . '/shop/index.php', 'btn-secondary', null],
        ],
    ],
    [
        'image'   => 'hero-repair.webp',
        'eyebrow' => 'Repair workshop',
        'title'   => 'Expert repairs, <span class="text-brand">down to the component.</span>',
        'text'    => 'Certified technicians diagnose the real fault, quote it upfront, and only start once you approve.',
        'ctas'    => [
            ['Book a Repair', $bookUrl, 'btn-primary', 'calendar'],
            ['How It Works', '#services', 'btn-secondary', null],
        ],
    ],
    [
        'image'   => 'hero-tracking.webp',
        'eyebrow' => 'Live repair tracking',
        'title'   => 'Follow your repair <span class="text-brand">from intake to pickup.</span>',
        'text'    => 'Every job moves through six visible stages. Check the status any time with your Job ID.',
        'ctas'    => [
            ['Track a Repair', '#tracker', 'btn-primary', 'search'],
            ['Book a Repair', $bookUrl, 'btn-secondary', null],
        ],
    ],
    [
        'image'   => 'hero-upgrades.webp',
        'eyebrow' => 'Upgrades & components',
        'title'   => 'More speed with <span class="text-brand">DDR5 &amp; NVMe</span> upgrades.',
        'text'    => 'RAM kits, Gen4 SSDs and full builds from trusted brands, with workshop support behind every part.',
        'ctas'    => [
            ['Shop Components', BASE_URL . '/shop/index.php?category=RAM', 'btn-primary', 'cpu'],
            ['Browse Storage', BASE_URL . '/shop/index.php?category=Storage', 'btn-secondary', null],
        ],
    ],
];
?>

<!-- Hero Slider -->
<section class="hero-slider" aria-roledescription="carousel" aria-label="Featured" data-interval="6000">
    <div class="hero-slides">
        <?php foreach ($heroSlides as $i => $slide): ?>
            <div class="hero-slide <?= $i === 0 ? 'is-active' : '' ?>" role="group" aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= count($heroSlides) ?>" <?= $i === 0 ? '' : 'aria-hidden="true"' ?>>
                <img class="hero-slide-img" src="<?= BASE_URL ?>/assets/images/hero/<?= $slide['image'] ?>" alt="" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
                <div class="hero-slide-shade"></div>
                <div class="container hero-slide-inner">
                    <div class="hero-copy">
                        <span class="hero-eyebrow"><span class="hero-eyebrow-dot"></span><?= $slide['eyebrow'] ?></span>
                        <?php $tag = $i === 0 ? 'h1' : 'h2'; ?>
                        <<?= $tag ?> class="hero-title"><?= $slide['title'] ?></<?= $tag ?>>
                        <p class="hero-subtitle"><?= $slide['text'] ?></p>
                        <div class="hero-cta-row">
                            <?php foreach ($slide['ctas'] as [$label, $href, $cls, $ic]): ?>
                                <a href="<?= $href ?>" class="btn <?= $cls ?> btn-lg" <?= $i === 0 ? '' : 'tabindex="-1"' ?>><?= $ic ? icon($ic) . ' ' : '' ?><?= $label ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Controls -->
    <div class="container hero-controls">
        <div class="hero-dots" role="tablist" aria-label="Choose slide">
            <?php foreach ($heroSlides as $i => $slide): ?>
                <button type="button" class="hero-dot <?= $i === 0 ? 'is-active' : '' ?>" role="tab" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" aria-label="Show slide <?= $i + 1 ?>" data-slide="<?= $i ?>"><span class="hero-dot-fill"></span></button>
            <?php endforeach; ?>
        </div>
        <div class="hero-arrows">
            <button type="button" class="hero-arrow" data-dir="-1" aria-label="Previous slide"><?= icon('arrow-left') ?></button>
            <button type="button" class="hero-arrow" data-dir="1" aria-label="Next slide"><?= icon('arrow-right') ?></button>
        </div>
    </div>
</section>

<!-- Trust strip -->
<section class="trust-strip">
    <div class="container trust-strip-inner">
        <span class="trust-item"><?= icon('shield-check') ?><span><strong>90-day warranty</strong> on every repair</span></span>
        <span class="trust-item"><?= icon('wrench') ?><span><strong>Certified</strong> technicians</span></span>
        <span class="trust-item"><?= icon('truck') ?><span><strong>Pickup</strong> or home delivery</span></span>
        <span class="trust-item"><?= icon('banknote') ?><span><strong>Cash</strong> on delivery</span></span>
    </div>
</section>

<script src="<?= BASE_URL ?>/assets/js/hero-slider.js" defer></script>

<!-- Live Repair Search & Tracker Widget Section -->
<section id="tracker" class="section" style="padding-bottom: 3.5rem;">
    <div class="container" style="max-width: 920px;">
        <div class="section-head" style="margin-bottom: 1.75rem;">
            <span class="eyebrow">Repair Status</span>
            <h2>Track your repair</h2>
            <p>Enter your <strong>Job ID</strong> (e.g. <code>JOB-20260901-0001</code>) or the device <strong>serial number</strong>.</p>
        </div>

        <div class="tracker-panel animate-fade-in">
            <!-- Search Form -->
            <form action="<?= BASE_URL ?>/index.php#tracker" method="GET">
                <div class="tracker-search">
                    <div class="input-icon-wrap">
                        <?= icon('search') ?>
                        <input type="text" name="job_query" class="form-control" placeholder="JOB-20260901-0001 or SN-DELL-8849201" value="<?= sanitize($searchQuery) ?>" required aria-label="Job ID or serial number">
                    </div>
                    <button type="submit" class="btn btn-primary">Track Status</button>
                </div>
            </form>

            <?php if (!empty($searchError)): ?>
                <div class="alert alert-warning" style="margin: 1.25rem 0 0;">
                    <span class="alert-icon"><?= icon('alert-triangle') ?></span>
                    <span class="alert-text"><?= $searchError ?></span>
                </div>
            <?php endif; ?>

            <!-- Searched Job Result Card -->
            <?php if ($searchedJob): ?>
                <?php
                    $stages = ['Received', 'Diagnostic', 'Awaiting Approval', 'In-Repair', 'Ready for Pickup', 'Completed'];
                    $lastStage = count($stages) - 1;
                    $currentStatus = $searchedJob['status'];
                    $currentIndex = array_search($currentStatus, $stages);
                    if ($currentIndex === false) {
                        $currentIndex = 0; // Cancelled
                    }
                    $progressPct = min(100, max(0, ($currentIndex / $lastStage) * 100));
                ?>
                <div class="job-result">
                    <div class="job-result-head">
                        <div>
                            <span class="meta-label">Job Card Reference</span>
                            <h4 class="font-mono" style="font-size: 1.2rem; margin-top: 0.2rem;"><?= sanitize($searchedJob['job_id']) ?></h4>
                            <div style="font-size: 0.875rem; color: var(--text-secondary); margin-top: 0.2rem;">
                                <?= sanitize($searchedJob['device_brand']) ?> <?= sanitize($searchedJob['device_model']) ?> &middot; <?= sanitize($searchedJob['device_type']) ?>
                            </div>
                        </div>
                        <div><?= get_job_status_badge($searchedJob['status']) ?></div>
                    </div>

                    <div class="job-result-body">
                        <!-- 6-Stage Tracker Visualizer (final stage only ever shows as completed) -->
                        <div class="repair-tracker">
                            <div class="tracker-line">
                                <div class="tracker-line-progress" style="width: <?= $progressPct ?>%;"></div>
                            </div>
                            <?php foreach ($stageSteps as $i => [$stepIcon, $stepLabel]): ?>
                                <?php
                                    $stepState = '';
                                    if ($currentIndex > $i || ($i === $lastStage && $currentIndex >= $lastStage)) {
                                        $stepState = 'completed';
                                    } elseif ($currentIndex === $i) {
                                        $stepState = 'active';
                                    }
                                ?>
                                <div class="tracker-step <?= $stepState ?>">
                                    <div class="tracker-icon"><?= icon($stepIcon) ?></div>
                                    <span class="tracker-label"><?= $i + 1 ?>. <?= $stepLabel ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($currentStatus === 'Awaiting Approval' && !(int)$searchedJob['customer_approved']): ?>
                            <div class="alert alert-info">
                                <span class="alert-icon"><?= icon('info') ?></span>
                                <span class="alert-text">Your quote is ready. <a href="<?= BASE_URL ?>/customer/dashboard.php"><strong>Log in to your customer portal</strong></a> to approve or reject it.</span>
                            </div>
                        <?php endif; ?>

                        <!-- Job Diagnostic & Quote Information -->
                        <div class="grid grid-cols-2" style="gap: 1rem;">
                            <div class="meta-box">
                                <span class="meta-label">Reported Issue</span>
                                <p><?= sanitize($searchedJob['reported_issue']) ?></p>
                            </div>
                            <div class="meta-box">
                                <span class="meta-label">Technician Diagnostic Notes</span>
                                <p><?= !empty($searchedJob['diagnostic_notes']) ? sanitize($searchedJob['diagnostic_notes']) : 'Diagnosis in progress by service technician.' ?></p>
                            </div>
                        </div>

                        <div class="job-result-foot">
                            <div>
                                Received <strong style="color: var(--text-primary); margin-left: 0.25rem;"><?= format_datetime($searchedJob['received_at']) ?></strong>
                            </div>
                            <div>
                                Estimated cost
                                <strong style="font-size: 1.05rem; color: var(--text-primary); margin-left: 0.35rem;">
                                    <?= $searchedJob['estimated_cost'] ? format_currency($searchedJob['estimated_cost']) : 'Pending diagnosis' ?>
                                </strong>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- 5-Stage Repair Process Section -->
<section id="services" class="section section-alt">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Standard Operating Procedure</span>
            <h2>The 6-stage repair workflow</h2>
            <p>Every device that enters the workshop passes the same documented quality checkpoints, and you can see each one.</p>
        </div>

        <?php
        $processSteps = [
            ['inbox',          'Intake',           'Physical inspection, serial logging and issue registration in the system.'],
            ['activity',       'Diagnostic',       'Component-level stress testing, teardown and root-cause diagnosis.'],
            ['clipboard-list', 'Quote Approval',   'Itemised parts and labour quote sent to you for approval before work begins.'],
            ['settings',       'In-Repair',        'OEM replacement parts installed, ultrasonic cleaning and micro-soldering.'],
            ['check-circle',   'Ready for Pickup', 'Final QA benchmark, invoice generated and customer notified.'],
            ['shield-check',   'Completed',        'Device handed back, payment settled and the job closed under warranty.'],
        ];
        ?>
        <div class="process-grid">
            <?php foreach ($processSteps as $i => [$stepIcon, $stepTitle, $stepText]): ?>
                <div class="process-step">
                    <span class="process-step-num">STAGE 0<?= $i + 1 ?></span>
                    <div class="icon-circle"><?= icon($stepIcon) ?></div>
                    <h4><?= $stepTitle ?></h4>
                    <p><?= $stepText ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="grid grid-cols-3" style="margin-top: 3rem; gap: 2rem;">
            <div class="feature-tile">
                <div class="icon-circle" style="margin: 0;"><?= icon('file-text') ?></div>
                <div>
                    <h4>Transparent quotes</h4>
                    <p>Nothing is repaired until you approve an itemised quote online.</p>
                </div>
            </div>
            <div class="feature-tile">
                <div class="icon-circle" style="margin: 0;"><?= icon('shield-check') ?></div>
                <div>
                    <h4>Warranty on every job</h4>
                    <p>All repairs are covered by a 90-day parts and labour warranty.</p>
                </div>
            </div>
            <div class="feature-tile">
                <div class="icon-circle" style="margin: 0;"><?= icon('banknote') ?></div>
                <div>
                    <h4>Pay when it's done</h4>
                    <p>Settle in cash on pickup or delivery, so there's nothing to pay up front.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Shop Teaser Section -->
<?php if (!empty($featuredProducts)): ?>
<section class="section">
    <div class="container">
        <div class="section-head-split">
            <div>
                <span class="eyebrow">New Arrivals</span>
                <h2>Laptops, desktops &amp; accessories</h2>
            </div>
            <a href="<?= BASE_URL ?>/shop/index.php" class="btn btn-outline">Browse all products <?= icon('arrow-right') ?></a>
        </div>

        <div class="grid grid-cols-4">
            <?php foreach ($featuredProducts as $p): ?>
                <a href="<?= BASE_URL ?>/shop/product.php?id=<?= $p['product_id'] ?>" class="product-card">
                    <div class="product-card-image">
                        <img src="<?= BASE_URL ?>/assets/images/<?= sanitize($p['image_path'] ?: 'products/accessory.jpg') ?>" alt="<?= sanitize($p['name']) ?>" loading="lazy">
                    </div>
                    <div class="product-card-body">
                        <span class="badge badge-secondary" style="align-self: flex-start;"><?= sanitize($p['category']) ?></span>
                        <div class="product-card-title"><?= sanitize($p['name']) ?></div>
                        <div class="product-card-price"><?= format_currency($p['price']) ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Call to Action -->
<section class="section" style="padding-top: 0;">
    <div class="container">
        <div class="cta-band">
            <div>
                <h3>Device acting up?</h3>
                <p>Book a drop-off slot and follow the repair from intake to pickup.</p>
            </div>
            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <?php if (is_logged_in()): ?>
                    <a href="<?= BASE_URL ?>/customer/book-appointment.php" class="btn btn-primary btn-lg"><?= icon('calendar') ?> Book a Repair</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-lg">Create Free Account</a>
                    <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-chrome btn-lg">Sign In</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
