<?php
/**
 * ZestFlow - Global Page Footer Template
 * Full footer on public pages; portal pages (.app-wrapper) collapse it to the bottom strip via CSS.
 */
?>
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <?= brand_logo() ?>
                    <p>Hardware sales and device repair management with a transparent, auditable 5-stage workshop process.</p>
                </div>
                <div>
                    <h5>Services</h5>
                    <ul class="footer-list">
                        <li><a href="<?= BASE_URL ?>/shop/index.php">Hardware Shop</a></li>
                        <li><a href="<?= BASE_URL ?>/index.php#services">Repair Services</a></li>
                        <li><a href="<?= BASE_URL ?>/index.php#tracker">Track a Repair</a></li>
                        <li><a href="<?= BASE_URL ?>/auth/login.php">Client Portal</a></li>
                    </ul>
                </div>
                <div>
                    <h5>Repair Workflow</h5>
                    <ul class="footer-list">
                        <li>01 &nbsp;Intake &amp; Inspection</li>
                        <li>02 &nbsp;Diagnostics</li>
                        <li>03 &nbsp;Quote Approval</li>
                        <li>04 &nbsp;Precision Repair</li>
                        <li>05 &nbsp;Ready for Pickup</li>
                    </ul>
                </div>
                <div>
                    <h5>Workshop Support</h5>
                    <ul class="footer-list footer-contact">
                        <li><?= icon('map-pin') ?> 104 Silicon Valley Ave, CA</li>
                        <li><?= icon('phone') ?> +1 (555) 789-2345</li>
                        <li><?= icon('mail') ?> <a href="mailto:support@zestflow.com">support@zestflow.com</a></li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <span>&copy; <?= date('Y') ?> ZestFlow Systems. All rights reserved.</span>
                <span>Sales &amp; Repair Tracking Platform</span>
            </div>
        </div>
    </footer>

    <!-- Core Scripts -->
    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
