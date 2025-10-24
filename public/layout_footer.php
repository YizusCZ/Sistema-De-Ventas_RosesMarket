                </div>
            </div>
        </main>
        
        <footer class="app-footer">
            <!-- Efectos de sparkles en el footer -->
            <div class="footer-sparkles"></div>
            
            <div class="float-end d-none d-sm-inline footer-version">Roses Market v1.0</div>
            <div class="footer-content">
                <strong>Copyright &copy; <?php echo date("Y"); ?> <a href="#" class="footer-link"><?php echo htmlspecialchars($logoEmpresaText); ?></a>.</strong> 
                <span class="footer-text">Todos los derechos reservados.</span>
            </div>
        </footer>
    </div>

    <style>
        /* Estilos rosa y sparkles para el footer */
        .app-footer {
            background: linear-gradient(135deg, #f8d7da, #f5c2c7, #fce4ec) !important;
            border-top: 2px solid rgba(232, 62, 140, 0.3) !important;
            position: relative;
            overflow: hidden;
            padding: 15px 20px !important;
            margin-top: auto;
        }

        /* Efectos de sparkles en el footer */
        .app-footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(2px 2px at 30px 15px, rgba(255, 255, 255, 0.9), transparent),
                radial-gradient(1px 1px at 60px 25px, rgba(232, 62, 140, 0.7), transparent),
                radial-gradient(2px 2px at 90px 10px, rgba(255, 255, 255, 0.8), transparent),
                radial-gradient(1px 1px at 120px 30px, rgba(248, 187, 217, 0.8), transparent),
                radial-gradient(2px 2px at 150px 20px, rgba(255, 255, 255, 0.9), transparent),
                radial-gradient(1px 1px at 180px 15px, rgba(232, 62, 140, 0.6), transparent);
            background-repeat: repeat;
            background-size: 200px 40px;
            animation: footerSparkleMove 10s linear infinite;
            pointer-events: none;
            z-index: 1;
        }

        @keyframes footerSparkleMove {
            0% { transform: translateX(-200px); }
            100% { transform: translateX(200px); }
        }

        /* Sparkles adicionales flotantes */
        .footer-sparkles {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            pointer-events: none;
            z-index: 2;
        }

        .footer-sparkles::before,
        .footer-sparkles::after {
            content: '';
            position: absolute;
            width: 3px;
            height: 3px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 50%;
            animation: footerSparkleFloat 4s ease-in-out infinite;
        }

        .footer-sparkles::before {
            top: 20%;
            left: 25%;
            animation-delay: 0s;
        }

        .footer-sparkles::after {
            top: 60%;
            right: 30%;
            animation-delay: 2s;
        }

        @keyframes footerSparkleFloat {
            0%, 100% {
                transform: translateY(0) scale(1);
                opacity: 0.7;
            }
            50% {
                transform: translateY(-10px) scale(1.5);
                opacity: 1;
            }
        }

        /* Contenido del footer */
        .footer-content {
            position: relative;
            z-index: 3;
            color: #e83e8c !important;
            font-weight: 500;
            text-shadow: 0 1px 3px rgba(255, 255, 255, 0.8);
        }

        .footer-text {
            color: #c71585 !important;
            font-weight: 400;
        }

        /* Link del footer con efectos */
        .footer-link {
            color: #e83e8c !important;
            text-decoration: none !important;
            font-weight: bold;
            position: relative;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .footer-link::before {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(90deg, #e83e8c, #f8bbd9);
            transition: width 0.3s ease;
        }

        .footer-link:hover {
            color: #c71585 !important;
            transform: translateY(-1px);
            text-shadow: 0 0 10px rgba(232, 62, 140, 0.6);
        }

        .footer-link:hover::before {
            width: 100%;
        }

        /* Versión del footer */
        .footer-version {
            position: relative;
            z-index: 3;
            color: #e83e8c !important;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.3);
            padding: 5px 12px;
            border-radius: 15px;
            backdrop-filter: blur(5px);
            border: 1px solid rgba(232, 62, 140, 0.3);
            transition: all 0.3s ease;
        }

        .footer-version:hover {
            background: rgba(232, 62, 140, 0.2);
            transform: scale(1.05);
            box-shadow: 0 0 15px rgba(232, 62, 140, 0.4);
        }

        /* Efectos de pulso en el footer */
        .app-footer::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 50% 50%, rgba(232, 62, 140, 0.1), transparent 70%);
            animation: footerPulse 6s ease-in-out infinite;
            pointer-events: none;
            z-index: 1;
        }

        @keyframes footerPulse {
            0%, 100% {
                opacity: 0.3;
                transform: scale(1);
            }
            50% {
                opacity: 0.6;
                transform: scale(1.05);
            }
        }

        /* Partículas adicionales para el footer */
        .footer-particles {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            pointer-events: none;
            z-index: 2;
        }

        .footer-particle {
            position: absolute;
            width: 2px;
            height: 2px;
            background: #e83e8c;
            border-radius: 50%;
            opacity: 0.8;
            animation: footerParticleFloat 8s linear infinite;
        }

        @keyframes footerParticleFloat {
            0% {
                transform: translateX(-10px) translateY(0) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 0.8;
            }
            90% {
                opacity: 0.8;
            }
            100% {
                transform: translateX(calc(100vw + 10px)) translateY(-20px) rotate(360deg);
                opacity: 0;
            }
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .app-footer {
                padding: 10px 15px !important;
                text-align: center;
            }
            
            .footer-version {
                margin-top: 10px;
                display: block !important;
                float: none !important;
            }
            
            .app-footer::before {
                background-size: 100px 40px;
            }
        }

        @media (max-width: 576px) {
            .footer-content {
                font-size: 0.9rem;
            }
            
            .footer-version {
                font-size: 0.8rem;
                padding: 3px 8px;
            }
        }

        /* Efecto de ondas en el footer */
        .footer-wave {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, 
                transparent, 
                rgba(232, 62, 140, 0.1), 
                transparent);
            animation: footerWave 4s ease-in-out infinite;
            pointer-events: none;
            z-index: 1;
        }

        @keyframes footerWave {
            0%, 100% {
                transform: translateX(-100%);
            }
            50% {
                transform: translateX(100%);
            }
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.10.1/browser/overlayscrollbars.browser.es6.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js"></script>
    <script src="../public/templates/AdminLTE-4.0.0-beta3/dist/js/adminlte.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Scrollbars
            const sidebarWrapper = document.querySelector('.sidebar-wrapper');
            if (sidebarWrapper && typeof OverlayScrollbarsGlobal?.OverlayScrollbars !== 'undefined') {
                OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
                    scrollbars: { theme: 'os-theme-light', autoHide: 'leave', clickScroll: true },
                });
            }

            // Lógica para activar el enlace del menú actual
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
                    while (el) { // Iterar hacia arriba para abrir menús padres
                        const parentTreeviewUL = el.closest('.nav-treeview');
                        if (!parentTreeviewUL) break;
                        const parentNavItemLI = parentTreeviewUL.closest('.nav-item');
                        if (!parentNavItemLI) break;
                        parentNavItemLI.classList.add('menu-open');
                        // Activar también el enlace padre del submenú si no es el enlace actual
                        const parentNavLink = parentNavItemLI.querySelector('.nav-link');
                        if(parentNavLink && parentNavLink !== link) {
                            parentNavLink.classList.add('active');
                        }
                        el = parentNavItemLI; // Continuar subiendo desde el nav-item padre
                    }
                }
            });

            // Auto-dismiss alerts (si es una funcionalidad global)
            setTimeout(() => {
                const alerts = document.querySelectorAll('.alert-dismissible.show');
                alerts.forEach(alert => {
                    if (bootstrap && bootstrap.Alert) { // Verificar que Bootstrap esté cargado
                        new bootstrap.Alert(alert).close();
                    }
                });
            }, 7000);

            // Crear partículas flotantes en el footer
            function createFooterParticle() {
                const footer = document.querySelector('.app-footer');
                if (!footer) return;
                
                const particle = document.createElement('div');
                particle.className = 'footer-particle';
                particle.style.top = Math.random() * 100 + '%';
                particle.style.animationDuration = (Math.random() * 4 + 6) + 's';
                particle.style.animationDelay = Math.random() * 2 + 's';
                
                footer.appendChild(particle);
                
                // Remover partícula después de la animación
                setTimeout(() => {
                    if (particle.parentNode) {
                        particle.parentNode.removeChild(particle);
                    }
                }, 8000);
            }
            
            // Crear partículas del footer periódicamente
            setInterval(createFooterParticle, 3000);
            
            // Crear algunas partículas iniciales del footer
            for (let i = 0; i < 3; i++) {
                setTimeout(createFooterParticle, i * 1000);
            }

            // Efecto de ondas en el footer
            const footer = document.querySelector('.app-footer');
            if (footer) {
                const wave = document.createElement('div');
                wave.className = 'footer-wave';
                footer.appendChild(wave);
            }

            // Efecto de hover mejorado para el link del footer
            const footerLink = document.querySelector('.footer-link');
            if (footerLink) {
                footerLink.addEventListener('mouseenter', function() {
                    this.style.animation = 'none';
                    setTimeout(() => {
                        this.style.animation = 'footerLinkGlow 0.5s ease-in-out';
                    }, 10);
                });
            }
        });

        // Animación adicional para el link del footer
        const style = document.createElement('style');
        style.textContent = `
            @keyframes footerLinkGlow {
                0% { text-shadow: 0 0 5px rgba(232, 62, 140, 0.5); }
                50% { text-shadow: 0 0 20px rgba(232, 62, 140, 0.8), 0 0 30px rgba(232, 62, 140, 0.6); }
                100% { text-shadow: 0 0 10px rgba(232, 62, 140, 0.6); }
            }
        `;
        document.head.appendChild(style);
    </script>
    <?php if (isset($scripts_adicionales_pagina) && is_array($scripts_adicionales_pagina)): ?>
        <?php foreach ($scripts_adicionales_pagina as $script_url): ?>
            <script src="<?php echo htmlspecialchars($script_url); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>