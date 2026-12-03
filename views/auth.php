        <!-- VISTA AUTH (LOGIN / REGISTRO / ACTIVAR CUENTA) -->
        <div id="vistaAuth" class="row justify-content-center my-4 my-md-5">
            <div class="col-md-7 col-lg-5">
                <div class="auth-panel">
                    <div class="card card-bunker card-bunker-highlight p-4 auth-card">
                        <span class="auth-float auth-float-1" aria-hidden="true">🎲</span>
                        <span class="auth-float auth-float-2" aria-hidden="true">💰</span>
                        <span class="auth-float auth-float-3" aria-hidden="true">🃏</span>

                        <div class="text-center mb-4">
                            <div class="auth-emblem" aria-hidden="true">
                                <span class="auth-emblem-icon">🎰</span>
                            </div>
                            <span class="badge rounded-pill text-bg-danger px-3 py-2 mb-2 auth-badge">MESA PARA 10 JUGADORES</span>
                            <h2 class="fw-bold mb-1 auth-title">Bienvenido al Bunker</h2>
                            <p class="text-secondary small mb-0">Crea tu cuenta con <strong class="text-warning">10,000 puntos</strong> iniciales o inicia sesión para jugar en la ruleta.</p>
                        </div>

                        <ul class="nav nav-pills nav-fill bunker-tabs gap-2 mb-4" id="authTabs">
                            <li class="nav-item">
                                <button class="nav-link active" id="tabLoginBtn" onclick="cambiarTabAuth('login')">Iniciar Sesión</button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link" id="tabRegistroBtn" onclick="cambiarTabAuth('registro')">Crear Cuenta</button>
                            </li>
                        </ul>

                        <!-- Form Login -->
                        <form id="formLogin">
                            <div class="mb-3">
                                <label class="form-label small text-secondary">Apodo o Correo electrónico</label>
                                <input type="text" id="loginIdentificador" class="form-control form-control-lg" placeholder="Ej: keiner o correo@ejemplo.com" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small text-secondary">Contraseña</label>
                                <input type="password" id="loginPassword" class="form-control form-control-lg" placeholder="••••••" required>
                            </div>
                            <div id="grupoAdminKeyLogin" class="mb-4 d-none">
                                <label class="form-label small text-warning fw-bold">🛡️ Clave Maestra de Administrador</label>
                                <input type="password" id="loginAdminKey" class="form-control form-control-lg border-warning" placeholder="Solo el dueño la conoce">
                                <small class="text-secondary">Definida en <code>config/config.php</code> en tu servidor.</small>
                            </div>
                            <button type="submit" class="btn btn-crimson btn-lg w-100 mt-1">Entrar a la Sala ⚡</button>
                        </form>

                        <!-- Form Registro -->
                        <form id="formRegistro" class="d-none">
                            <div class="row g-3">
                                <div class="col-12 col-sm-6">
                                    <label class="form-label small text-secondary">Apodo *</label>
                                    <input type="text" id="regApodo" class="form-control" placeholder="Ej: Shadow99" maxlength="25" required>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label small text-secondary">Nombre</label>
                                    <input type="text" id="regNombre" class="form-control" placeholder="Tu nombre" maxlength="80">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small text-secondary">Correo electrónico *</label>
                                    <input type="email" id="regEmail" class="form-control" placeholder="tu@correo.com" maxlength="120" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small text-secondary">Contraseña * (mín. 4 caracteres)</label>
                                    <input type="password" id="regPassword" class="form-control" placeholder="Crea una contraseña" minlength="4" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small text-secondary d-block">Color de tu ficha</label>
                                    <div class="d-flex gap-2 align-items-center" id="swatchPicker">
                                        <button type="button" class="color-swatch selected" data-color="#e11d48" style="background:#e11d48;"></button>
                                        <button type="button" class="color-swatch" data-color="#f59e0b" style="background:#f59e0b;"></button>
                                        <button type="button" class="color-swatch" data-color="#10b981" style="background:#10b981;"></button>
                                        <button type="button" class="color-swatch" data-color="#3b82f6" style="background:#3b82f6;"></button>
                                        <button type="button" class="color-swatch" data-color="#8b5cf6" style="background:#8b5cf6;"></button>
                                        <button type="button" class="color-swatch" data-color="#ec4899" style="background:#ec4899;"></button>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-gold btn-lg w-100 mt-4">Crear Cuenta (+10,000 pts) 🎟️</button>
                        </form>

                        <!-- Form Activar Cuenta Heredada -->
                        <form id="formActivar" class="d-none">
                            <div class="alert alert-warning small mb-3" id="activarMensaje">
                                Configura tu contraseña para proteger tu cuenta existente.
                            </div>
                            <input type="hidden" id="actApodo">
                            <div class="mb-3">
                                <label class="form-label small text-secondary">Correo electrónico (opcional)</label>
                                <input type="email" id="actEmail" class="form-control" placeholder="tu@correo.com">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small text-secondary">Nombre (opcional)</label>
                                <input type="text" id="actNombre" class="form-control" placeholder="Tu nombre">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small text-secondary">Nueva Contraseña *</label>
                                <input type="password" id="actPassword" class="form-control" placeholder="Mínimo 4 caracteres" minlength="4" required>
                            </div>
                            <div id="grupoAdminKeyActivar" class="mb-4 d-none">
                                <label class="form-label small text-warning fw-bold">🛡️ Clave Maestra de Administrador *</label>
                                <input type="password" id="actAdminKey" class="form-control border-warning" placeholder="Clave de config/config.php">
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" onclick="cambiarTabAuth('login')" class="btn btn-outline-secondary w-50">Volver</button>
                                <button type="submit" class="btn btn-gold w-50">Guardar y Entrar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
