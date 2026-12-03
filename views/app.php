        <!-- VISTA PRINCIPAL DE LA APP -->
        <div id="vistaApp" class="d-none">

            <!-- Selector de modo -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <ul class="nav nav-pills bunker-tabs gap-2">
                    <li class="nav-item">
                        <button class="nav-link active" id="navRuletaBtn" onclick="cambiarModo('ruleta')">🎡 Ruleta de Colores (Máx. 10)</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="navRetosBtn" onclick="cambiarModo('retos')">⚡ Retos 1v1</button>
                    </li>
                    <li class="nav-item d-none" id="navAdminItem">
                        <button class="nav-link text-warning" id="navAdminBtn" onclick="cambiarModo('admin')">🛡️ Panel Admin</button>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2 small text-secondary">
                    <span>Partida actual:</span>
                    <span id="badgeCodigoPartida" class="badge bg-dark border border-warning text-warning font-mono">RND------</span>
                </div>
            </div>

            <div class="row g-4">
                <!-- COLUMNA PRINCIPAL -->
                <div class="col-lg-8">

                    <?php require __DIR__ . '/partials/ruleta.php'; ?>

                    <?php require __DIR__ . '/partials/retos.php'; ?>

                    <?php require __DIR__ . '/partials/admin.php'; ?>

                </div>

                <?php require __DIR__ . '/partials/sidebar.php'; ?>
            </div>
        </div>
