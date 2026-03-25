<?php
// ============================================================
// index.php — Pàgina de login (porta d'entrada de l'aplicació)
// ============================================================
// Flux:
//   1. Si l'usuari ja té sessió activa → redirigeix a plataforma
//   2. Si arriba un POST (formulari enviat) → valida credencials
//   3. Si les credencials són OK → redirigeix a plataforma
//   4. Si no → torna a mostrar el formulari amb un missatge d'error
// ============================================================

require_once __DIR__ . '/../includes/auth.php';

// Si ja ha iniciat sessió, no cal que torni a fer login
if (estaAutenticat()) {
    header('Location: /plataforma.php');
    exit;
}

// Variables per mostrar missatges a la vista
$error   = '';
$missatge = '';

// Capturem missatges de redirecció (ex: sessió expirada, logout)
if (isset($_GET['error']) && $_GET['error'] === 'sessio_expirada') {
    $missatge = 'La teva sessió ha expirat. Torna a iniciar sessió.';
}
if (isset($_GET['msg']) && $_GET['msg'] === 'sessio_tancada') {
    $missatge = 'Has tancat la sessió correctament.';
}
if (isset($_GET['registrat']) && $_GET['registrat'] === '1') {
    $missatge = "Compte creat! Ara pots iniciar sessió.";
}

// Processem el formulari de login quan arriba per POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Recuperem i netegem els camps del formulari
    $email       = trim($_POST['email']       ?? '');
    $contrasenya = trim($_POST['contrasenya'] ?? '');

    // Validació bàsica (el servidor sempre valida, el client és opcional)
    if (empty($email) || empty($contrasenya)) {
        $error = "Omple tots els camps.";
    } else {
        // Intentem fer login via la funció d'auth.php
        $resultat = loginUsuari($email, $contrasenya);

        if ($resultat === true) {
            // Login correcte → redirigim a la plataforma de jocs
            header('Location: /plataforma.php');
            exit;
        } else {
            // Credencials incorrectes → mostrem l'error retornat per la funció
            $error = $resultat;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicia sessió — Arcade Hub</title>
    <link rel="stylesheet" href="/static/css/main.css">
</head>
<body class="pagina-auth">

    <div class="auth-container">

        <!-- Logo / capçalera -->
        <div class="auth-logo">
            <span class="logo-icona">🎮</span>
            <h1 class="logo-text">Arcade Hub</h1>
            <p class="logo-sub">La teva plataforma de videojocs</p>
        </div>

        <!-- Missatge d'estat (sessió expirada, logout, registre OK) -->
        <?php if ($missatge): ?>
            <div class="alerta alerta-info"><?= htmlspecialchars($missatge) ?></div>
        <?php endif; ?>

        <!-- Missatge d'error de login -->
        <?php if ($error): ?>
            <div class="alerta alerta-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Formulari de login -->
        <form class="formulari-auth" method="POST" action="/index.php" novalidate>

            <div class="camp">
                <label for="email">Correu electrònic</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="nom@exemple.com"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="camp">
                <label for="contrasenya">Contrasenya</label>
                <input
                    type="password"
                    id="contrasenya"
                    name="contrasenya"
                    placeholder="••••••••"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primari btn-ample">
                Inicia sessió
            </button>

        </form>

        <!-- Enllaç al registre -->
        <p class="auth-peu">
            Encara no tens compte?
            <a href="/registre.php">Crea'n un de nou</a>
        </p>

    </div>

    <script src="/static/js/main.js"></script>
</body>
</html>
