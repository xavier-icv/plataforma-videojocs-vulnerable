<?php
// ============================================================
// ranking.php — Rànquing global de jugadors per joc
// ============================================================
// Mostra el TOP 10 de puntuacions per a cada joc disponible.
// Qualsevol usuari autenticat pot veure el rànquing global.
// La pròpia posició de l'usuari es ressalta a la taula.
// ============================================================

require_once __DIR__ . '/../includes/auth.php';

// Protegim la pàgina
requereixLogin();

$usuari = getUsuariSessio();
$db     = getDB();

// Joc seleccionat (per defecte 'snake' si no s'especifica)
$jocs_valids = ['snake', 'tetris', 'pong', 'memory', '2048'];
$joc_seleccionat = $_GET['joc'] ?? 'snake';
if (!in_array($joc_seleccionat, $jocs_valids, true)) {
    $joc_seleccionat = 'snake';
}

// ---- TOP 10 per al joc seleccionat ----
// Agrupem per usuari i agafem la millor puntuació de cadascun
$stmt = $db->prepare("
    SELECT
        u.nom_usuari,
        MAX(p.puntuacio) AS millor_puntuacio,
        COUNT(p.id)      AS partides,
        MAX(p.jugat_el)  AS ultima_partida
    FROM puntuacions p
    JOIN usuaris u ON u.id = p.usuari_id
    WHERE p.joc = ?
    GROUP BY p.usuari_id, u.nom_usuari
    ORDER BY millor_puntuacio DESC
    LIMIT 10
");
$stmt->execute([$joc_seleccionat]);
$ranking = $stmt->fetchAll();

// ---- Posició de l'usuari actual per al joc seleccionat ----
// Comptegem quants usuaris l'han superat
$stmt = $db->prepare("
    SELECT COUNT(DISTINCT p2.usuari_id) + 1 AS posicio
    FROM puntuacions p2
    WHERE p2.joc = ?
      AND (
          SELECT MAX(p3.puntuacio)
          FROM puntuacions p3
          WHERE p3.usuari_id = p2.usuari_id AND p3.joc = p2.joc
      ) > (
          SELECT COALESCE(MAX(p4.puntuacio), -1)
          FROM puntuacions p4
          WHERE p4.usuari_id = ? AND p4.joc = ?
      )
");
$stmt->execute([$joc_seleccionat, $usuari['id'], $joc_seleccionat]);
$posicio_usuari = $stmt->fetchColumn();

// La millor puntuació pròpia per al joc seleccionat
$stmt = $db->prepare("
    SELECT MAX(puntuacio) AS millor
    FROM puntuacions
    WHERE usuari_id = ? AND joc = ?
");
$stmt->execute([$usuari['id'], $joc_seleccionat]);
$millor_propia = $stmt->fetchColumn();

$icones_joc = [
    'snake'  => '🐍', 'tetris' => '🟦',
    'pong'   => '🏓', 'memory' => '🃏', '2048' => '🔢',
];

// Medalles per als 3 primers llocs
$medalles = ['🥇', '🥈', '🥉'];
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rànquing — Arcade Hub</title>
    <link rel="stylesheet" href="/static/css/main.css">
</head>
<body>

<!-- Barra de navegació -->
<nav class="navbar">
    <a class="navbar-brand" href="/plataforma.php">
        <span>🎮</span> Arcade Hub
    </a>
    <div class="navbar-links">
        <a href="/plataforma.php">Jocs</a>
        <a href="/perfil.php">Perfil</a>
        <a href="/ranking.php" class="actiu">Rànquing</a>
        <a href="/index.php?accio=logout" class="btn btn-secundari btn-petit">Sortir</a>
    </div>
</nav>

<main class="contenidor">

    <section class="seccio-capçalera">
        <h2>🏆 Rànquing Global</h2>
        <p>Les millors puntuacions de tots els jugadors.</p>
    </section>

    <!-- Pestanyes de selecció de joc -->
    <div class="pestanyes">
        <?php foreach ($jocs_valids as $joc): ?>
        <a
            href="/ranking.php?joc=<?= urlencode($joc) ?>"
            class="pestanya <?= $joc === $joc_seleccionat ? 'activa' : '' ?>"
        >
            <?= $icones_joc[$joc] ?> <?= ucfirst($joc) ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Resum de la posició pròpia -->
    <?php if ($millor_propia !== false): ?>
    <div class="targeta-posicio">
        <span class="posicio-numero">#<?= $posicio_usuari ?></span>
        <div>
            <strong>La teva millor puntuació a <?= ucfirst($joc_seleccionat) ?>:</strong>
            <?= number_format($millor_propia) ?> punts
        </div>
    </div>
    <?php else: ?>
    <div class="targeta-posicio targeta-posicio--buida">
        <span>Encara no has jugat a <?= ucfirst($joc_seleccionat) ?>.</span>
        <a href="/plataforma.php" class="btn btn-primari btn-petit">Jugar ara</a>
    </div>
    <?php endif; ?>

    <!-- Taula de rànquing -->
    <?php if ($ranking): ?>
    <div class="taula-contenidor">
        <table class="taula taula-ranking">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Jugador</th>
                    <th>Millor puntuació</th>
                    <th>Partides</th>
                    <th>Última partida</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ranking as $posicio => $entrada): ?>
                <tr class="<?= $entrada['nom_usuari'] === $usuari['nom'] ? 'fila-propia' : '' ?>">
                    <td class="posicio-cel">
                        <?= $medalles[$posicio] ?? ($posicio + 1) ?>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($entrada['nom_usuari']) ?></strong>
                        <?php if ($entrada['nom_usuari'] === $usuari['nom']): ?>
                            <span class="etiqueta-tu">Tu</span>
                        <?php endif; ?>
                    </td>
                    <td class="puntuacio-cel">
                        <?= number_format($entrada['millor_puntuacio']) ?>
                    </td>
                    <td class="text-gris"><?= $entrada['partides'] ?></td>
                    <td class="text-gris">
                        <?= date('d/m/Y', strtotime($entrada['ultima_partida'])) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="estat-buit">
        <p>Encara no hi ha puntuacions per a <?= ucfirst($joc_seleccionat) ?>.</p>
        <a href="/plataforma.php" class="btn btn-primari">Sigues el primer!</a>
    </div>
    <?php endif; ?>

</main>

<script src="/static/js/main.js"></script>
</body>
</html>
