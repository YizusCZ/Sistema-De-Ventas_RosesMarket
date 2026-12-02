                </div>
            </div>
        </main>

        <footer class="app-footer">
            <div class="float-end d-none d-sm-inline footer-version">Roses Market v1.0</div>
            <div class="footer-content">
                <strong>Copyright &copy; <?php echo date("Y"); ?> <a href="index.php" class="footer-link"><?php echo htmlspecialchars($logoEmpresaText); ?></a>.</strong>
                <span class="footer-text">Todos los derechos reservados</span>
            </div>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.10.1/browser/overlayscrollbars.browser.es6.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js"></script>
    <script src="../public/templates/AdminLTE-4.0.0-beta3/dist/js/adminlte.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebarWrapper = document.querySelector('.sidebar-wrapper');
            if (sidebarWrapper && typeof OverlayScrollbarsGlobal?.OverlayScrollbars !== 'undefined') {
                OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
                    scrollbars: { theme: 'os-theme-light', autoHide: 'leave', clickScroll: true },
                });
            }

            const currentPath = window.location.pathname.split("/").pop() || 'index.php';
            const navLinks = document.querySelectorAll('.sidebar-menu .nav-link');
            navLinks.forEach(link => {
                link.classList.remove('active');
                const parentNavItem = link.closest('.nav-item');
                if (parentNavItem) parentNavItem.classList.remove('menu-open');
            });
            navLinks.forEach(link => {
                const linkHref = link.getAttribute('href');
                if (!linkHref) return;
                const linkPath = linkHref.split("/").pop();
                if (linkPath === currentPath) {
                    link.classList.add('active');
                    let el = link;
                    while (el) {
                        const parentTreeviewUL = el.closest('.nav-treeview');
                        if (!parentTreeviewUL) break;
                        const parentNavItemLI = parentTreeviewUL.closest('.nav-item');
                        if (!parentNavItemLI) break;
                        parentNavItemLI.classList.add('menu-open');
                        const parentNavLink = parentNavItemLI.querySelector('.nav-link');
                        if (parentNavLink && parentNavLink !== link) {
                            parentNavLink.classList.add('active');
                        }
                        el = parentNavItemLI;
                    }
                }
            });

            setTimeout(() => {
                const alerts = document.querySelectorAll('.alert-dismissible.show');
                alerts.forEach(alert => {
                    if (bootstrap && bootstrap.Alert) {
                        new bootstrap.Alert(alert).close();
                    }
                });
            }, 7000);
        });
    </script>
    <?php if (isset($scripts_adicionales_pagina) && is_array($scripts_adicionales_pagina)): ?>
        <?php foreach ($scripts_adicionales_pagina as $script_url): ?>
            <script src="<?php echo htmlspecialchars($script_url); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
