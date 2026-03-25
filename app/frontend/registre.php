<?php
// ============================================================
// registre.php — Pàgina de registre de nous usuaris
// ============================================================
// Flux:
//   1. Si l'usuari ja té sessió → redirigeix a plataforma
//   2. Si arriba POST → valida dades i crea l'usuari
//   3. Si el registre és OK → redirigeix al login amb confirmació
//   4. Si hi ha errors → torna a mostrar el formulari
// ============================================================

require_once __DIR__ . '/../includes/auth.php';

// Redirigim si ja ha iniciat sessió
if (estaAutenticat()) {
    header('Location: /plataforma.php');
    exit;
}

$error = '';

// Processem el formulari de registre quan arriba per POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Recuperem i netegem els camps
    $nom              = trim($_POST['nom']              ?? '');
    $email            = trim($_POST['email']            ?? '');
    $contrasenya      = $_POST['contrasenya']           ?? '';
    $confirma         = $_POST['confirma_contrasenya']  ?? '';

    // Validació: camps obligatoris
    if (empty($nom) || empty($email) || empty($contrasenya) || empty($confirma)) {
        $error = "Omple tots els camps obligatoris.";

    // Validació: les contrasenyes coincideixen
    } elseif ($contrasenya !== $confirma) {
        $error = "Les contrasenyes no coincideixen.";

    // Validació: longitud mínima de contrasenya
    } elseif (strlen($contrasenya) < 8) {
        $error = "La contrasenya ha de tenir com a mínim 8 caràcters.";

    } else {
        // Intentem registrar l'usuari via la funció d'auth.php
        $resultat = registrarUsuari($nom, $email, $contrasenya);

        if ($resultat === true) {
            // Registre OK → redirigim al login amb missatge de confirmació
            header('Location: /index.php?registrat=1');
            exit;
        } else {
            // La funció ha retornat un missatge d'error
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
    <title>Crea un compte — Arcade Hub</title>
    <link rel="stylesheet" href="/static/css/main.css">
</head>
<body class="pagina-auth">

    <div class="auth-container">

        <!-- Logo / capçalera -->
        <div class="auth-logo">
            <span class="logo-icona">🎮</span>
            <h1 class="logo-text">Arcade Hub</h1>
            <p class="logo-sub">Crea el teu compte gratuït</p>
        </div>

        <!-- Missatge d'error -->
        <?php if ($error): ?>
            <div class="alerta alerta-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Formulari de registre -->
        <form class="formulari-auth" method="POST" action="/registre.php" novalidate>

            <div class="camp">
                <label for="nom">Nom d'usuari</label>
                <input
                    type="text"
                    id="nom"
                    name="nom"
                    placeholder="el_teu_nom"
                    value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>"
                    minlength="3"
                    maxlength="30"
                    autocomplete="username"
                    required
                >
                <small>Entre 3 i 30 caràcters. Sense espais.</small>
            </div>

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
                    placeholder="Mínim 8 caràcters"
                    autocomplete="new-password"
                    minlength="8"
                    required
                >
            </div>

            <div class="camp">
                <label for="confirma_contrasenya">Confirma la contrasenya</label>
                <input
                    type="password"
                    id="confirma_contrasenya"
                    name="confirma_contrasenya"
                    placeholder="Repeteix la contrasenya"
                    autocomplete="new-password"
                    required
                >
                <!-- Missatge de validació en temps real via JS -->
                <small id="msg-confirma" class="text-error" style="display:none">
                    Les contrasenyes no coincideixen.
                </small>
            </div>

            <button type="submit" class="btn btn-primari btn-ample" id="btn-registre">
                Crea el compte
            </button>

        </form>

        <!-- Enllaç al login -->
        <p class="auth-peu">
            Ja tens compte?
            <a href="/index.php">Inicia sessió</a>
        </p>

    </div>

    <script src="/static/js/main.js"></script>
    <script>
        // Validació en temps real de la confirmació de contrasenya
        // Nota: la validació real sempre és al servidor (auth.php),
        // aquesta és només per millora de UX
        const inputContrasenya = document.getElementById('contrasenya');
        const inputConfirma    = document.getElementById('confirma_contrasenya');
        const msgConfirma      = document.getElementById('msg-confirma');
        const btnRegistre      = document.getElementById('btn-registre');

        function validarContrasenyes() {
            const coincideixen = inputContrasenya.value === inputConfirma.value;
            msgConfirma.style.display  = (!coincideixen && inputConfirma.value) ? 'block' : 'none';
            btnRegistre.disabled       = !coincideixen && inputConfirma.value.length > 0;
        }

        inputContrasenya.addEventListener('input', validarContrasenyes);
        inputConfirma.addEventListener('input', validarContrasenyes);
    </script>
</body>
</html>
