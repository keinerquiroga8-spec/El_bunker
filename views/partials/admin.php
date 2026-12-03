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
