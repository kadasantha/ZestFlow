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

$pageTitle = "Hardware Sales & 5-Stage Repair Tracking";
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="hero-bg-grid"></div>
    <div class="hero-glow hero-glow-1"></div>
    <div class="hero-glow hero-glow-2"></div>

    <div class="container">
        <div class="hero-layout">
            <!-- Left: Copy & CTAs -->
            <div class="animate-fade-in">
                <div class="hero-eyebrow">
                    <span class="hero-eyebrow-dot"></span>
                    <span class="hero-eyebrow-text">Shop &amp; Repair, All in One Place</span>
                </div>

                <h1 class="hero-title">
                    Premium Hardware, <span class="gradient-text">Repaired &amp; Sold</span> with Total Transparency.
                </h1>

                <p class="hero-subtitle">
                    Shop laptops, desktops &amp; accessories, or drop off a device for repair — track every diagnostic step live, approve quotes online, and pay cash on delivery or pickup.
                </p>

                <div class="hero-cta-row">
                    <a href="<?= BASE_URL ?>/shop/index.php" class="btn btn-primary btn-lg">
                        🛍️ Shop Now
                    </a>
                    <a href="#tracker" class="btn btn-accent btn-lg">
                        🔍 Track Repair Status
                    </a>
                    <?php if (is_logged_in()): ?>
                        <a href="<?= BASE_URL ?>/customer/book-appointment.php" class="btn btn-outline btn-lg">
                            📅 Book Service
                        </a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-outline btn-lg">
                            ⚡ Create Account
                        </a>
                    <?php endif; ?>
                </div>

                <div class="hero-badge-row">
                    <span class="hero-trust-badge">🛡️ 90-Day Repair Warranty</span>
                    <span class="hero-trust-badge">🚚 Pickup &amp; Delivery</span>
                    <span class="hero-trust-badge">🔧 Certified Technicians</span>
                    <span class="hero-trust-badge">💳 Cash on Delivery</span>
                </div>

                <div class="hero-stats-row">
                    <div>
                        <div class="hero-stat-value">5-Stage</div>
                        <div class="hero-stat-label">Transparent Repair Process</div>
                    </div>
                    <div>
                        <div class="hero-stat-value">100%</div>
                        <div class="hero-stat-label">Diagnostic Transparency</div>
                    </div>
                    <div>
                        <div class="hero-stat-value">COD</div>
                        <div class="hero-stat-label">Pay on Pickup or Delivery</div>
                    </div>
                </div>
            </div>

            <!-- Right: Floating Visual Composition -->
            <div class="hero-visual">
                <div class="hero-visual-glow"></div>

                <div class="hero-device-card">
                    <span style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--text-muted); font-weight: 700;">Live Repair Tracker</span>
                    <div class="hero-device-screen">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span class="font-mono" style="font-size: 0.85rem; color: #FFF;">JOB-20260914-A1B2</span>
                            <span class="badge badge-primary" style="font-size: 0.65rem;">In-Repair</span>
                        </div>
                        <div class="hero-mini-tracker">
                            <div class="hero-mini-dot done"></div>
                            <div class="hero-mini-dot done"></div>
                            <div class="hero-mini-dot done"></div>
                            <div class="hero-mini-dot"></div>
                            <div class="hero-mini-dot"></div>
                        </div>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 0.8rem; color: var(--text-secondary);">Dell XPS 15 9500</span>
                        <strong style="font-size: 0.9rem; color: var(--primary);">$97.00</strong>
                    </div>
                </div>

                <div class="hero-float-card hero-float-card-1">
                    <div class="hero-float-icon" style="background: var(--status-success-bg); color: var(--status-success);">🛒</div>
                    <div>
                        <div style="font-size: 0.78rem; font-weight: 600; color: #FFF;">ZestBook Pro 14"</div>
                        <div style="font-size: 0.78rem; color: var(--primary); font-weight: 700;">$1,099.00</div>
                    </div>
                </div>

                <div class="hero-float-card hero-float-card-2">
                    <div class="hero-float-icon" style="background: rgba(0, 210, 255, 0.12); color: var(--primary);">🔧</div>
                    <div>
                        <div style="font-size: 0.78rem; font-weight: 600; color: #FFF;">Certified Technician</div>
                        <div style="font-size: 0.72rem; color: var(--text-muted);">Verified &amp; Insured</div>
                    </div>
                </div>

                <div class="hero-float-card hero-float-card-3">
                    <div class="hero-float-icon" style="background: var(--status-warning-bg); color: var(--status-warning);">🛡️</div>
                    <div>
                        <div style="font-size: 0.78rem; font-weight: 600; color: #FFF;">90-Day Warranty</div>
                        <div style="font-size: 0.72rem; color: var(--text-muted);">On every repair job</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Live Repair Search & Tracker Widget Section -->
<section id="tracker" style="padding: 2.5rem 0 4rem 0;">
    <div class="container" style="max-width: 960px;">
        <div class="card animate-fade-in" style="padding: 2.5rem; border-color: rgba(0, 210, 255, 0.3); box-shadow: 0 15px 40px -10px rgba(0,0,0,0.6);">
            <div style="text-align: center; margin-bottom: 2rem;">
                <h3 style="font-size: 1.75rem; margin-bottom: 0.5rem;">
                    Live Repair <span class="gradient-text">Status Tracker</span>
                </h3>
                <p style="color: var(--text-secondary); font-size: 0.95rem;">
                    Enter your <strong>Job ID</strong> (e.g. <code>JOB-20260901-0001</code>) or <strong>Device Serial Number</strong>
                </p>
            </div>

            <!-- Search Form -->
            <form action="<?= BASE_URL ?>/index.php#tracker" method="GET" style="margin-bottom: 1.5rem;">
                <div style="display: flex; gap: 0.75rem; max-width: 640px; margin: 0 auto;">
                    <input type="text" name="job_query" class="form-control" placeholder="e.g. JOB-20260901-0001 or SN-DELL-8849201" value="<?= sanitize($searchQuery) ?>" required style="font-size: 1.05rem; padding: 0.85rem 1.25rem;">
                    <button type="submit" class="btn btn-primary" style="padding: 0 1.75rem;">
                        Search
                    </button>
                </div>
            </form>

            <?php if (!empty($searchError)): ?>
                <div class="alert alert-warning" style="max-width: 640px; margin: 0 auto;">
                    <span class="alert-icon">⚠</span>
                    <span class="alert-text"><?= $searchError ?></span>
                </div>
            <?php endif; ?>

            <!-- Searched Job Result Card -->
            <?php if ($searchedJob): ?>
                <?php
                    $stages = ['Received', 'Diagnostic', 'Awaiting Approval', 'In-Repair', 'Ready for Pickup'];
                    $currentStatus = $searchedJob['status'];
                    $currentIndex = array_search($currentStatus, $stages);
                    if ($currentIndex === false) {
                        $currentIndex = ($currentStatus === 'Completed') ? 5 : 0;
                    }
                    $progressPct = min(100, max(0, ($currentIndex / 4) * 100));
                ?>
                <div style="margin-top: 2rem; padding: 2rem; background: rgba(9, 13, 22, 0.75); border-radius: var(--radius-md); border: 1px solid var(--border-glass);">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
                        <div>
                            <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--text-muted); font-weight: 700;">
                                Job Card Reference
                            </span>
                            <h4 style="font-size: 1.4rem; color: #FFF; font-family: var(--font-mono); margin-top: 0.2rem;">
                                <?= sanitize($searchedJob['job_id']) ?>
                            </h4>
                            <div style="font-size: 0.9rem; color: var(--text-secondary); margin-top: 0.25rem;">
                                Device: <strong><?= sanitize($searchedJob['device_brand']) ?> <?= sanitize($searchedJob['device_model']) ?></strong> (<?= sanitize($searchedJob['device_type']) ?>)
                            </div>
                        </div>
                        <div>
                            <?= get_job_status_badge($searchedJob['status']) ?>
                        </div>
                    </div>

                    <!-- 5-Stage Tracker Visualizer -->
                    <div class="repair-tracker">
                        <div class="tracker-line">
                            <div class="tracker-line-progress" style="width: <?= $progressPct ?>%;"></div>
                        </div>
                        
                        <div class="tracker-step <?= $currentIndex >= 0 ? ($currentIndex == 0 ? 'active' : 'completed') : '' ?>">
                            <div class="tracker-icon">📥</div>
                            <span class="tracker-label">1. Received</span>
                        </div>
                        <div class="tracker-step <?= $currentIndex >= 1 ? ($currentIndex == 1 ? 'active' : 'completed') : '' ?>">
                            <div class="tracker-icon">🔬</div>
                            <span class="tracker-label">2. Diagnostic</span>
                        </div>
                        <div class="tracker-step <?= $currentIndex >= 2 ? ($currentIndex == 2 ? 'active' : 'completed') : '' ?>">
                            <div class="tracker-icon">📋</div>
                            <span class="tracker-label">3. Approval</span>
                        </div>
                        <div class="tracker-step <?= $currentIndex >= 3 ? ($currentIndex == 3 ? 'active' : 'completed') : '' ?>">
                            <div class="tracker-icon">⚙️</div>
                            <span class="tracker-label">4. In-Repair</span>
                        </div>
                        <div class="tracker-step <?= $currentIndex >= 4 ? 'completed' : '' ?>">
                            <div class="tracker-icon">✅</div>
                            <span class="tracker-label">5. Ready</span>
                        </div>
                    </div>

                    <!-- Job Diagnostic & Quote Information -->
                    <div class="grid grid-cols-2" style="gap: 1.25rem; margin-top: 2rem;">
                        <div style="padding: 1rem; background: rgba(255,255,255,0.02); border-radius: var(--radius-sm); border: 1px solid var(--border-glass);">
                            <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Reported Issue</span>
                            <p style="font-size: 0.9rem; color: var(--text-primary); margin-top: 0.25rem;">
                                <?= sanitize($searchedJob['reported_issue']) ?>
                            </p>
                        </div>
                        <div style="padding: 1rem; background: rgba(255,255,255,0.02); border-radius: var(--radius-sm); border: 1px solid var(--border-glass);">
                            <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Technician Diagnostic Notes</span>
                            <p style="font-size: 0.9rem; color: var(--text-primary); margin-top: 0.25rem;">
                                <?= !empty($searchedJob['diagnostic_notes']) ? sanitize($searchedJob['diagnostic_notes']) : 'Diagnosis in progress by service technician.' ?>
                            </p>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid var(--border-glass);">
                        <div>
                            <span style="font-size: 0.8rem; color: var(--text-secondary);">Intake Timestamp:</span>
                            <strong style="font-size: 0.85rem; color: #FFF; margin-left: 0.35rem;"><?= format_datetime($searchedJob['received_at']) ?></strong>
                        </div>
                        <div>
                            <span style="font-size: 0.8rem; color: var(--text-secondary);">Estimated Cost:</span>
                            <strong style="font-size: 1.1rem; color: var(--primary); margin-left: 0.35rem;">
                                <?= $searchedJob['estimated_cost'] ? format_currency($searchedJob['estimated_cost']) : 'Calculating...' ?>
                            </strong>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- 5-Stage Repair Process Section -->
<section id="services" style="padding: 3.5rem 0; background: rgba(16, 22, 38, 0.4); border-top: 1px solid var(--border-glass); border-bottom: 1px solid var(--border-glass);">
    <div class="container">
        <div style="text-align: center; margin-bottom: 3rem;">
            <span style="font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--primary);">
                Standard Operating Procedure
            </span>
            <h2 style="margin-top: 0.4rem;">The ZestFlow <span class="gradient-text">5-Stage Repair Workflow</span></h2>
            <p style="color: var(--text-secondary); max-width: 600px; margin: 0.5rem auto 0 auto;">
                Every device brought into our workshop passes through rigorous quality checkpoints
            </p>
        </div>

        <div class="grid grid-cols-5" style="gap: 1.25rem;">
            <div class="card" style="padding: 1.75rem 1.5rem; text-align: center;">
                <div class="icon-circle">📥</div>
                <h4 style="font-size: 1.05rem; margin-bottom: 0.35rem;">1. Intake</h4>
                <p style="font-size: 0.825rem; color: var(--text-secondary);">
                    Physical inspection, serial logging, and issue registration into system.
                </p>
            </div>
            <div class="card" style="padding: 1.75rem 1.5rem; text-align: center;">
                <div class="icon-circle">🔬</div>
                <h4 style="font-size: 1.05rem; margin-bottom: 0.35rem;">2. Diagnostic</h4>
                <p style="font-size: 0.825rem; color: var(--text-secondary);">
                    Component-level stress testing, teardown, and root cause diagnosis.
                </p>
            </div>
            <div class="card" style="padding: 1.75rem 1.5rem; text-align: center;">
                <div class="icon-circle">📋</div>
                <h4 style="font-size: 1.05rem; margin-bottom: 0.35rem;">3. Quote Approval</h4>
                <p style="font-size: 0.825rem; color: var(--text-secondary);">
                    Transparent parts breakdown &amp; labor quote sent for client approval.
                </p>
            </div>
            <div class="card" style="padding: 1.75rem 1.5rem; text-align: center;">
                <div class="icon-circle">⚙️</div>
                <h4 style="font-size: 1.05rem; margin-bottom: 0.35rem;">4. In-Repair</h4>
                <p style="font-size: 0.825rem; color: var(--text-secondary);">
                    OEM replacement parts installation, ultrasonic cleaning &amp; soldering.
                </p>
            </div>
            <div class="card" style="padding: 1.75rem 1.5rem; text-align: center;">
                <div class="icon-circle">✅</div>
                <h4 style="font-size: 1.05rem; margin-bottom: 0.35rem;">5. Ready for Pickup</h4>
                <p style="font-size: 0.825rem; color: var(--text-secondary);">
                    Final QA benchmark, invoice generated, and customer notified.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Shop Teaser Section -->
<?php if (!empty($featuredProducts)): ?>
<section style="padding: 3.5rem 0;">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <span style="font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--primary);">
                    New Arrivals
                </span>
                <h2 style="margin-top: 0.4rem;">Shop <span class="gradient-text">Laptops, Desktops &amp; Accessories</span></h2>
            </div>
            <a href="<?= BASE_URL ?>/shop/index.php" class="btn btn-outline">Browse All Products →</a>
        </div>

        <div class="grid grid-cols-4">
            <?php foreach ($featuredProducts as $p): ?>
                <a href="<?= BASE_URL ?>/shop/product.php?id=<?= $p['product_id'] ?>" class="product-card">
                    <div class="product-card-image">
                        <img src="<?= BASE_URL ?>/assets/images/<?= sanitize($p['image_path'] ?: 'products/accessory.jpg') ?>" alt="<?= sanitize($p['name']) ?>">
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
