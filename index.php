<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>El Bunker — Ruleta &amp; Sala de Apuestas</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

    <nav class="navbar navbar-bunker py-3 mb-4 sticky-top">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="brand-badge">
                <div class="brand-icon">🎡</div>
                <div>
                    <span class="fw-bold fs-5 text-white d-block lh-1">EL BUNKER</span>
                    <small class="text-warning opacity-75" style="font-size: 0.72rem; letter-spacing: 0.08em;">RULETA 10J • SALA PRIVADA</small>
                </div>
            </div>

            <div id="infoUsuario" class="d-none align-items-center gap-2 flex-wrap">
                <button id="btnBonoRescate" onclick="reclamarBono()" class="btn btn-sm btn-gold d-none">
                    🎁 Bono +2,500
                </button>
                <span class="saldo-pill px-3 py-1 font-mono" id="miSaldo">💰 10,000 pts</span>
                <div class="d-flex align-items-center gap-2 px-2 py-1 rounded-pill bg-dark bg-opacity-50 border border-secondary border-opacity-25">
                    <span id="miAvatarNav" class="avatar-dot" style="width:24px;height:24px;font-size:0.7rem;">?</span>
                    <span id="miApodoNav" class="small fw-semibold text-light">@jugador</span>
                </div>
                <button id="btnSonido" onclick="toggleSonido()" class="btn btn-sm btn-outline-light rounded-pill" title="Activar/Silenciar sonido">🔊</button>
                <button onclick="cerrarSesion()" class="btn btn-sm btn-outline-danger rounded-pill">Salir</button>
            </div>
        </div>
    </nav>

    <!-- Toast flotante -->
    <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
        <div id="bunkerToast" class="toast align-items-center border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div id="bunkerToastBody" class="toast-body fw-semibold"></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button>
            </div>
        </div>
    </div>

    <main class="container pb-5">

        <!-- VISTA AUTH (LOGIN / REGISTRO / ACTIVAR CUENTA) -->
        <div id="vistaAuth" class="row justify-content-center my-4 my-md-5">
            <div class="col-md-6 col-lg-5">
                <div class="card card-bunker card-bunker-highlight p-4 shadow-lg">
                    <div class="text-center mb-4">
                        <span class="badge rounded-pill text-bg-danger px-3 py-2 mb-2">MESA PARA 10 JUGADORES</span>
                        <h2 class="fw-bold mb-1">Bienvenido al Bunker</h2>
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
                            <small class="text-secondary">Definida en <code>config.php</code> en tu servidor.</small>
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
                            <input type="password" id="actAdminKey" class="form-control border-warning" placeholder="Clave de config.php">
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" onclick="cambiarTabAuth('login')" class="btn btn-outline-secondary w-50">Volver</button>
                            <button type="submit" class="btn btn-gold w-50">Guardar y Entrar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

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

                    <!-- MODO RULETA -->
                    <div id="panelRuleta">

                        <!-- Historial de últimos colores + porcentajes -->
                        <div class="card card-bunker p-3 mb-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <span class="small text-uppercase fw-bold text-secondary">Últimas tiradas</span>
                                <div class="d-flex gap-3 small font-mono" id="statsColoresBar">
                                    <span class="text-danger">● Rojo 0%</span>
                                    <span class="text-light">● Negro 0%</span>
                                    <span class="text-success">● Verde 0%</span>
                                </div>
                            </div>
                            <div id="historialBeads" class="d-flex align-items-center gap-2 overflow-auto pb-1">
                                <span class="text-secondary small">Aún no hay tiradas registradas. ¡Sé el primero en girar!</span>
                            </div>
                        </div>

                        <!-- Tarjeta Ruleta + Mesa de Apuestas -->
                        <div class="card card-bunker card-bunker-highlight p-3 p-md-4 mb-4">

                            <!-- Banner Resultado -->
                            <div id="bannerResultado" class="alert d-none text-center fw-bold mb-4 winner-banner"></div>

                            <div class="row align-items-center g-4">
                                <!-- Ruleta Circular -->
                                <div class="col-md-5 text-center">
                                    <div class="ruleta-stage mb-3">
                                        <div class="ruleta-pointer"></div>
                                        <div class="ruleta-outer-ring">
                                            <div class="ruleta-wheel-wrap">
                                                <svg id="ruletaWheelSvg" viewBox="-150 -150 300 300"></svg>
                                            </div>
                                        </div>
                                        <div class="ruleta-center-hub">
                                            <small class="text-secondary" style="font-size:0.62rem;letter-spacing:0.08em;">POZO</small>
                                            <span id="hubPozo" class="fw-bold text-warning font-mono" style="font-size:0.88rem;">0</span>
                                        </div>
                                    </div>

                                    <div class="d-grid gap-2">
                                        <button id="btnGirarRuleta" onclick="girarRuleta()" class="btn btn-gold btn-lg py-2" disabled>
                                            🎡 Girar Ruleta
                                        </button>
                                        <small id="estadoGiroHint" class="text-secondary">Apuesta a un color para habilitar el giro.</small>
                                    </div>
                                </div>

                                <!-- Controles de Apuesta por Color -->
                                <div class="col-md-7">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h5 class="fw-bold mb-0">Elige tu monto y color</h5>
                                        <span id="badgeCupos" class="badge rounded-pill bg-success bg-opacity-25 border border-success text-success font-mono">
                                            0 / 10 jugadores
                                        </span>
                                    </div>

                                    <!-- Monto + Fichas rápidas -->
                                    <div class="p-3 rounded-4 bg-dark bg-opacity-50 border border-secondary border-opacity-25 mb-3">
                                        <div class="input-group mb-2">
                                            <span class="input-group-text bg-transparent border-secondary text-warning fw-bold">💰</span>
                                            <input type="number" id="montoRuleta" class="form-control font-mono fw-bold fs-5" value="500" min="50" step="50">
                                            <button type="button" onclick="ajustarMonto('mitad')" class="btn btn-outline-secondary">½</button>
                                            <button type="button" onclick="ajustarMonto('doble')" class="btn btn-outline-secondary">2x</button>
                                            <button type="button" onclick="ajustarMonto('max')" class="btn btn-outline-warning">MAX</button>
                                        </div>
                                        <div class="d-flex flex-wrap gap-2">
                                            <button type="button" onclick="sumarFicha(100)" class="chip-btn">+100</button>
                                            <button type="button" onclick="sumarFicha(500)" class="chip-btn">+500</button>
                                            <button type="button" onclick="sumarFicha(1000)" class="chip-btn">+1,000</button>
                                            <button type="button" onclick="sumarFicha(5000)" class="chip-btn">+5,000</button>
                                            <button type="button" onclick="document.getElementById('montoRuleta').value = 500" class="chip-btn text-secondary">Reset</button>
                                        </div>
                                    </div>

                                    <!-- Aviso mesa llena -->
                                    <div id="alertaMesaLlena" class="alert alert-danger py-2 small d-none mb-3">
                                        🔒 Mesa llena (10/10 jugadores). Espera a que gire la ruleta para entrar en la siguiente ronda.
                                    </div>

                                    <!-- 3 Colores -->
                                    <div class="row g-2">
                                        <div class="col-4">
                                            <div id="zoneRojo" onclick="apostarRuleta('rojo')" class="bet-zone-card bet-zone-rojo text-center h-100">
                                                <span class="badge bg-danger mb-1">x2</span>
                                                <div class="fw-bold text-white">ROJO</div>
                                                <small class="text-secondary d-block" style="font-size:0.72rem;">7 casillas</small>
                                                <div class="mt-2 pt-2 border-top border-secondary border-opacity-25 font-mono small">
                                                    <div id="totalRojo" class="text-light">0 pts</div>
                                                    <div id="miRojo" class="text-warning" style="font-size:0.72rem;"></div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div id="zoneNegro" onclick="apostarRuleta('negro')" class="bet-zone-card bet-zone-negro text-center h-100">
                                                <span class="badge bg-secondary mb-1">x2</span>
                                                <div class="fw-bold text-white">NEGRO</div>
                                                <small class="text-secondary d-block" style="font-size:0.72rem;">7 casillas</small>
                                                <div class="mt-2 pt-2 border-top border-secondary border-opacity-25 font-mono small">
                                                    <div id="totalNegro" class="text-light">0 pts</div>
                                                    <div id="miNegro" class="text-warning" style="font-size:0.72rem;"></div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div id="zoneVerde" onclick="apostarRuleta('verde')" class="bet-zone-card bet-zone-verde text-center h-100">
                                                <span class="badge bg-success mb-1">x14</span>
                                                <div class="fw-bold text-white">VERDE 0</div>
                                                <small class="text-secondary d-block" style="font-size:0.72rem;">1 casilla</small>
                                                <div class="mt-2 pt-2 border-top border-secondary border-opacity-25 font-mono small">
                                                    <div id="totalVerde" class="text-light">0 pts</div>
                                                    <div id="miVerde" class="text-warning" style="font-size:0.72rem;"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Cupos de la Mesa (Máximo 10 jugadores) -->
                        <div class="card card-bunker p-3 p-md-4 mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h6 class="fw-bold mb-0">🪑 Jugadores en esta partida (Máx. 10)</h6>
                                    <small class="text-secondary">Cada jugador puede apostar a uno o varios colores dentro de su cupo.</small>
                                </div>
                                <div class="text-end" style="min-width:120px;">
                                    <div class="progress" style="height: 8px; background: rgba(255,255,255,0.08);">
                                        <div id="barraCupos" class="progress-bar bg-warning" style="width: 0%;"></div>
                                    </div>
                                    <small id="textoCupos" class="text-secondary font-mono" style="font-size:0.72rem;">0/10 ocupados</small>
                                </div>
                            </div>
                            <div id="gridCupos" class="seats-grid"></div>
                        </div>

                        <!-- Mis últimas apuestas en ruleta -->
                        <div class="card card-bunker p-3">
                            <h6 class="fw-bold mb-2">🧾 Mis últimas jugadas en ruleta</h6>
                            <div id="misUltimasJugadas" class="small text-secondary">Todavía no tienes jugadas finalizadas.</div>
                        </div>
                    </div>

                    <!-- MODO RETOS 1v1 -->
                    <div id="panelRetos" class="d-none">
                        <div class="card card-bunker p-3 mb-4">
                            <h6 class="text-uppercase text-warning fw-bold mb-2">➕ Lanzar nueva apuesta / reto 1v1</h6>
                            <form id="formReto" class="d-flex gap-2">
                                <input type="text" id="tituloReto" class="form-control" placeholder="Ej: ¿Andrés gana el próximo 1v1?" maxlength="160" required>
                                <button type="submit" class="btn btn-crimson px-4">Publicar</button>
                            </form>
                        </div>

                        <div id="listaRetos" class="d-flex flex-column gap-3"></div>
                    </div>

                    <!-- MODO PANEL ADMIN (EXCLUSIVO) -->
                    <div id="panelAdmin" class="d-none">
                        <!-- Resumen general -->
                        <div class="row g-2 mb-4 text-center">
                            <div class="col-6 col-md-3">
                                <div class="card card-bunker p-3">
                                    <small class="text-secondary">JUGADORES</small>
                                    <div id="admTotalJugadores" class="fs-4 fw-bold font-mono text-white">0</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="card card-bunker p-3">
                                    <small class="text-secondary">🟢 EN LÍNEA</small>
                                    <div id="admEnLinea" class="fs-4 fw-bold font-mono text-success">0</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="card card-bunker p-3">
                                    <small class="text-secondary">⚫ INACTIVOS +24H</small>
                                    <div id="admInactivos24" class="fs-4 fw-bold font-mono text-danger">0</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="card card-bunker p-3">
                                    <small class="text-secondary">🎡 RONDAS</small>
                                    <div id="admTotalRondas" class="fs-4 fw-bold font-mono text-warning">0</div>
                                </div>
                            </div>
                        </div>

                        <!-- Control de mesa y limpieza de inactivos -->
                        <div class="card card-bunker card-bunker-highlight p-3 p-md-4 mb-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-3 border-bottom border-secondary border-opacity-25">
                                <div>
                                    <h5 class="fw-bold text-warning mb-0">🛡️ Panel Administrativo</h5>
                                    <small class="text-secondary">Control total de la sala, jugadores inactivos y puntos.</small>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button onclick="girarRuleta()" class="btn btn-sm btn-gold">🎡 Girar Ruleta (Crupier)</button>
                                    <button onclick="adminCancelarRonda()" class="btn btn-sm btn-outline-danger">↩️ Cancelar y reembolsar ronda</button>
                                </div>
                            </div>

                            <div class="p-3 rounded-4 bg-dark bg-opacity-50 border border-danger border-opacity-25">
                                <h6 class="fw-bold text-danger mb-2">🧹 Borrar jugadores inactivos</h6>
                                <div class="row g-2 align-items-center">
                                    <div class="col-md-5">
                                        <select id="admInactivoMinutos" class="form-select form-select-sm">
                                            <option value="15">Inactivos hace más de 15 minutos</option>
                                            <option value="60">Inactivos hace más de 1 hora</option>
                                            <option value="1440" selected>Inactivos hace más de 24 horas</option>
                                            <option value="10080">Inactivos hace más de 7 días</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-check small">
                                            <input class="form-check-input" type="checkbox" id="admSoloSinSaldo">
                                            <label class="form-check-label text-secondary" for="admSoloSinSaldo">Solo los que tengan 0 pts</label>
                                        </div>
                                    </div>
                                    <div class="col-md-3 d-grid">
                                        <button onclick="adminLimpiarInactivos()" class="btn btn-sm btn-danger fw-semibold">🧹 Limpiar ahora</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tabla de jugadores -->
                        <div class="card card-bunker p-3 p-md-4 mb-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <h6 class="fw-bold mb-0">👥 Gestión de Jugadores</h6>
                                <div class="d-flex gap-2">
                                    <select id="admFiltroEstado" onchange="renderAdminTabla()" class="form-select form-select-sm" style="width:auto;">
                                        <option value="todos">Todos</option>
                                        <option value="online">🟢 Solo en línea</option>
                                        <option value="inactivos">⚫ Solo inactivos (+5 min)</option>
                                        <option value="suspendidos">🚫 Suspendidos</option>
                                    </select>
                                    <button onclick="cargarAdminDatos()" class="btn btn-sm btn-outline-light">↻</button>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-dark table-hover align-middle small mb-0">
                                    <thead>
                                        <tr class="text-secondary">
                                            <th>Jugador</th>
                                            <th>Actividad</th>
                                            <th>Saldo</th>
                                            <th class="text-end">Acciones Admin</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tablaAdminUsuarios">
                                        <tr><td colspan="4" class="text-center text-secondary py-3">Cargando...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Gestión de Retos -->
                        <div class="card card-bunker p-3 p-md-4">
                            <h6 class="fw-bold mb-3">⚡ Moderar Retos 1v1</h6>
                            <div id="adminListaRetos" class="d-flex flex-column gap-2 small text-secondary">Cargando...</div>
                        </div>
                    </div>

                </div>

                <!-- COLUMNA LATERAL: RANKING & PERFIL -->
                <div class="col-lg-4">
                    <div class="card card-bunker p-3 mb-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div id="perfilAvatar" class="avatar-dot" style="width:46px;height:46px;font-size:1.1rem;">?</div>
                            <div class="overflow-hidden">
                                <h6 id="perfilApodo" class="fw-bold mb-0 text-truncate">@jugador</h6>
                                <small id="perfilEmail" class="text-secondary d-block text-truncate"></small>
                            </div>
                        </div>
                        <div class="row g-2 text-center">
                            <div class="col-4">
                                <div class="p-2 rounded-3 bg-dark bg-opacity-50 border border-secondary border-opacity-25">
                                    <small class="text-secondary d-block" style="font-size:0.7rem;">SALDO</small>
                                    <span id="statPuntos" class="fw-bold text-warning font-mono small">0</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded-3 bg-dark bg-opacity-50 border border-secondary border-opacity-25">
                                    <small class="text-secondary d-block" style="font-size:0.7rem;">JUGADAS</small>
                                    <span id="statJugadas" class="fw-bold text-light font-mono small">0</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded-3 bg-dark bg-opacity-50 border border-secondary border-opacity-25">
                                    <small class="text-secondary d-block" style="font-size:0.7rem;">GANADAS</small>
                                    <span id="statGanadas" class="fw-bold text-success font-mono small">0</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card card-bunker p-3 sticky-top" style="top: 86px;">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0">👑 Ranking Top 10</h5>
                            <span class="badge bg-dark border border-secondary text-secondary">En vivo</span>
                        </div>
                        <ul id="listaRanking" class="list-group list-group-flush"></ul>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const CASILLAS_DEFAULT = [
            { numero: 0, color: 'verde' }, { numero: 11, color: 'rojo' }, { numero: 5, color: 'negro' },
            { numero: 10, color: 'rojo' }, { numero: 6, color: 'negro' }, { numero: 9, color: 'rojo' },
            { numero: 7, color: 'negro' }, { numero: 8, color: 'rojo' }, { numero: 1, color: 'negro' },
            { numero: 14, color: 'rojo' }, { numero: 2, color: 'negro' }, { numero: 13, color: 'rojo' },
            { numero: 3, color: 'negro' }, { numero: 12, color: 'rojo' }, { numero: 4, color: 'negro' }
        ];

        let casillasRuleta = CASILLAS_DEFAULT;
        let usuarioActual = null;
        let avatarColorSeleccionado = '#e11d48';
        let rotacionActual = 0;
        let girandoAnimacion = false;
        let ultimaPartidaAnimadaId = null;
        let primeraCargaEstado = true;
        let sonidoActivo = true;
        let audioCtx = null;
        let pollerId = null;
        let partidaActualCache = null;

        function escapar(str) {
            const d = document.createElement('div');
            d.textContent = str ?? '';
            return d.innerHTML;
        }

        function mostrarToast(mensaje, tipo = 'info') {
            const toastEl = document.getElementById('bunkerToast');
            const bodyEl = document.getElementById('bunkerToastBody');
            toastEl.className = 'toast align-items-center border-0 shadow-lg';
            if (tipo === 'error') toastEl.classList.add('text-bg-danger');
            else if (tipo === 'success') toastEl.classList.add('text-bg-success');
            else if (tipo === 'warning') toastEl.classList.add('text-bg-warning');
            else toastEl.classList.add('text-bg-dark');

            bodyEl.textContent = mensaje;
            bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 3200 }).show();
        }

        // Sonidos sintetizados con Web Audio API
        function getAudioCtx() {
            if (!sonidoActivo) return null;
            if (!audioCtx) {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (Ctx) audioCtx = new Ctx();
            }
            if (audioCtx && audioCtx.state === 'suspended') {
                audioCtx.resume().catch(() => {});
            }
            return audioCtx;
        }

        function playTone(freq, duration = 0.08, type = 'sine', gainVal = 0.08) {
            const ctx = getAudioCtx();
            if (!ctx) return;
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = type;
            osc.frequency.setValueAtTime(freq, ctx.currentTime);
            gain.gain.setValueAtTime(gainVal, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + duration);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + duration);
        }

        function playChipSound() {
            playTone(760, 0.05, 'triangle', 0.07);
            setTimeout(() => playTone(1120, 0.05, 'sine', 0.05), 30);
        }

        function playWinSound() {
            [523.25, 659.25, 783.99, 1046.5].forEach((f, i) => {
                setTimeout(() => playTone(f, 0.18, 'triangle', 0.09), i * 85);
            });
        }

        function toggleSonido() {
            sonidoActivo = !sonidoActivo;
            document.getElementById('btnSonido').textContent = sonidoActivo ? '🔊' : '🔇';
        }

        // Dibujar ruleta SVG de 15 casillas
        function dibujarRuletaSVG(casillas) {
            const svg = document.getElementById('ruletaWheelSvg');
            const total = casillas.length;
            const step = 360 / total;
            const rOuter = 148;
            const rInner = 42;
            const rText = 114;

            const coloresFill = {
                rojo: '#dc2626',
                negro: '#18181b',
                verde: '#059669'
            };

            let html = '';
            casillas.forEach((c, idx) => {
                const startDeg = idx * step - step / 2 - 90;
                const endDeg = startDeg + step;
                const startRad = (startDeg * Math.PI) / 180;
                const endRad = (endDeg * Math.PI) / 180;

                const x1 = Math.cos(startRad) * rOuter;
                const y1 = Math.sin(startRad) * rOuter;
                const x2 = Math.cos(endRad) * rOuter;
                const y2 = Math.sin(endRad) * rOuter;

                const x3 = Math.cos(endRad) * rInner;
                const y3 = Math.sin(endRad) * rInner;
                const x4 = Math.cos(startRad) * rInner;
                const y4 = Math.sin(startRad) * rInner;

                const d = [
                    `M ${x1.toFixed(2)} ${y1.toFixed(2)}`,
                    `A ${rOuter} ${rOuter} 0 0 1 ${x2.toFixed(2)} ${y2.toFixed(2)}`,
                    `L ${x3.toFixed(2)} ${y3.toFixed(2)}`,
                    `A ${rInner} ${rInner} 0 0 0 ${x4.toFixed(2)} ${y4.toFixed(2)}`,
                    'Z'
                ].join(' ');

                const midDeg = idx * step;
                const midRad = ((midDeg - 90) * Math.PI) / 180;
                const tx = Math.cos(midRad) * rText;
                const ty = Math.sin(midRad) * rText;

                html += `
                    <path d="${d}" fill="${coloresFill[c.color]}" stroke="rgba(251,191,36,0.45)" stroke-width="1.2"></path>
                    <text x="${tx.toFixed(2)}" y="${ty.toFixed(2)}"
                          fill="#ffffff" font-size="13" font-weight="800"
                          font-family="JetBrains Mono, monospace"
                          text-anchor="middle" dominant-baseline="central"
                          transform="rotate(${midDeg} ${tx.toFixed(2)} ${ty.toFixed(2)})">
                        ${c.numero}
                    </text>
                `;
            });

            svg.innerHTML = html;
        }

        function animarGiroRuleta(indiceCasilla, infoResultado) {
            if (girandoAnimacion) return;
            girandoAnimacion = true;

            const svg = document.getElementById('ruletaWheelSvg');
            const step = 360 / casillasRuleta.length;
            const jitter = (Math.random() * 10 - 5);
            const targetMod = ((360 - indiceCasilla * step + jitter) % 360 + 360) % 360;
            const currentMod = ((rotacionActual % 360) + 360) % 360;
            const delta = (targetMod - currentMod + 360) % 360;

            rotacionActual += 360 * 6 + delta;

            svg.style.transition = 'transform 4.4s cubic-bezier(0.12, 0.85, 0.18, 1)';
            svg.style.transform = `rotate(${rotacionActual}deg)`;

            // Ticks de desaceleración sincronizados
            const tickDelays = [120, 250, 400, 560, 740, 940, 1170, 1430, 1730, 2080, 2480, 2940, 3480, 4020];
            tickDelays.forEach((ms) => {
                setTimeout(() => {
                    if (girandoAnimacion) playTone(460, 0.025, 'square', 0.03);
                }, ms);
            });

            setTimeout(() => {
                girandoAnimacion = false;
                mostrarBannerResultado(infoResultado);
                actualizarTodo();
            }, 4550);
        }

        function mostrarBannerResultado(res) {
            if (!res) return;
            const banner = document.getElementById('bannerResultado');
            const colorTxt = res.color_ganador.toUpperCase();
            const claseColor = res.color_ganador === 'rojo'
                ? 'alert-danger'
                : res.color_ganador === 'verde'
                    ? 'alert-success'
                    : 'alert-dark border border-secondary';

            let detalleGanador = `¡Salió el ${res.numero_ganador} ${colorTxt}!`;
            if (res.ganadores && res.ganadores.length > 0) {
                const nombres = res.ganadores.map(g => `@${g.apodo} (+${Number(g.premio_total).toLocaleString()})`).join(', ');
                detalleGanador += ` 🏆 Ganaron: ${nombres}`;
                if (usuarioActual && res.ganadores.some(g => g.apodo === usuarioActual.apodo)) {
                    playWinSound();
                }
            } else if (res.total_pagado > 0) {
                detalleGanador += ` • Pagó ${Number(res.total_pagado).toLocaleString()} pts`;
                playWinSound();
            } else {
                detalleGanador += ' • La casa ganó esta ronda.';
            }

            banner.className = `alert ${claseColor} text-center fw-bold mb-4 winner-banner`;
            banner.textContent = detalleGanador;
            banner.classList.remove('d-none');
        }

        // Auth UI
        function cambiarTabAuth(tab) {
            document.getElementById('formLogin').classList.toggle('d-none', tab !== 'login');
            document.getElementById('formRegistro').classList.toggle('d-none', tab !== 'registro');
            document.getElementById('formActivar').classList.toggle('d-none', tab !== 'activar');
            document.getElementById('tabLoginBtn').classList.toggle('active', tab === 'login');
            document.getElementById('tabRegistroBtn').classList.toggle('active', tab === 'registro');
        }

        document.querySelectorAll('#swatchPicker .color-swatch').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('#swatchPicker .color-swatch').forEach(b => b.classList.remove('selected'));
                btn.classList.add('selected');
                avatarColorSeleccionado = btn.dataset.color;
            });
        });

        document.getElementById('formLogin').addEventListener('submit', async (e) => {
            e.preventDefault();
            const identificador = document.getElementById('loginIdentificador').value.trim();
            const password = document.getElementById('loginPassword').value;
            const admin_key = document.getElementById('loginAdminKey').value;

            const res = await fetch('api.php?accion=login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ identificador, password, admin_key })
            });
            const data = await res.json();

            if (data.needs_password_setup) {
                document.getElementById('actApodo').value = data.apodo;
                document.getElementById('activarMensaje').textContent = data.mensaje;
                const grpActAdmin = document.getElementById('grupoAdminKeyActivar');
                const inpActAdmin = document.getElementById('actAdminKey');
                grpActAdmin.classList.toggle('d-none', !data.is_admin);
                inpActAdmin.required = Boolean(data.is_admin);
                cambiarTabAuth('activar');
                return;
            }

            if (data.needs_admin_key) {
                document.getElementById('grupoAdminKeyLogin').classList.remove('d-none');
                document.getElementById('loginAdminKey').required = true;
                document.getElementById('loginAdminKey').focus();
                mostrarToast(data.mensaje, 'warning');
                return;
            }

            if (data.error) {
                mostrarToast(data.error, 'error');
                return;
            }
            entrarConUsuario(data.usuario);
        });

        document.getElementById('formRegistro').addEventListener('submit', async (e) => {
            e.preventDefault();
            const payload = {
                apodo: document.getElementById('regApodo').value.trim(),
                nombre_completo: document.getElementById('regNombre').value.trim(),
                email: document.getElementById('regEmail').value.trim(),
                password: document.getElementById('regPassword').value,
                avatar_color: avatarColorSeleccionado
            };

            const res = await fetch('api.php?accion=registro', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.error) {
                mostrarToast(data.error, 'error');
                return;
            }
            mostrarToast('¡Cuenta creada con 10,000 puntos!', 'success');
            entrarConUsuario(data.usuario);
        });

        document.getElementById('formActivar').addEventListener('submit', async (e) => {
            e.preventDefault();
            const payload = {
                apodo: document.getElementById('actApodo').value,
                email: document.getElementById('actEmail').value.trim(),
                nombre_completo: document.getElementById('actNombre').value.trim(),
                password: document.getElementById('actPassword').value,
                admin_key: document.getElementById('actAdminKey').value
            };

            const res = await fetch('api.php?accion=activar_cuenta', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.error) {
                mostrarToast(data.error, 'error');
                return;
            }
            mostrarToast('¡Cuenta protegida y activada!', 'success');
            entrarConUsuario(data.usuario);
        });

        function entrarConUsuario(usuario) {
            usuarioActual = usuario;
            primeraCargaEstado = true;
            document.getElementById('vistaAuth').classList.add('d-none');
            document.getElementById('vistaApp').classList.remove('d-none');
            document.getElementById('infoUsuario').classList.replace('d-none', 'd-flex');
            actualizarTodo();
            if (!pollerId) {
                pollerId = setInterval(actualizarTodo, 2500);
            }
        }

        async function cerrarSesion() {
            await fetch('api.php?accion=logout', { method: 'POST' });
            location.reload();
        }

        function cambiarModo(modo) {
            document.getElementById('panelRuleta').classList.toggle('d-none', modo !== 'ruleta');
            document.getElementById('panelRetos').classList.toggle('d-none', modo !== 'retos');
            document.getElementById('panelAdmin').classList.toggle('d-none', modo !== 'admin');
            document.getElementById('navRuletaBtn').classList.toggle('active', modo === 'ruleta');
            document.getElementById('navRetosBtn').classList.toggle('active', modo === 'retos');
            document.getElementById('navAdminBtn').classList.toggle('active', modo === 'admin');
            if (modo === 'admin') {
                cargarAdminDatos();
            }
        }

        // Fichas rápidas
        function sumarFicha(valor) {
            const input = document.getElementById('montoRuleta');
            const actual = Math.max(0, Number(input.value) || 0);
            input.value = actual + valor;
            playChipSound();
        }

        function ajustarMonto(modo) {
            const input = document.getElementById('montoRuleta');
            const actual = Math.max(50, Number(input.value) || 500);
            const maxSaldo = usuarioActual ? Number(usuarioActual.puntos) : 500;
            if (modo === 'mitad') input.value = Math.max(50, Math.floor(actual / 2));
            else if (modo === 'doble') input.value = Math.min(maxSaldo || actual * 2, actual * 2);
            else if (modo === 'max') input.value = Math.max(50, maxSaldo);
            playChipSound();
        }

        // Acciones Ruleta
        async function apostarRuleta(color) {
            if (girandoAnimacion) {
                mostrarToast('Espera a que termine de girar la ruleta', 'warning');
                return;
            }
            const monto = Number(document.getElementById('montoRuleta').value);
            if (!monto || monto < 50) {
                mostrarToast('La apuesta mínima es de 50 puntos', 'warning');
                return;
            }

            const res = await fetch('api.php?accion=apostar_ruleta', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ color, monto })
            });
            const data = await res.json();
            if (data.error) {
                mostrarToast(data.error, 'error');
                return;
            }
            playChipSound();
            mostrarToast(`Apostaste ${monto.toLocaleString()} pts al ${color.toUpperCase()}`, 'success');
            actualizarTodo();
        }

        async function girarRuleta() {
            if (girandoAnimacion || !partidaActualCache) return;
            const btn = document.getElementById('btnGirarRuleta');
            btn.disabled = true;

            const res = await fetch('api.php?accion=girar_ruleta', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ partida_id: partidaActualCache.id })
            });
            const data = await res.json();
            if (data.error) {
                mostrarToast(data.error, 'error');
                actualizarTodo();
                return;
            }

            ultimaPartidaAnimadaId = data.partida_id;
            document.getElementById('bannerResultado').classList.add('d-none');
            animarGiroRuleta(data.indice_casilla, data);
        }

        async function reclamarBono() {
            const res = await fetch('api.php?accion=reclamar_bono', { method: 'POST' });
            const data = await res.json();
            if (data.error) {
                mostrarToast(data.error, 'warning');
                return;
            }
            playWinSound();
            mostrarToast(data.mensaje, 'success');
            actualizarTodo();
        }

        // Renderizado principal
        async function actualizarTodo() {
            if (girandoAnimacion) return;

            const res = await fetch('api.php?accion=estado');
            const data = await res.json();

            if (girandoAnimacion) return;

            if (Array.isArray(data.casillas) && data.casillas.length > 0 && casillasRuleta !== data.casillas) {
                casillasRuleta = data.casillas;
                if (document.getElementById('ruletaWheelSvg').childElementCount === 0) {
                    dibujarRuletaSVG(casillasRuleta);
                }
            }

            if (!data.yo) {
                // Sesión expirada o no autenticado
                if (usuarioActual !== null) {
                    usuarioActual = null;
                    clearInterval(pollerId);
                    pollerId = null;
                    document.getElementById('vistaAuth').classList.remove('d-none');
                    document.getElementById('vistaApp').classList.add('d-none');
                    document.getElementById('infoUsuario').classList.replace('d-flex', 'd-none');
                }
                return;
            }

            // Si otro amigo giró la ruleta, reproducimos la animación primero antes de revelar los nuevos saldos
            if (data.ultima_finalizada) {
                if (primeraCargaEstado) {
                    ultimaPartidaAnimadaId = data.ultima_finalizada.id;
                } else if (data.ultima_finalizada.id !== ultimaPartidaAnimadaId) {
                    ultimaPartidaAnimadaId = data.ultima_finalizada.id;
                    document.getElementById('bannerResultado').classList.add('d-none');
                    animarGiroRuleta(data.ultima_finalizada.indice_casilla, data.ultima_finalizada);
                    return;
                }
            }
            primeraCargaEstado = false;

            usuarioActual = data.yo;
            renderPerfil(data.yo);
            renderRuleta(data.ruleta, data.historial_ruleta, data.stats_colores, data.mis_ultimas);
            renderRanking(data.ranking);
            renderRetos(data.retos);
        }

        function renderPerfil(yo) {
            const inicial = (yo.apodo || '?').charAt(0).toUpperCase();
            const color = yo.avatar_color || '#e11d48';
            const esAdmin = yo.rol === 'admin';

            document.getElementById('miSaldo').textContent = `💰 ${Number(yo.puntos).toLocaleString()} pts`;
            document.getElementById('miApodoNav').textContent = (esAdmin ? '🛡️ ' : '') + `@${yo.apodo}`;
            const navDot = document.getElementById('miAvatarNav');
            navDot.textContent = inicial;
            navDot.style.backgroundColor = color;

            document.getElementById('navAdminItem').classList.toggle('d-none', !esAdmin);
            document.getElementById('btnBonoRescate').classList.toggle('d-none', Number(yo.puntos) >= 500);

            const perfDot = document.getElementById('perfilAvatar');
            perfDot.textContent = inicial;
            perfDot.style.backgroundColor = color;
            document.getElementById('perfilApodo').innerHTML = `@${escapar(yo.apodo)}` +
                (esAdmin ? ' <span class="badge bg-warning text-dark ms-1">ADMIN</span>' : '') +
                (yo.nombre_completo ? ` • ${escapar(yo.nombre_completo)}` : '');
            document.getElementById('perfilEmail').textContent = yo.email || 'Cuenta estándar';

            document.getElementById('statPuntos').textContent = Number(yo.puntos).toLocaleString();
            document.getElementById('statJugadas').textContent = Number(yo.partidas_jugadas || 0);
            document.getElementById('statGanadas').textContent = Number(yo.partidas_ganadas || 0);
        }

        function renderRuleta(ruleta, historial, stats, misUltimas) {
            partidaActualCache = ruleta;

            document.getElementById('badgeCodigoPartida').textContent = ruleta.codigo;
            document.getElementById('hubPozo').textContent = Number(ruleta.pozo_total).toLocaleString();

            const badgeCupos = document.getElementById('badgeCupos');
            badgeCupos.textContent = `${ruleta.jugadores_count} / ${ruleta.max_jugadores} jugadores`;
            badgeCupos.className = ruleta.mesa_llena
                ? 'badge rounded-pill bg-danger bg-opacity-25 border border-danger text-danger font-mono'
                : 'badge rounded-pill bg-success bg-opacity-25 border border-success text-success font-mono';

            const pct = Math.min(100, (ruleta.jugadores_count / ruleta.max_jugadores) * 100);
            document.getElementById('barraCupos').style.width = `${pct}%`;
            document.getElementById('textoCupos').textContent = `${ruleta.jugadores_count}/${ruleta.max_jugadores} ocupados`;

            // Alerta mesa llena para quien aún no entra
            const bloqueadoPorCupo = ruleta.mesa_llena && !ruleta.estoy_en_mesa;
            document.getElementById('alertaMesaLlena').classList.toggle('d-none', !bloqueadoPorCupo);

            // Totales por color
            document.getElementById('totalRojo').textContent = `${Number(ruleta.totales_color.rojo).toLocaleString()} pts`;
            document.getElementById('totalNegro').textContent = `${Number(ruleta.totales_color.negro).toLocaleString()} pts`;
            document.getElementById('totalVerde').textContent = `${Number(ruleta.totales_color.verde).toLocaleString()} pts`;

            document.getElementById('miRojo').textContent = ruleta.mis_apuestas.rojo > 0 ? `Tuyo: ${Number(ruleta.mis_apuestas.rojo).toLocaleString()}` : '';
            document.getElementById('miNegro').textContent = ruleta.mis_apuestas.negro > 0 ? `Tuyo: ${Number(ruleta.mis_apuestas.negro).toLocaleString()}` : '';
            document.getElementById('miVerde').textContent = ruleta.mis_apuestas.verde > 0 ? `Tuyo: ${Number(ruleta.mis_apuestas.verde).toLocaleString()}` : '';

            document.getElementById('zoneRojo').classList.toggle('has-bet', ruleta.mis_apuestas.rojo > 0);
            document.getElementById('zoneNegro').classList.toggle('has-bet', ruleta.mis_apuestas.negro > 0);
            document.getElementById('zoneVerde').classList.toggle('has-bet', ruleta.mis_apuestas.verde > 0);

            // Botón Girar Ruleta
            const btnGirar = document.getElementById('btnGirarRuleta');
            const hint = document.getElementById('estadoGiroHint');
            const esAdmin = usuarioActual && usuarioActual.rol === 'admin';
            if (girandoAnimacion) {
                btnGirar.disabled = true;
                hint.textContent = '¡Ruleta girando! Suerte a todos...';
            } else if (!ruleta.estoy_en_mesa && !(esAdmin && ruleta.pozo_total > 0)) {
                btnGirar.disabled = true;
                hint.textContent = bloqueadoPorCupo
                    ? 'Mesa llena (10/10). Espera el giro de los jugadores en mesa.'
                    : (esAdmin ? 'Aún no hay apuestas en la mesa para girar.' : 'Apuesta a un color para entrar a la mesa y poder girar.');
            } else {
                btnGirar.disabled = false;
                hint.textContent = ruleta.mesa_llena
                    ? '🔥 ¡Mesa completa 10/10! Lista para girar.'
                    : (!ruleta.estoy_en_mesa && esAdmin
                        ? '🛡️ Puedes girar la mesa como Administrador.'
                        : 'Ya estás en la mesa. Espera más jugadores o gira cuando estén listos.');
            }

            // Grid de 10 cupos
            const seatsHtml = [];
            for (let i = 0; i < ruleta.max_jugadores; i++) {
                const j = ruleta.jugadores[i];
                if (j) {
                    const chips = [];
                    if (j.colores.rojo > 0) chips.push(`<span class="badge bg-danger">R ${Number(j.colores.rojo).toLocaleString()}</span>`);
                    if (j.colores.negro > 0) chips.push(`<span class="badge bg-secondary">N ${Number(j.colores.negro).toLocaleString()}</span>`);
                    if (j.colores.verde > 0) chips.push(`<span class="badge bg-success">V ${Number(j.colores.verde).toLocaleString()}</span>`);
                    const ini = (j.apodo || '?').charAt(0).toUpperCase();
                    seatsHtml.push(`
                        <div class="seat-card occupied">
                            <div class="d-flex align-items-center gap-2 overflow-hidden">
                                <span class="avatar-dot" style="background:${escapar(j.avatar_color)};">${escapar(ini)}</span>
                                <div class="overflow-hidden">
                                    <div class="fw-semibold small text-truncate">@${escapar(j.apodo)}</div>
                                    <div class="d-flex flex-wrap gap-1 mt-1">${chips.join('')}</div>
                                </div>
                            </div>
                            <span class="font-mono small fw-bold text-warning text-nowrap">${Number(j.total_apostado).toLocaleString()}</span>
                        </div>
                    `);
                } else {
                    seatsHtml.push(`
                        <div class="seat-card empty">
                            <span class="small">Cupo #${i + 1} — Libre</span>
                            <span class="small opacity-50">●</span>
                        </div>
                    `);
                }
            }
            document.getElementById('gridCupos').innerHTML = seatsHtml.join('');

            // Historial de bolitas + porcentajes
            const totStats = (stats.rojo + stats.negro + stats.verde) || 1;
            const pRojo = Math.round((stats.rojo / totStats) * 100);
            const pNegro = Math.round((stats.negro / totStats) * 100);
            const pVerde = Math.round((stats.verde / totStats) * 100);
            document.getElementById('statsColoresBar').innerHTML = `
                <span class="text-danger">● Rojo ${pRojo}%</span>
                <span class="text-light">● Negro ${pNegro}%</span>
                <span class="text-success">● Verde ${pVerde}%</span>
            `;

            if (historial && historial.length > 0) {
                document.getElementById('historialBeads').innerHTML = historial.map(h => `
                    <span class="bead bead-${escapar(h.color_ganador)} font-mono"
                          title="${escapar(h.codigo)}: ${h.numero_ganador} ${escapar(h.color_ganador.toUpperCase())} (${h.jugadores_count} jug.)">
                        ${h.numero_ganador}
                    </span>
                `).join('');
            }

            // Mis últimas jugadas
            if (misUltimas && misUltimas.length > 0) {
                document.getElementById('misUltimasJugadas').innerHTML = `
                    <div class="d-flex flex-column gap-2">
                        ${misUltimas.map(m => {
                            const gano = Number(m.ganado) > 0;
                            return `
                            <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-dark bg-opacity-50 border border-secondary border-opacity-25">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="bead bead-${escapar(m.color_ganador)}" style="width:24px;height:24px;font-size:0.7rem;">${m.numero_ganador}</span>
                                    <span>
                                        <strong class="text-light">${escapar(m.codigo)}</strong> •
                                        Apostaste <span class="text-uppercase fw-semibold">${escapar(m.color_apostado)}</span> (${Number(m.apostado).toLocaleString()} pts)
                                    </span>
                                </div>
                                <span class="font-mono fw-bold ${gano ? 'text-success' : 'text-danger'}">
                                    ${gano ? `+${Number(m.ganado).toLocaleString()} pts` : `-${Number(m.apostado).toLocaleString()} pts`}
                                </span>
                            </div>`;
                        }).join('')}
                    </div>
                `;
            }
        }

        function renderRanking(ranking) {
            document.getElementById('listaRanking').innerHTML = ranking.map((u, i) => {
                const ini = (u.apodo || '?').charAt(0).toUpperCase();
                return `
                <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 border-secondary border-opacity-25 ${i === 0 ? 'rank-1' : 'text-light'}">
                    <div class="d-flex align-items-center gap-2 overflow-hidden">
                        <span class="small" style="min-width:24px;">${i === 0 ? '🥇' : i === 1 ? '🥈' : i === 2 ? '🥉' : `#${i+1}`}</span>
                        <span class="avatar-dot" style="width:26px;height:26px;font-size:0.72rem;background:${escapar(u.avatar_color || '#e11d48')};">${escapar(ini)}</span>
                        <div class="overflow-hidden">
                            <div class="text-truncate small fw-semibold">${escapar(u.apodo)}</div>
                            <div class="text-secondary" style="font-size:0.68rem;">${u.partidas_ganadas}/${u.partidas_jugadas} victorias</div>
                        </div>
                    </div>
                    <span class="badge bg-dark border border-secondary font-mono">${Number(u.puntos).toLocaleString()}</span>
                </li>`;
            }).join('');
        }

        function renderRetos(retos) {
            if (!retos || retos.length === 0) {
                document.getElementById('listaRetos').innerHTML = '<div class="card card-bunker p-4 text-center text-secondary">No hay retos todavía. ¡Publica el primero!</div>';
                return;
            }
            document.getElementById('listaRetos').innerHTML = retos.map(r => {
                const puedeResolver = usuarioActual && (
                    r.creador.toLowerCase() === usuarioActual.apodo.toLowerCase() ||
                    usuarioActual.rol === 'admin'
                );
                return `
                <div class="card card-bunker p-3 ${r.estado === 'abierto' ? 'reto-abierto' : 'reto-cerrado'}">
                    <div class="mb-2">
                        <span class="badge ${r.estado === 'abierto' ? 'bg-success' : 'bg-secondary'} mb-1">
                            ${r.estado === 'abierto' ? '🟢 ABIERTO' : `🏁 GANÓ: ${escapar(r.ganador.toUpperCase())}`}
                        </span>
                        <h5 class="fw-bold mb-0">${escapar(r.titulo)}</h5>
                        <small class="text-secondary">Creado por @${escapar(r.creador)} • Pago doble (x2) al ganador</small>
                    </div>

                    <div class="row g-2 text-center my-2">
                        <div class="col-6">
                            <div class="p-2 rounded bg-dark border border-success">
                                <small class="text-success d-block fw-bold">APOSTARON AL SÍ</small>
                                <span class="fs-5 fw-bold font-mono">${Number(r.total_si).toLocaleString()} pts</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 rounded bg-dark border border-danger">
                                <small class="text-danger d-block fw-bold">APOSTARON AL NO</small>
                                <span class="fs-5 fw-bold font-mono">${Number(r.total_no).toLocaleString()} pts</span>
                            </div>
                        </div>
                    </div>

                    ${r.estado === 'abierto' ? `
                        <div class="d-flex flex-wrap gap-2 mt-2 align-items-center">
                            <input type="number" id="monto_${r.id}" class="form-control form-control-sm font-mono" style="width: 120px;" value="1000" min="100" step="100">
                            <button onclick="apostarReto(${r.id}, 'si')" class="btn btn-sm btn-success fw-bold">Apostar SÍ</button>
                            <button onclick="apostarReto(${r.id}, 'no')" class="btn btn-sm btn-danger fw-bold">Apostar NO</button>
                        </div>
                        ${puedeResolver ? `
                            <div class="mt-3 pt-2 border-top border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
                                <small class="text-warning">👑 Define quién ganó:</small>
                                <div class="btn-group btn-group-sm">
                                    <button onclick="resolverReto(${r.id}, 'si')" class="btn btn-outline-success">Ganó SÍ</button>
                                    <button onclick="resolverReto(${r.id}, 'no')" class="btn btn-outline-danger">Ganó NO</button>
                                </div>
                            </div>
                        ` : ''}
                    ` : ''}
                </div>`;
            }).join('');
        }

        // Eventos Retos 1v1
        document.getElementById('formReto').addEventListener('submit', async (e) => {
            e.preventDefault();
            const titulo = document.getElementById('tituloReto').value.trim();
            const res = await fetch('api.php?accion=crear_reto', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ titulo })
            });
            const data = await res.json();
            if (data.error) {
                mostrarToast(data.error, 'error');
                return;
            }
            document.getElementById('tituloReto').value = '';
            mostrarToast('Reto publicado', 'success');
            actualizarTodo();
        });

        async function apostarReto(reto_id, eleccion) {
            const monto = Number(document.getElementById(`monto_${reto_id}`).value);
            const res = await fetch('api.php?accion=apostar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ reto_id, eleccion, monto })
            });
            const data = await res.json();
            if (data.error) mostrarToast(data.error, 'error');
            else {
                playChipSound();
                mostrarToast('Apuesta registrada en el reto', 'success');
            }
            actualizarTodo();
        }

        async function resolverReto(reto_id, ganador) {
            if (!confirm(`¿Confirmas que ganó "${ganador.toUpperCase()}"?`)) return;
            const res = await fetch('api.php?accion=resolver', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ reto_id, ganador })
            });
            const data = await res.json();
            if (data.error) mostrarToast(data.error, 'error');
            else mostrarToast('Reto resuelto y premios pagados', 'success');
            actualizarTodo();
        }

        // Funciones exclusivas del Panel Admin
        let adminUsuariosCache = [];

        function formatearInactividad(segundos, enLinea) {
            if (enLinea) return '<span class="badge bg-success bg-opacity-25 text-success border border-success">🟢 En línea</span>';
            const mins = Math.floor(segundos / 60);
            if (mins < 60) return `<span class="badge bg-warning bg-opacity-25 text-warning border border-warning">🟡 Hace ${Math.max(1, mins)}m</span>`;
            const horas = Math.floor(mins / 60);
            if (horas < 24) return `<span class="badge bg-secondary bg-opacity-25 text-light">⚫ Hace ${horas}h</span>`;
            const dias = Math.floor(horas / 24);
            return `<span class="badge bg-danger bg-opacity-25 text-danger border border-danger">⚫ Hace ${dias}d</span>`;
        }

        async function cargarAdminDatos() {
            const res = await fetch('api.php?accion=admin_datos');
            const data = await res.json();
            if (data.error) {
                mostrarToast(data.error, 'error');
                return;
            }
            adminUsuariosCache = data.usuarios || [];

            if (data.resumen) {
                document.getElementById('admTotalJugadores').textContent = data.resumen.total_jugadores;
                document.getElementById('admEnLinea').textContent = data.resumen.en_linea;
                document.getElementById('admInactivos24').textContent = data.resumen.inactivos_24h;
                document.getElementById('admTotalRondas').textContent = data.resumen.total_rondas;
            }

            renderAdminTabla();

            const retosBox = document.getElementById('adminListaRetos');
            if (!data.retos || data.retos.length === 0) {
                retosBox.innerHTML = '<span class="text-secondary">No hay retos creados.</span>';
            } else {
                retosBox.innerHTML = data.retos.map(r => `
                    <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-dark bg-opacity-50 border border-secondary border-opacity-25">
                        <div class="overflow-hidden me-2">
                            <span class="badge ${r.estado === 'abierto' ? 'bg-success' : 'bg-secondary'} me-1">${escapar(r.estado.toUpperCase())}</span>
                            <strong class="text-light">${escapar(r.titulo)}</strong>
                            <span class="text-secondary">(@${escapar(r.creador)})</span>
                        </div>
                        <button onclick="adminEliminarReto(${r.id})" class="btn btn-sm btn-outline-danger text-nowrap">🗑️ Eliminar</button>
                    </div>
                `).join('');
            }
        }

        function renderAdminTabla() {
            const filtro = document.getElementById('admFiltroEstado').value;
            const lista = adminUsuariosCache.filter(u => {
                if (filtro === 'online') return u.en_linea;
                if (filtro === 'inactivos') return !u.en_linea && u.segundos_inactivo >= 300;
                if (filtro === 'suspendidos') return u.bloqueado === 1;
                return true;
            });

            const tbody = document.getElementById('tablaAdminUsuarios');
            if (lista.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" class="text-center text-secondary py-3">Ningún jugador coincide con ese filtro.</td></tr>';
                return;
            }

            tbody.innerHTML = lista.map(u => {
                const esAdminRow = u.rol === 'admin';
                const suspendido = u.bloqueado === 1;
                return `
                <tr class="${suspendido ? 'opacity-50' : ''}">
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar-dot" style="width:28px;height:28px;font-size:0.75rem;background:${escapar(u.avatar_color)};">${escapar((u.apodo || '?').charAt(0).toUpperCase())}</span>
                            <div>
                                <div class="fw-semibold">
                                    @${escapar(u.apodo)}
                                    ${esAdminRow ? '<span class="badge bg-warning text-dark">ADMIN</span>' : ''}
                                    ${suspendido ? '<span class="badge bg-danger">SUSPENDIDO</span>' : ''}
                                </div>
                                <div class="text-secondary" style="font-size:0.72rem;">${escapar(u.email || 'Sin correo')} • ${u.partidas_ganadas}/${u.partidas_jugadas} vic.</div>
                            </div>
                        </div>
                    </td>
                    <td>${formatearInactividad(u.segundos_inactivo, u.en_linea)}</td>
                    <td class="font-mono fw-bold text-warning">${Number(u.puntos).toLocaleString()}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <button onclick="adminAjustarPuntos(${u.id}, 1000)" class="btn btn-outline-success" title="Sumar 1,000">+1K</button>
                            <button onclick="adminAjustarPuntos(${u.id}, -1000)" class="btn btn-outline-warning" title="Restar 1,000">-1K</button>
                            <button onclick="adminResetearSaldo(${u.id}, '${escapar(u.apodo)}')" class="btn btn-outline-info" title="Fijar en 10,000 pts">10K</button>
                            ${!esAdminRow ? `
                                <button onclick="adminToggleBloqueo(${u.id}, '${escapar(u.apodo)}', ${suspendido ? 1 : 0})" class="btn btn-outline-secondary" title="${suspendido ? 'Reactivar' : 'Suspender'}">
                                    ${suspendido ? '✅' : '🚫'}
                                </button>
                                <button onclick="adminEliminarUsuario(${u.id}, '${escapar(u.apodo)}')" class="btn btn-outline-danger" title="Eliminar cuenta">🗑️</button>
                            ` : ''}
                        </div>
                    </td>
                </tr>`;
            }).join('');
        }

        async function adminAjustarPuntos(usuario_id, delta, fijar = null) {
            const payload = fijar !== null ? { usuario_id, fijar } : { usuario_id, delta };
            const res = await fetch('api.php?accion=admin_ajustar_puntos', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.error) {
                mostrarToast(data.error, 'error');
                return;
            }
            mostrarToast(data.mensaje, 'success');
            cargarAdminDatos();
            actualizarTodo();
        }

        async function adminResetearSaldo(usuario_id, apodo) {
            if (!confirm(`¿Reiniciar el saldo de @${apodo} a 10,000 puntos?`)) return;
            await adminAjustarPuntos(usuario_id, 0, 10000);
        }

        async function adminLimpiarInactivos() {
            const select = document.getElementById('admInactivoMinutos');
            const minutos = Number(select.value);
            const texto = select.options[select.selectedIndex].text;
            const solo_sin_saldo = document.getElementById('admSoloSinSaldo').checked;
            if (!confirm(`¿Eliminar permanentemente a los jugadores (${texto}${solo_sin_saldo ? ', con 0 pts' : ''})?`)) return;

            const res = await fetch('api.php?accion=admin_limpiar_inactivos', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ minutos, solo_sin_saldo })
            });
            const data = await res.json();
            if (data.error) {
                mostrarToast(data.error, 'error');
                return;
            }
            mostrarToast(data.mensaje, data.eliminados > 0 ? 'warning' : 'info');
            cargarAdminDatos();
            actualizarTodo();
        }

        async function adminToggleBloqueo(usuario_id, apodo, estabaBloqueado) {
            const accionTxt = estabaBloqueado ? 'reactivar' : 'suspender';
            if (!confirm(`¿Seguro que deseas ${accionTxt} la cuenta @${apodo}?`)) return;
            const res = await fetch('api.php?accion=admin_toggle_bloqueo', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ usuario_id })
            });
            const data = await res.json();
            if (data.error) {
                mostrarToast(data.error, 'error');
                return;
            }
            mostrarToast(data.mensaje, 'warning');
            cargarAdminDatos();
        }

        async function adminEliminarReto(reto_id) {
            if (!confirm('¿Eliminar este reto? (Si sigue abierto se reembolsarán las apuestas)')) return;
            const res = await fetch('api.php?accion=admin_eliminar_reto', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ reto_id })
            });
            const data = await res.json();
            if (data.error) {
                mostrarToast(data.error, 'error');
                return;
            }
            mostrarToast(data.mensaje, 'warning');
            cargarAdminDatos();
            actualizarTodo();
        }

        async function adminCancelarRonda() {
            if (!confirm('¿Cancelar la ronda actual y devolver las apuestas a todos los jugadores?')) return;
            const res = await fetch('api.php?accion=admin_cancelar_ronda', { method: 'POST' });
            const data = await res.json();
            if (data.error) {
                mostrarToast(data.error, 'error');
                return;
            }
            mostrarToast(data.mensaje, 'warning');
            actualizarTodo();
        }

        async function adminEliminarUsuario(usuario_id, apodo) {
            if (!confirm(`¿Seguro que quieres eliminar la cuenta @${apodo}?`)) return;
            const res = await fetch('api.php?accion=admin_eliminar_usuario', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ usuario_id })
            });
            const data = await res.json();
            if (data.error) {
                mostrarToast(data.error, 'error');
                return;
            }
            mostrarToast(data.mensaje, 'warning');
            cargarAdminDatos();
            actualizarTodo();
        }

        // Arranque inicial: dibujar ruleta y comprobar si ya hay sesión activa en PHP
        dibujarRuletaSVG(casillasRuleta);
        (async function comprobarSesionInicial() {
            const res = await fetch('api.php?accion=estado');
            const data = await res.json();
            if (data.yo) {
                entrarConUsuario(data.yo);
            }
        })();
    </script>
</body>
</html>
