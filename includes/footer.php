<?php
/**
 * ZestFlow - Global Page Footer Template
 */
?>
    <footer class="footer">
        <div class="container">
            <div class="grid grid-cols-4" style="gap: 2rem;">
                <div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                        <img src="<?= BASE_URL ?>/assets/images/logo.svg" alt="ZestFlow" style="height: 36px;">
                    </div>
                    <p style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.5;">
                        Next-generation sales and physical device repair tracking system with transparent 5-stage diagnostics.
                    </p>
                </div>
                <div>
                    <h5 style="margin-bottom: 0.85rem; font-size: 0.95rem;">Quick Links</h5>
                    <ul style="list-style: none; font-size: 0.85rem; display: flex; flex-direction: column; gap: 0.5rem;">
                        <li><a href="<?= BASE_URL ?>/index.php#services" style="color: var(--text-secondary);">Repair Services</a></li>
                        <li><a href="<?= BASE_URL ?>/index.php#tracker" style="color: var(--text-secondary);">Track Repair Status</a></li>
                        <li><a href="<?= BASE_URL ?>/auth/login.php" style="color: var(--text-secondary);">Client Portal</a></li>
                    </ul>
                </div>
                <div>
                    <h5 style="margin-bottom: 0.85rem; font-size: 0.95rem;">Repair Workflows</h5>
                    <ul style="list-style: none; font-size: 0.85rem; display: flex; flex-direction: column; gap: 0.5rem; color: var(--text-muted);">
                        <li>1. Intake &amp; Inspection</li>
                        <li>2. Deep Diagnostics</li>
                        <li>3. Customer Approval</li>
                        <li>4. Precision Repair</li>
                        <li>5. Ready for Pickup</li>
                    </ul>
                </div>
                <div>
                    <h5 style="margin-bottom: 0.85rem; font-size: 0.95rem;">Workshop Support</h5>
                    <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0.4rem;">
                        📍 104 Silicon Valley Ave, CA
                    </p>
                    <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0.4rem;">
                        📞 +1 (555) 789-2345
                    </p>
                    <p style="font-size: 0.85rem; color: var(--text-secondary);">
                        ✉️ support@zestflow.com
                    </p>
                </div>
            </div>

            <div class="footer-bottom">
                <span>&copy; <?= date('Y') ?> ZestFlow Systems. All rights reserved.</span>
                <span>Designed for high-precision hardware sales &amp; repair tracking.</span>
            </div>
        </div>
    </footer>

    <!-- Core Scripts -->
    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
