<?php
/**
 * HostelHub Global HTML Footer
 */
$isPublicPage = $isPublicPage ?? false;
?>
<?php if (!$isPublicPage): ?>
        </main>
        <footer class="bg-white border-top px-4 py-3 text-muted small d-flex flex-wrap justify-content-between align-items-center no-print">
            <span>&copy; <?= date('Y') ?> <strong>HostelHub</strong> — College Hostel &amp; Student Services Management System</span>
            <span>Academic Demonstration Portal (Simulated Payments)</span>
        </footer>
    </div>
</div>
<?php else: ?>
<footer class="text-light py-4 border-top no-print" style="background-color: #292929; border-color: #454545 !important;">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small">
        <div>
            <strong>HostelHub</strong> &mdash; Centralized College Hostel &amp; Student Services Portal
        </div>
        <div style="color: #b8b8b2;">
            &copy; <?= date('Y') ?> HostelHub. Built with PHP, PDO, MySQL, Bootstrap 5 &amp; jQuery.
        </div>
    </div>
</footer>
<?php endif; ?>

<!-- Global Dynamic Toast / AJAX Alert Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3 no-print" id="globalToastContainer"></div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/script.js')) ?>?v=<?= @filemtime(__DIR__ . '/../assets/js/script.js') ?: '2' ?>"></script>
</body>
</html>
