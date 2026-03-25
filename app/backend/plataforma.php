<?php
// ============================================================
// plataforma.php — Plataforma de jocs (pàgina principal post-login)
// ============================================================
// Propòsit: Mostrar els jocs disponibles i gestionar la lògica de:
//   · Guardar puntuació via AJAX (fetch POST)
//   · Mostrar missatge de benvinguda personalitzat
// Els jocs s'executen dins d'un modal al navegador amb canvas HTML5.
// ============================================================

require_once __DIR__ . '/../includes/auth.php';

// Protegim la pàgina: cal haver iniciat sessió
requereixLogin();

// Recollim les dades de l'usuari de la sessió
$usuari = getUsuariSessio();

// ---- Endpoint AJAX per guardar puntuació ----
// Si arriba una petició POST amb Content-Type JSON, la processem i sortim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Llegim el cos de la petició JSON
    $body = json_decode(file_get_contents('php://input'), true);

    // Validen que els camps existeixin
    if (isset($body['joc'], $body['puntuacio'])) {
        require_once __DIR__ . '/../includes/auth.php';
        guardarPuntuacio(
            (int) $usuari['id'],
            (string) $body['joc'],
            (int) $body['puntuacio']
        );
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        exit;
    }

    // Petició invàlida
    http_response_code(400);
    echo json_encode(['error' => 'Dades invàlides']);
    exit;
}

// Llista de jocs disponibles (podria venir de la BD en una versió futura)
$jocs = [
    [
        'id'          => 'snake',
        'nom'         => 'Snake',
        'icona'       => '🐍',
        'descripcio'  => 'Menja la màxima quantitat de menjar sense xocar-te.',
        'controls'    => 'Fletxes del teclat',
    ],
    [
        'id'          => 'tetris',
        'nom'         => 'Tetris',
        'icona'       => '🟦',
        'descripcio'  => 'Encaixa les peces i elimina línies horitzontals.',
        'controls'    => '← → per moure, ↑ per girar, ↓ per baixar ràpid',
    ],
    [
        'id'          => 'pong',
        'nom'         => 'Pong',
        'icona'       => '🏓',
        'descripcio'  => 'Juga contra la IA en el clàssic joc de pala i pilota.',
        'controls'    => '↑ ↓ per moure la pala',
    ],
    [
        'id'          => 'memory',
        'nom'         => 'Memory',
        'icona'       => '🃏',
        'descripcio'  => 'Troba totes les parelles de cartes en el menor temps.',
        'controls'    => 'Clic del ratolí',
    ],
    [
        'id'          => '2048',
        'nom'         => '2048',
        'icona'       => '🔢',
        'descripcio'  => 'Combina números iguals fins arribar a la fitxa 2048.',
        'controls'    => 'Fletxes del teclat',
    ],
];
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plataforma de Jocs — Arcade Hub</title>
    <link rel="stylesheet" href="/static/css/main.css">
</head>
<body>

<!-- ====================================================
     BARRA DE NAVEGACIÓ
     ==================================================== -->
<nav class="navbar">
    <a class="navbar-brand" href="/plataforma.php">
        <span>🎮</span> Arcade Hub
    </a>
    <div class="navbar-links">
        <span class="navbar-usuari">Hola, <?= htmlspecialchars($usuari['nom']) ?>!</span>
        <a href="/perfil.php">Perfil</a>
        <a href="/ranking.php">Rànquing</a>
        <a href="/index.php?accio=logout" class="btn btn-secundari btn-petit">Sortir</a>
    </div>
</nav>

<!-- ====================================================
     CAPÇALERA DE SECCIÓ
     ==================================================== -->
<main class="contenidor">
    <section class="seccio-capçalera">
        <h2>Tria un joc</h2>
        <p>Selecciona qualsevol joc per començar a jugar. Les teves puntuacions es guarden automàticament.</p>
    </section>

    <!-- ====================================================
         GRID DE TARGETES DE JOCS
         ==================================================== -->
    <div class="grid-jocs">
        <?php foreach ($jocs as $joc): ?>
        <div class="targeta-joc">
            <div class="targeta-icona"><?= $joc['icona'] ?></div>
            <h3 class="targeta-nom"><?= htmlspecialchars($joc['nom']) ?></h3>
            <p class="targeta-desc"><?= htmlspecialchars($joc['descripcio']) ?></p>
            <p class="targeta-controls"><strong>Controls:</strong> <?= htmlspecialchars($joc['controls']) ?></p>
            <button
                class="btn btn-primari btn-ample"
                onclick="obrirJoc('<?= $joc['id'] ?>')"
            >
                Jugar
            </button>
        </div>
        <?php endforeach; ?>
    </div>
</main>

<!-- ====================================================
     MODAL DEL JOC (canvas + overlay)
     ==================================================== -->
<div id="modal-joc" class="modal-overlay" style="display:none" role="dialog" aria-modal="true">
    <div class="modal-contingut">

        <!-- Capçalera del modal -->
        <div class="modal-capçalera">
            <div>
                <span id="modal-icona" class="modal-icona-joc"></span>
                <h2 id="modal-titol" class="modal-titol-joc"></h2>
            </div>
            <div class="modal-accions">
                <span id="puntuacio-actual" class="puntuacio-display">0</span>
                <button id="btn-reiniciar" class="btn btn-secundari btn-petit" onclick="reiniciarJocActual()">
                    Reiniciar
                </button>
                <button class="btn btn-perill btn-petit" onclick="tancarModal()">✕ Sortir</button>
            </div>
        </div>

        <!-- Canvas on es renderitza el joc -->
        <div class="canvas-embolcall">
            <canvas id="canvas-joc" width="480" height="480"></canvas>

            <!-- Pantalla de game over que s'ensenya sobre el canvas -->
            <div id="pantalla-gameover" class="pantalla-gameover" style="display:none">
                <h3>Partida acabada</h3>
                <p>Puntuació: <strong id="puntuacio-final">0</strong></p>
                <button class="btn btn-primari" onclick="reiniciarJocActual()">Jugar de nou</button>
                <button class="btn btn-secundari" onclick="tancarModal()">Sortir</button>
            </div>
        </div>

    </div>
</div>

<script src="/static/js/main.js"></script>
<script>
// ============================================================
// GESTIÓ DEL MODAL I PUNTUACIONS
// ============================================================

// Referència al joc actiu i el seu bucle d'animació
let jocActiu   = null;
let animacioId = null;

// Mapa de metadades dels jocs (icona i nom per al modal)
const metadataJocs = {
    snake:  { nom: 'Snake',  icona: '🐍' },
    tetris: { nom: 'Tetris', icona: '🟦' },
    pong:   { nom: 'Pong',   icona: '🏓' },
    memory: { nom: 'Memory', icona: '🃏' },
    '2048': { nom: '2048',   icona: '🔢' },
};

/**
 * Obre el modal i inicialitza el joc seleccionat.
 * @param {string} idJoc — identificador del joc ('snake', 'tetris', etc.)
 */
function obrirJoc(idJoc) {
    // Aturem qualsevol joc anterior
    if (animacioId) cancelAnimationFrame(animacioId);
    jocActiu = idJoc;

    // Actualitzem el modal amb les dades del joc
    const meta = metadataJocs[idJoc];
    document.getElementById('modal-titol').textContent = meta.nom;
    document.getElementById('modal-icona').textContent  = meta.icona;
    document.getElementById('puntuacio-actual').textContent = '0';
    document.getElementById('pantalla-gameover').style.display = 'none';

    // Mostrem el modal
    document.getElementById('modal-joc').style.display = 'flex';
    document.body.style.overflow = 'hidden'; // Evitem scroll del fons

    // Inicialitzem el joc corresponent
    const canvas = document.getElementById('canvas-joc');
    const ctx    = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    switch (idJoc) {
        case 'snake':  iniciarSnake(canvas, ctx);  break;
        case 'tetris': iniciarTetris(canvas, ctx); break;
        case 'pong':   iniciarPong(canvas, ctx);   break;
        case 'memory': iniciarMemory(canvas, ctx); break;
        case '2048':   iniciar2048(canvas, ctx);   break;
    }
}

/** Reinicia el joc actiu sense tancar el modal */
function reiniciarJocActual() {
    if (jocActiu) obrirJoc(jocActiu);
}

/** Tanca el modal i neteja els recursos del joc */
function tancarModal() {
    if (animacioId) cancelAnimationFrame(animacioId);
    animacioId = null;

    // Eliminem listeners de teclat per evitar duplicats
    document.removeEventListener('keydown', gestorTeclat);

    document.getElementById('modal-joc').style.display = 'none';
    document.body.style.overflow = '';
    jocActiu = null;
}

// Tanquem el modal en prémer Escape
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') tancarModal();
});

/**
 * Actualitza el marcador a la pantalla.
 * @param {number} punts — puntuació nova
 */
function actualitzarPuntuacio(punts) {
    document.getElementById('puntuacio-actual').textContent = punts;
}

/**
 * Mostra la pantalla de game over i envia la puntuació al servidor.
 * @param {number} punts — puntuació final de la partida
 */
function gameOver(punts) {
    if (animacioId) cancelAnimationFrame(animacioId);

    document.getElementById('puntuacio-final').textContent = punts;
    document.getElementById('pantalla-gameover').style.display = 'flex';

    // Enviem la puntuació al servidor via fetch (AJAX)
    // La mateixa pàgina actua com a endpoint si arriba POST JSON
    fetch('/plataforma.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ joc: jocActiu, puntuacio: punts }),
    })
    .then(r => r.json())
    .then(d => console.log('[Puntuació guardada]', d))
    .catch(e => console.error('[Error guardant puntuació]', e));
}

// ============================================================
// VARIABLE GLOBAL PER AL GESTOR DE TECLAT (es reassigna per joc)
// ============================================================
let gestorTeclat = () => {};


// ============================================================
// JOC 1: SNAKE
// ============================================================
// Mecànica: la serp es mou en una graella. Cada cop que menja
// un fruit creix i suma punts. Xocar amb la paret o amb ella
// mateixa acaba la partida.

function iniciarSnake(canvas, ctx) {
    const MIDA_CEL = 20;          // Mida en píxels de cada cel·la de la graella
    const COLS  = canvas.width  / MIDA_CEL;  // 24 columnes
    const FILES = canvas.height / MIDA_CEL;  // 24 files
    const VELOCITAT_MS = 120;     // Mil·lisegons entre cada moviment

    let serp      = [{ x: 12, y: 12 }];  // La serp comença al centre
    let direccio  = { x: 1, y: 0 };      // Moviment inicial cap a la dreta
    let seguent   = { x: 1, y: 0 };      // Pròxima direcció (pendent d'aplicar)
    let fruit     = null;
    let punts     = 0;
    let ultimTemps = 0;

    // Generem la posició aleatòria del fruit (evitant la serp)
    function generarFruit() {
        let pos;
        do {
            pos = {
                x: Math.floor(Math.random() * COLS),
                y: Math.floor(Math.random() * FILES),
            };
        } while (serp.some(s => s.x === pos.x && s.y === pos.y));
        fruit = pos;
    }

    generarFruit();

    // Gestionem les tecles de fletxa
    gestorTeclat = function(e) {
        switch (e.key) {
            case 'ArrowUp':    if (direccio.y !== 1)  seguent = { x: 0, y: -1 }; break;
            case 'ArrowDown':  if (direccio.y !== -1) seguent = { x: 0, y: 1 };  break;
            case 'ArrowLeft':  if (direccio.x !== 1)  seguent = { x: -1, y: 0 }; break;
            case 'ArrowRight': if (direccio.x !== -1) seguent = { x: 1, y: 0 };  break;
        }
        // Evitem que les fletxes facin scroll a la pàgina
        if (['ArrowUp','ArrowDown','ArrowLeft','ArrowRight'].includes(e.key)) {
            e.preventDefault();
        }
    };
    document.addEventListener('keydown', gestorTeclat);

    // Dibuixem l'estat actual del joc
    function dibuixar() {
        // Fons
        ctx.fillStyle = '#111827';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        // Graella subtil
        ctx.strokeStyle = '#1f2937';
        ctx.lineWidth = 0.5;
        for (let x = 0; x < COLS; x++) {
            for (let y = 0; y < FILES; y++) {
                ctx.strokeRect(x * MIDA_CEL, y * MIDA_CEL, MIDA_CEL, MIDA_CEL);
            }
        }

        // Serp — cada segment és un rectangle arrodonit
        serp.forEach((seg, i) => {
            ctx.fillStyle = i === 0 ? '#6366f1' : '#818cf8'; // Cap més fosc
            ctx.beginPath();
            ctx.roundRect(
                seg.x * MIDA_CEL + 1, seg.y * MIDA_CEL + 1,
                MIDA_CEL - 2, MIDA_CEL - 2, 4
            );
            ctx.fill();
        });

        // Fruit — cercle vermell
        if (fruit) {
            ctx.fillStyle = '#f87171';
            ctx.beginPath();
            ctx.arc(
                fruit.x * MIDA_CEL + MIDA_CEL / 2,
                fruit.y * MIDA_CEL + MIDA_CEL / 2,
                MIDA_CEL / 2 - 2, 0, Math.PI * 2
            );
            ctx.fill();
        }
    }

    // Bucle principal del joc
    function bucle(timestamp) {
        animacioId = requestAnimationFrame(bucle);

        // Actualitzem l'estat només cada VELOCITAT_MS mil·lisegons
        if (timestamp - ultimTemps < VELOCITAT_MS) {
            dibuixar();
            return;
        }
        ultimTemps = timestamp;

        // Apliquem la nova direcció
        direccio = { ...seguent };

        // Calculem la nova posició del cap
        const nouCap = {
            x: serp[0].x + direccio.x,
            y: serp[0].y + direccio.y,
        };

        // Comprovem col·lisió amb les parets
        if (nouCap.x < 0 || nouCap.x >= COLS || nouCap.y < 0 || nouCap.y >= FILES) {
            cancelAnimationFrame(animacioId);
            dibuixar();
            gameOver(punts);
            return;
        }

        // Comprovem col·lisió amb ella mateixa (sense el cul que es mourà)
        if (serp.some(s => s.x === nouCap.x && s.y === nouCap.y)) {
            cancelAnimationFrame(animacioId);
            dibuixar();
            gameOver(punts);
            return;
        }

        // Afegim el nou cap a la serp
        serp.unshift(nouCap);

        // Si ha menjat el fruit, generem-ne un de nou i sumem punts
        if (fruit && nouCap.x === fruit.x && nouCap.y === fruit.y) {
            punts += 10;
            actualitzarPuntuacio(punts);
            generarFruit();
        } else {
            // Si no ha menjat, eliminem el cul (la serp es mou)
            serp.pop();
        }

        dibuixar();
    }

    animacioId = requestAnimationFrame(bucle);
}


// ============================================================
// JOC 2: TETRIS
// ============================================================
// Mecànica: peces de 4 cel·les (tetrominós) cauen des de dalt.
// El jugador les pot moure i girar per omplir línies horitzontals.
// En completar una línia, desapareix i es guanyen punts.

function iniciarTetris(canvas, ctx) {
    const COLS     = 10;
    const FILES    = 20;
    const MIDA_CEL = canvas.width / COLS;   // 48px per cel·la
    const VELOCITAT_INICIAL = 600;           // ms entre cada caiguda

    // Definició dels 7 tetrominós estàndard (matrius de 4x4)
    const PECES = {
        I: { forma: [[1,1,1,1]], color: '#22d3ee' },
        O: { forma: [[1,1],[1,1]], color: '#facc15' },
        T: { forma: [[0,1,0],[1,1,1]], color: '#a855f7' },
        S: { forma: [[0,1,1],[1,1,0]], color: '#4ade80' },
        Z: { forma: [[1,1,0],[0,1,1]], color: '#f87171' },
        J: { forma: [[1,0,0],[1,1,1]], color: '#60a5fa' },
        L: { forma: [[0,0,1],[1,1,1]], color: '#fb923c' },
    };

    // Tauler de joc: matriu de FILES x COLS (0 = buit, string = color)
    let tauler = Array.from({ length: FILES }, () => Array(COLS).fill(0));
    let peca   = null;
    let punts  = 0;
    let velocitat = VELOCITAT_INICIAL;
    let ultimCaiguda = 0;

    // Crea una nova peça aleatòria al capdamunt del tauler
    function novaPeca() {
        const claus = Object.keys(PECES);
        const clau  = claus[Math.floor(Math.random() * claus.length)];
        const def   = PECES[clau];
        peca = {
            forma:  def.forma.map(f => [...f]),
            color:  def.color,
            x:      Math.floor((COLS - def.forma[0].length) / 2),
            y:      0,
        };

        // Si la peça nova ja col·lisiona → GAME OVER
        if (col·lisiona(peca, 0, 0)) {
            gameOver(punts);
            peca = null;
        }
    }

    // Comprova si la peça col·lisiona en la posició (peca.x + dx, peca.y + dy)
    function col·lisiona(p, dx, dy, formaAlternativa = null) {
        const forma = formaAlternativa || p.forma;
        for (let f = 0; f < forma.length; f++) {
            for (let c = 0; c < forma[f].length; c++) {
                if (!forma[f][c]) continue;
                const nx = p.x + c + dx;
                const ny = p.y + f + dy;
                if (nx < 0 || nx >= COLS || ny >= FILES) return true;
                if (ny >= 0 && tauler[ny][nx]) return true;
            }
        }
        return false;
    }

    // Bloqueja la peça al tauler quan no pot baixar més
    function bloquejarPeca() {
        peca.forma.forEach((fila, f) => {
            fila.forEach((cel, c) => {
                if (cel) tauler[peca.y + f][peca.x + c] = peca.color;
            });
        });
        eliminarLinies();
        novaPeca();
    }

    // Elimina les línies completes i suma punts
    function eliminarLinies() {
        let liniesEliminades = 0;
        for (let f = FILES - 1; f >= 0; f--) {
            if (tauler[f].every(c => c !== 0)) {
                tauler.splice(f, 1);
                tauler.unshift(Array(COLS).fill(0));
                liniesEliminades++;
                f++; // Tornem a revisar la mateixa fila
            }
        }
        // Sistema de puntuació: més línies alhora = més punts
        const PUNTS_LINIA = [0, 100, 300, 500, 800];
        punts += PUNTS_LINIA[liniesEliminades] || 0;
        actualitzarPuntuacio(punts);

        // Augmentem la velocitat cada 500 punts
        velocitat = Math.max(100, VELOCITAT_INICIAL - Math.floor(punts / 500) * 50);
    }

    // Gira una matriu 90° en sentit horari
    function girar(forma) {
        const files = forma.length, cols = forma[0].length;
        return Array.from({ length: cols }, (_, c) =>
            Array.from({ length: files }, (_, f) => forma[files - 1 - f][c])
        );
    }

    // Controls del teclat
    gestorTeclat = function(e) {
        if (!peca) return;
        switch (e.key) {
            case 'ArrowLeft':
                if (!col·lisiona(peca, -1, 0)) peca.x--;
                break;
            case 'ArrowRight':
                if (!col·lisiona(peca, 1, 0)) peca.x++;
                break;
            case 'ArrowDown':
                if (!col·lisiona(peca, 0, 1)) peca.y++;
                else bloquejarPeca();
                break;
            case 'ArrowUp': {
                const girada = girar(peca.forma);
                if (!col·lisiona(peca, 0, 0, girada)) peca.forma = girada;
                break;
            }
            case ' ': {
                // Hard drop: la peça cau fins al fons immediatament
                while (!col·lisiona(peca, 0, 1)) peca.y++;
                bloquejarPeca();
                break;
            }
        }
        if (['ArrowUp','ArrowDown','ArrowLeft','ArrowRight',' '].includes(e.key)) {
            e.preventDefault();
        }
    };
    document.addEventListener('keydown', gestorTeclat);

    // Dibuixa el tauler i la peça activa
    function dibuixar() {
        ctx.fillStyle = '#111827';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        // Dibuixem el tauler (cel·les bloquejades)
        tauler.forEach((fila, f) => {
            fila.forEach((color, c) => {
                if (color) {
                    ctx.fillStyle = color;
                    ctx.fillRect(c * MIDA_CEL + 1, f * MIDA_CEL + 1, MIDA_CEL - 2, MIDA_CEL - 2);
                }
            });
        });

        // Graella
        ctx.strokeStyle = '#1f2937';
        ctx.lineWidth = 0.5;
        for (let f = 0; f <= FILES; f++) ctx.strokeRect(0, f * MIDA_CEL, canvas.width, 0);
        for (let c = 0; c <= COLS; c++) ctx.strokeRect(c * MIDA_CEL, 0, 0, canvas.height);

        // Dibuixem la peça activa
        if (peca) {
            // Primer la "fantasma" (on aterrarà)
            let fantasmaY = peca.y;
            while (!col·lisiona(peca, 0, fantasmaY - peca.y + 1)) fantasmaY++;
            peca.forma.forEach((fila, f) => {
                fila.forEach((cel, c) => {
                    if (cel) {
                        ctx.fillStyle = peca.color + '44'; // Transparent
                        ctx.fillRect(
                            (peca.x + c) * MIDA_CEL + 1,
                            (fantasmaY + f) * MIDA_CEL + 1,
                            MIDA_CEL - 2, MIDA_CEL - 2
                        );
                    }
                });
            });

            // Peça real
            peca.forma.forEach((fila, f) => {
                fila.forEach((cel, c) => {
                    if (cel) {
                        ctx.fillStyle = peca.color;
                        ctx.fillRect(
                            (peca.x + c) * MIDA_CEL + 1,
                            (peca.y + f) * MIDA_CEL + 1,
                            MIDA_CEL - 2, MIDA_CEL - 2
                        );
                    }
                });
            });
        }
    }

    // Bucle principal
    function bucle(timestamp) {
        animacioId = requestAnimationFrame(bucle);

        if (timestamp - ultimCaiguda > velocitat) {
            ultimCaiguda = timestamp;
            if (peca) {
                if (!col·lisiona(peca, 0, 1)) {
                    peca.y++;
                } else {
                    bloquejarPeca();
                }
            }
        }

        dibuixar();
    }

    novaPeca();
    animacioId = requestAnimationFrame(bucle);
}


// ============================================================
// JOC 3: PONG
// ============================================================
// Mecànica: pala del jugador (dreta) vs pala IA (esquerra).
// La pilota rebota a les parets i les palets. Si la pilota
// surt per un costat, l'altre jugador puntua.

function iniciarPong(canvas, ctx) {
    const AMPLE = canvas.width;
    const ALT   = canvas.height;

    const MIDA_PALA    = 80;
    const GRUIX_PALA   = 12;
    const RADI_PILOTA  = 8;
    const VELOCITAT_PALA = 5;
    const PUNTS_GUANYAR  = 5;

    let estat = {
        pilota: { x: AMPLE / 2, y: ALT / 2, vx: 4, vy: 3 },
        jugador: { y: ALT / 2 - MIDA_PALA / 2, punts: 0 },
        ia:      { y: ALT / 2 - MIDA_PALA / 2, punts: 0 },
        tecles:  { amunt: false, avall: false },
        finalitzat: false,
    };

    // Controls: tecles amunt/avall
    gestorTeclat = function(e) {
        const pressed = (e.type === 'keydown');
        if (e.key === 'ArrowUp')   { estat.tecles.amunt = pressed; e.preventDefault(); }
        if (e.key === 'ArrowDown') { estat.tecles.avall = pressed; e.preventDefault(); }
    };
    document.addEventListener('keydown',  gestorTeclat);
    document.addEventListener('keyup',    gestorTeclat);

    function reiniciarPilota(direccio) {
        estat.pilota = {
            x: AMPLE / 2, y: ALT / 2,
            vx: 4 * direccio,
            vy: (Math.random() * 4 - 2),
        };
    }

    function actualitzarEstat() {
        const p = estat.pilota;
        const j = estat.jugador;
        const ia = estat.ia;

        // Moviment del jugador
        if (estat.tecles.amunt) j.y = Math.max(0, j.y - VELOCITAT_PALA);
        if (estat.tecles.avall) j.y = Math.min(ALT - MIDA_PALA, j.y + VELOCITAT_PALA);

        // IA: segueix la pilota suaument
        const centrIA = ia.y + MIDA_PALA / 2;
        if (centrIA < p.y - 5) ia.y = Math.min(ALT - MIDA_PALA, ia.y + 3.5);
        if (centrIA > p.y + 5) ia.y = Math.max(0, ia.y - 3.5);

        // Moviment de la pilota
        p.x += p.vx;
        p.y += p.vy;

        // Rebot a la paret superior/inferior
        if (p.y - RADI_PILOTA <= 0)        { p.y = RADI_PILOTA;        p.vy *= -1; }
        if (p.y + RADI_PILOTA >= ALT)       { p.y = ALT - RADI_PILOTA; p.vy *= -1; }

        // Col·lisió amb la pala del jugador (dreta)
        const xJugador = AMPLE - GRUIX_PALA - RADI_PILOTA;
        if (p.x >= xJugador && p.y >= j.y && p.y <= j.y + MIDA_PALA && p.vx > 0) {
            p.vx *= -1.05; // Accelerem lleugerament
            p.vy += (p.y - (j.y + MIDA_PALA / 2)) * 0.1;
        }

        // Col·lisió amb la pala de la IA (esquerra)
        const xIA = GRUIX_PALA + RADI_PILOTA;
        if (p.x <= xIA && p.y >= ia.y && p.y <= ia.y + MIDA_PALA && p.vx < 0) {
            p.vx *= -1.05;
            p.vy += (p.y - (ia.y + MIDA_PALA / 2)) * 0.1;
        }

        // Limitem la velocitat màxima
        p.vx = Math.min(Math.max(p.vx, -12), 12);
        p.vy = Math.min(Math.max(p.vy, -8), 8);

        // Punt: la pilota surt per la dreta → punt per la IA
        if (p.x > AMPLE + RADI_PILOTA) {
            ia.punts++;
            actualitzarPuntuacio(j.punts * 10);
            if (ia.punts >= PUNTS_GUANYAR) { gameOver(j.punts * 10); estat.finalitzat = true; return; }
            reiniciarPilota(-1);
        }

        // Punt: la pilota surt per l'esquerra → punt pel jugador
        if (p.x < -RADI_PILOTA) {
            j.punts++;
            actualitzarPuntuacio(j.punts * 10);
            if (j.punts >= PUNTS_GUANYAR) { gameOver(j.punts * 10); estat.finalitzat = true; return; }
            reiniciarPilota(1);
        }
    }

    function dibuixar() {
        ctx.fillStyle = '#111827';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        // Línia central puntejada
        ctx.strokeStyle = '#374151';
        ctx.setLineDash([10, 10]);
        ctx.beginPath();
        ctx.moveTo(AMPLE / 2, 0);
        ctx.lineTo(AMPLE / 2, ALT);
        ctx.stroke();
        ctx.setLineDash([]);

        // Puntuacions
        ctx.fillStyle = '#f9fafb';
        ctx.font = 'bold 32px monospace';
        ctx.textAlign = 'center';
        ctx.fillText(estat.ia.punts,      AMPLE / 4,     50);
        ctx.fillText(estat.jugador.punts, AMPLE * 3 / 4, 50);

        // Etiquetes
        ctx.font = '12px sans-serif';
        ctx.fillStyle = '#6b7280';
        ctx.fillText('IA', AMPLE / 4, 70);
        ctx.fillText('Tu', AMPLE * 3 / 4, 70);

        // Pilota
        ctx.fillStyle = '#f9fafb';
        ctx.beginPath();
        ctx.arc(estat.pilota.x, estat.pilota.y, RADI_PILOTA, 0, Math.PI * 2);
        ctx.fill();

        // Pala jugador (dreta)
        ctx.fillStyle = '#6366f1';
        ctx.beginPath();
        ctx.roundRect(AMPLE - GRUIX_PALA, estat.jugador.y, GRUIX_PALA, MIDA_PALA, 4);
        ctx.fill();

        // Pala IA (esquerra)
        ctx.fillStyle = '#f87171';
        ctx.beginPath();
        ctx.roundRect(0, estat.ia.y, GRUIX_PALA, MIDA_PALA, 4);
        ctx.fill();
    }

    function bucle() {
        animacioId = requestAnimationFrame(bucle);
        if (!estat.finalitzat) actualitzarEstat();
        dibuixar();
    }

    animacioId = requestAnimationFrame(bucle);
}


// ============================================================
// JOC 4: MEMORY (Parelles de cartes)
// ============================================================
// Mecànica: 16 cartes girades cap avall (8 parelles d'emojis).
// El jugador gira 2 cartes a cada torn. Si coincideixen,
// es queden obertes. L'objectiu és trobar totes les parelles.
// La puntuació es basa en el nombre d'intents (menys = millor).

function iniciarMemory(canvas, ctx) {
    const EMOJIS    = ['🦊','🐉','🌙','⚡','🍀','🎵','💎','🔮'];
    const PARELLES  = [...EMOJIS, ...EMOJIS]; // 16 cartes (8 parelles)
    const COLS = 4, FILES = 4;
    const MARG = 16;
    const MIDA_CARTA = (canvas.width - MARG * (COLS + 1)) / COLS;

    // Barregem les cartes (Fisher-Yates)
    const cartes = PARELLES
        .sort(() => Math.random() - 0.5)
        .map((emoji, i) => ({
            id:        i,
            emoji,
            girada:    false,
            trobada:   false,
            x:         MARG + (i % COLS) * (MIDA_CARTA + MARG),
            y:         MARG + Math.floor(i / COLS) * (MIDA_CARTA + MARG),
        }));

    let seleccionades = [];  // Màxim 2 cartes seleccionades alhora
    let intents       = 0;
    let bloquejat     = false; // Evitem clics durant l'animació de comparació

    // Gestionem el clic al canvas
    canvas.addEventListener('click', gestionarClic);

    function gestionarClic(e) {
        if (bloquejat) return;

        const rect = canvas.getBoundingClientRect();
        const mx   = e.clientX - rect.left;
        const my   = e.clientY - rect.top;

        // Detectem quina carta s'ha clicat
        const carta = cartes.find(c =>
            !c.girada && !c.trobada &&
            mx >= c.x && mx <= c.x + MIDA_CARTA &&
            my >= c.y && my <= c.y + MIDA_CARTA
        );

        if (!carta || seleccionades.includes(carta)) return;

        carta.girada = true;
        seleccionades.push(carta);

        if (seleccionades.length === 2) {
            intents++;
            bloquejat = true;

            // Comprovem si és una parella
            if (seleccionades[0].emoji === seleccionades[1].emoji) {
                seleccionades[0].trobada = true;
                seleccionades[1].trobada = true;
                seleccionades = [];
                bloquejat = false;

                // Comprovem si s'han trobat totes les parelles
                if (cartes.every(c => c.trobada)) {
                    const puntuacio = Math.max(0, 1000 - intents * 50);
                    actualitzarPuntuacio(puntuacio);
                    setTimeout(() => gameOver(puntuacio), 500);
                }
            } else {
                // No coincideixen: girem les cartes de nou després d'un moment
                setTimeout(() => {
                    seleccionades.forEach(c => c.girada = false);
                    seleccionades = [];
                    bloquejat = false;
                }, 900);
            }

            // Puntuació en viu: màxim 1000 menys 50 per intent
            actualitzarPuntuacio(Math.max(0, 1000 - intents * 50));
        }
    }

    function dibuixar() {
        ctx.fillStyle = '#111827';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        // Comptador d'intents
        ctx.fillStyle = '#6b7280';
        ctx.font = '13px sans-serif';
        ctx.textAlign = 'left';
        ctx.fillText(`Intents: ${intents}`, 10, canvas.height - 8);

        cartes.forEach(carta => {
            ctx.save();

            if (carta.trobada) {
                // Carta trobada: fons verd
                ctx.fillStyle = '#065f46';
                ctx.beginPath();
                ctx.roundRect(carta.x, carta.y, MIDA_CARTA, MIDA_CARTA, 8);
                ctx.fill();
            } else if (carta.girada) {
                // Carta girada (visible)
                ctx.fillStyle = '#1f2937';
                ctx.strokeStyle = '#6366f1';
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.roundRect(carta.x, carta.y, MIDA_CARTA, MIDA_CARTA, 8);
                ctx.fill();
                ctx.stroke();
            } else {
                // Carta cap avall
                ctx.fillStyle = '#374151';
                ctx.strokeStyle = '#4b5563';
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.roundRect(carta.x, carta.y, MIDA_CARTA, MIDA_CARTA, 8);
                ctx.fill();
                ctx.stroke();
                // Patró decoratiu al dors
                ctx.fillStyle = '#4b5563';
                ctx.font = '20px sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText('?', carta.x + MIDA_CARTA / 2, carta.y + MIDA_CARTA / 2);
                ctx.restore();
                return;
            }

            // Emoji de la carta (quan és visible)
            if (carta.girada || carta.trobada) {
                ctx.font = `${MIDA_CARTA * 0.5}px sans-serif`;
                ctx.textAlign    = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(carta.emoji, carta.x + MIDA_CARTA / 2, carta.y + MIDA_CARTA / 2);
            }

            ctx.restore();
        });
    }

    // El Memory no necessita un bucle d'animació ràpid, però en fem servir un
    // per mantenir el codi consistent
    function bucle() {
        animacioId = requestAnimationFrame(bucle);
        dibuixar();
    }

    // Netegem el listener quan es tanqui el modal
    const originalTancar = tancarModal;
    canvas.memoryClic = gestionarClic; // Guardem la referència per netejar-la

    animacioId = requestAnimationFrame(bucle);
}


// ============================================================
// JOC 5: 2048
// ============================================================
// Mecànica: graella 4x4. Les fletxes desplacen totes les fitxes.
// Fitxes iguals adjacents es fusionen sumant els seus valors.
// L'objectiu és arribar a la fitxa 2048. El joc acaba quan
// no hi ha moviments possibles.

function iniciar2048(canvas, ctx) {
    const MIDA     = 4;
    const MARG_EXT = 12;
    const MARG_INT = 8;
    const MIDA_CEL = (canvas.width - MARG_EXT * 2 - MARG_INT * (MIDA - 1)) / MIDA;

    // Mapa de colors per valor de fitxa
    const COLORS_FITXA = {
        0:    '#1f2937',
        2:    '#374151', 4:    '#4b5563',
        8:    '#6d28d9', 16:   '#7c3aed',
        32:   '#8b5cf6', 64:   '#a78bfa',
        128:  '#2563eb', 256:  '#3b82f6',
        512:  '#0891b2', 1024: '#0e7490',
        2048: '#f59e0b',
    };

    let tauler = Array.from({ length: MIDA }, () => Array(MIDA).fill(0));
    let punts  = 0;

    // Afegim 2 fitxes inicials
    afegirFitxaAleatoria();
    afegirFitxaAleatoria();

    // Afegeix una fitxa (90% = 2, 10% = 4) en una cel·la buida aleatòria
    function afegirFitxaAleatoria() {
        const buides = [];
        tauler.forEach((fila, f) => fila.forEach((val, c) => {
            if (val === 0) buides.push({ f, c });
        }));
        if (buides.length === 0) return;
        const { f, c } = buides[Math.floor(Math.random() * buides.length)];
        tauler[f][c] = Math.random() < 0.9 ? 2 : 4;
    }

    // Desplaça i fusiona una fila cap a l'esquerra
    // Retorna la fila resultant i els punts guanyats
    function moureFilaEsquerra(fila) {
        // Eliminem zeros
        let vals = fila.filter(v => v !== 0);
        let pts  = 0;

        // Fusionem parelles adjacents iguals
        for (let i = 0; i < vals.length - 1; i++) {
            if (vals[i] === vals[i + 1]) {
                vals[i] *= 2;
                pts     += vals[i];
                vals.splice(i + 1, 1);
            }
        }

        // Omplim amb zeros a la dreta
        while (vals.length < MIDA) vals.push(0);
        return { vals, pts };
    }

    // Mou totes les fitxes en la direcció indicada
    function moure(direccio) {
        let mogut = false;
        let ptsTorn = 0;

        // Transposem o girem el tauler per reutilitzar moureFilaEsquerra
        let t = tauler.map(f => [...f]);

        if (direccio === 'amunt' || direccio === 'avall') {
            // Transposem la matriu (files ↔ columnes)
            t = Array.from({ length: MIDA }, (_, c) => t.map(f => f[c]));
        }

        if (direccio === 'dreta' || direccio === 'avall') {
            // Girem cada fila per aplicar sempre cap a l'esquerra
            t = t.map(f => f.reverse());
        }

        // Apliquem el moviment a cada fila
        t = t.map(fila => {
            const antic = [...fila];
            const { vals, pts } = moureFilaEsquerra(fila);
            ptsTorn += pts;
            if (vals.some((v, i) => v !== antic[i])) mogut = true;
            return vals;
        });

        if (direccio === 'dreta' || direccio === 'avall') {
            t = t.map(f => f.reverse());
        }

        if (direccio === 'amunt' || direccio === 'avall') {
            // Destransposem
            t = Array.from({ length: MIDA }, (_, f) => t.map(c => c[f]));
        }

        if (mogut) {
            tauler   = t;
            punts   += ptsTorn;
            actualitzarPuntuacio(punts);
            afegirFitxaAleatoria();

            // Comprovem si s'ha assolit 2048
            if (tauler.some(f => f.some(v => v === 2048))) {
                setTimeout(() => gameOver(punts), 300);
                return;
            }

            // Comprovem si no hi ha moviments possibles
            if (!hiHaMovimentsPossibles()) {
                setTimeout(() => gameOver(punts), 300);
            }
        }
    }

    // Retorna true si encara hi ha moviments possibles
    function hiHaMovimentsPossibles() {
        for (let f = 0; f < MIDA; f++) {
            for (let c = 0; c < MIDA; c++) {
                if (tauler[f][c] === 0) return true;
                if (c < MIDA - 1 && tauler[f][c] === tauler[f][c + 1]) return true;
                if (f < MIDA - 1 && tauler[f][c] === tauler[f + 1][c]) return true;
            }
        }
        return false;
    }

    gestorTeclat = function(e) {
        switch (e.key) {
            case 'ArrowLeft':  moure('esquerra'); e.preventDefault(); break;
            case 'ArrowRight': moure('dreta');    e.preventDefault(); break;
            case 'ArrowUp':    moure('amunt');    e.preventDefault(); break;
            case 'ArrowDown':  moure('avall');    e.preventDefault(); break;
        }
    };
    document.addEventListener('keydown', gestorTeclat);

    function dibuixar() {
        ctx.fillStyle = '#111827';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        tauler.forEach((fila, f) => {
            fila.forEach((val, c) => {
                const x = MARG_EXT + c * (MIDA_CEL + MARG_INT);
                const y = MARG_EXT + f * (MIDA_CEL + MARG_INT);

                // Fons de la cel·la
                ctx.fillStyle = COLORS_FITXA[val] || '#f59e0b';
                ctx.beginPath();
                ctx.roundRect(x, y, MIDA_CEL, MIDA_CEL, 6);
                ctx.fill();

                // Número de la fitxa
                if (val !== 0) {
                    ctx.fillStyle   = val <= 4 ? '#9ca3af' : '#f9fafb';
                    ctx.font        = `bold ${val >= 1000 ? 20 : val >= 100 ? 24 : 28}px sans-serif`;
                    ctx.textAlign   = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(val, x + MIDA_CEL / 2, y + MIDA_CEL / 2);
                }
            });
        });
    }

    function bucle() {
        animacioId = requestAnimationFrame(bucle);
        dibuixar();
    }

    animacioId = requestAnimationFrame(bucle);
}
</script>
</body>
</html>
