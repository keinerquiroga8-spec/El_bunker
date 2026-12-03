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
    <link rel="stylesheet" href="assets/css/estilos.css">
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
