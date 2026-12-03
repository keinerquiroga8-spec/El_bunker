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
