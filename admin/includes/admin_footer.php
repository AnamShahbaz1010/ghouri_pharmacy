    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    // Mobile sidebar open/close
    var sidebar = document.getElementById('adminSidebar');
    var overlay = document.getElementById('adminOverlay');
    var toggle = document.getElementById('sidebarToggle');

    function openMenu() {
        sidebar.classList.add('open');
        overlay.classList.add('show');
    }
    function closeMenu() {
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
    }

    if (toggle) toggle.addEventListener('click', openMenu);
    overlay.addEventListener('click', closeMenu);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeMenu();
    });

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
})();
</script>
</body>
</html>