<?php
// ============================================================
// perfil.php — Perfil de l'usuari autenticat
// ============================================================
// Mostra:
//   · Dades del compte (nom, email, data de registre)
//   · Estadístiques: jocs jugats, puntuació màxima per joc
//   · Últimes 10 partides jugades
// ============================================================

require_once __DIR__ . '/../includes/auth.php';

// Protegim la pàgina
requereixLogin();

$usuari = getUsuariSessio();
$db     = getDB();

// ---- Dades del compte ----
// Recuperem la data de registre de la BD
$stmt = $db->prepare("SELECT creat_el FROM usuaris WHERE id = ? LIMIT 1");
$stmt->execute([$usuari['id']]);
$compte = $stmt->fetch();

// ---- Estadístiques per joc ----
// Màxima puntuació i total de partides per cada joc
$stmt = $db->prepare("
    SELECT
        joc,
        COUNT(*)    AS partides,
        MAX(puntuacio) AS maxima,
        AVG(puntuacio) AS mitja
    FROM puntuacions
    WHERE usuari_id = ?
    GROUP BY joc
    ORDER BY maxima DESC
");
$stmt->execute([$usuari['id']]);
$estadistiques = $stmt->fetchAll();

// ---- Total de partides ----
$stmt = $db->prepare("SELECT COUNT(*) AS total FROM puntuacions WHERE usuari_id = ?");
$stmt->execute([$usuari['id']]);
$totalPartides = $stmt->fetchColumn();

// ---- Últimes 10 partides ----
$stmt = $db->prepare("
    SELECT joc, puntuacio, jugat_el
    FROM puntuacions
    WHERE usuari_id = ?
    ORDER BY jugat_el DESC
    LIMIT 10
");
$stmt->execute([$usuari['id']]);
$ultimesPartides = $stmt->fetchAll();

// Mapa d'emojis per als jocs (per a la visualització)
$icones_joc = [
    'snake'  => '🐍',
    'tetris' => '🟦',
    'pong'   => '🏓',
    'memory' => '🃏',
    '2048'   => '🔢',
];
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil — <?= htmlspecialchars($usuari['nom']) ?> — Arcade Hub</title>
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
        <a href="/perfil.php" class="actiu">Perfil</a>
        <a href="/ranking.php">Rànquing</a>
        <a href="/index.php?accio=logout" class="btn btn-secundari btn-petit">Sortir</a>
    </div>
</nav>

<main class="contenidor">

    <!-- Capçalera del perfil -->
    <section class="perfil-capçalera">
        <div class="perfil-avatar">
            <?= strtoupper(mb_substr($usuari['nom'], 0, 1)) ?>
        </div>
        <div class="perfil-info">
            <h2><?= htmlspecialchars($usuari['nom']) ?></h2>
            <p class="text-gris"><?= htmlspecialchars($usuari['email']) ?></p>
            <?php if ($compte['creat_el']): ?>
                <p class="text-gris petit">
                    Membre des de <?= date('d/m/Y', strtotime($compte['creat_el'])) ?>
                </p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Targetes de resum -->
    <div class="grid-estadistiques">
        <div class="targeta-estadistica">
            <span class="estadistica-valor"><?= $totalPartides ?></span>
            <span class="estadistica-etiqueta">Partides jugades</span>
        </div>
        <div class="targeta-estadistica">
            <span class="estadistica-valor"><?= count($estadistiques) ?></span>
            <span class="estadistica-etiqueta">Jocs provats</span>
        </div>
        <div class="targeta-estadistica">
            <span class="estadistica-valor">
                <?php
                    // Millor puntuació global de tots els jocs
                    $maxGlobal = $estadistiques ? max(array_column($estadistiques, 'maxima')) : 0;
                    echo number_format($maxGlobal);
                ?>
            </span>
            <span class="estadistica-etiqueta">Millor puntuació</span>
        </div>
    </div>

    <!-- Estadístiques per joc -->
    <?php if ($estadistiques): ?>
    <section class="seccio">
        <h3>Estadístiques per joc</h3>
        <div class="taula-contenidor">
            <table class="taula">
                <thead>
                    <tr>
                        <th>Joc</th>
                        <th>Partides</th>
                        <th>Màxima</th>
                        <th>Mitjana</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($estadistiques as $stat): ?>
                    <tr>
                        <td>
                            <?= $icones_joc[$stat['joc']] ?? '🎮' ?>
                            <?= htmlspecialchars(ucfirst($stat['joc'])) ?>
                        </td>
                        <td><?= $stat['partides'] ?></td>
                        <td><strong><?= number_format($stat['maxima']) ?></strong></td>
                        <td><?= number_format($stat['mitja'], 0) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php endif; ?>

    <!-- Últimes partides -->
    <section class="seccio">
        <h3>Últimes partides</h3>
        <?php if ($ultimesPartides): ?>
        <div class="taula-contenidor">
            <table class="taula">
                <thead>
                    <tr>
                        <th>Joc</th>
                        <th>Puntuació</th>
                        <th>Data</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ultimesPartides as $partida): ?>
                    <tr>
                        <td>
                            <?= $icones_joc[$partida['joc']] ?? '🎮' ?>
                            <?= htmlspecialchars(ucfirst($partida['joc'])) ?>
                        </td>
                        <td><?= number_format($partida['puntuacio']) ?></td>
                        <td class="text-gris">
                            <?= date('d/m/Y H:i', strtotime($partida['jugat_el'])) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="estat-buit">
            <p>Encara no has jugat cap partida.</p>
            <a href="/plataforma.php" class="btn btn-primari">Comença a jugar</a>
        </div>
        <?php endif; ?>
    </section>

</main>

<script src="/static/js/main.js"></script>
</body>
</html>
