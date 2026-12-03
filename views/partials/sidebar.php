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
