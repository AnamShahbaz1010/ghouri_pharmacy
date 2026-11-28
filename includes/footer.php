<footer class="store-footer">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="store-brand-icon"><i class="fa-solid fa-leaf"></i></span>
                    <span class="fs-5"><strong>Ghouri</strong> Pharmacy</span>
                </div>
                <p class="small mb-0">Genuine medicines and healthcare products, delivered to your door, with prescription support.</p>
            </div>

            <div class="col-6 col-lg-2">
                <h6>Shop</h6>
                <ul class="list-unstyled small mb-0">
                    <li><a href="/ghouri_pharmacy/index.php">Home</a></li>
                    <li><a href="/ghouri_pharmacy/medicines.php">Medicines</a></li>
                    <li><a href="/ghouri_pharmacy/cart.php">Cart</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-3">
                <h6>Account</h6>
                <ul class="list-unstyled small mb-0">
                    <?php if (isset($_SESSION['customer_id'])): ?>
                        <li><a href="/ghouri_pharmacy/my_orders.php">My Orders</a></li>
                        <li><a href="/ghouri_pharmacy/profile.php">Profile</a></li>
                        <li><a href="/ghouri_pharmacy/logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="/ghouri_pharmacy/login.php">Login</a></li>
                        <li><a href="/ghouri_pharmacy/register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="col-lg-3">
                <h6>Contact</h6>
                <ul class="list-unstyled small mb-0">
                    <li><i class="fa-solid fa-phone me-2"></i>+92 300 0000000</li>
                    <li><i class="fa-regular fa-clock me-2"></i>Open daily 9 AM - 11 PM</li>
                    <li><i class="fa-solid fa-truck-fast me-2"></i>Fast home delivery</li>
                </ul>
            </div>
        </div>
    </div>
    <div class="store-footer-bottom">
        <div class="container py-3 small text-center">
            &copy; <?php echo date('Y'); ?> Ghouri Pharmacy. All rights reserved.
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/ghouri_pharmacy/assets/js/script.js"></script>
<script>
// Label every table cell so rows can become cards on phones
document.querySelectorAll('table.table').forEach(function (table) {
    var heads = Array.from(table.querySelectorAll('thead th')).map(function (th) {
        return th.textContent.trim();
    });
    table.classList.add('stack-table');
    table.querySelectorAll('tbody tr').forEach(function (tr) {
        Array.from(tr.children).forEach(function (td, i) {
            if (td.hasAttribute('colspan')) return;
            td.setAttribute('data-label', heads[i] || '');
        });
    });
});
</script>
</body>
</html>