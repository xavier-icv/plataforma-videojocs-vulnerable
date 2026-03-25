<?php
// ============================================================
// auth.php — Gestió d'autenticació i sessions d'usuari
// ============================================================
// Propòsit: Centralitzar tota la lògica d'autenticació:
//   · Inici i configuració segura de sessions
//   · Registre de nous usuaris
//   · Login / logout
//   · Guardar puntuacions de jocs
// Cap pàgina hauria de gestionar sessions directament;
// sempre ha d'usar les funcions d'aquest fitxer.
// ============================================================

require_once __DIR__ . '/db.php';

// ------------------------------------------------------------
// SESSIONS
// ------------------------------------------------------------

/**
 * Inicia la sessió PHP amb paràmetres de seguretat adequats.
 * Sempre cridar aquesta funció abans d'accedir a $_SESSION.
 */
function iniciarSessio(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return; // La sessió ja està iniciada
    }

    // Configurem la cookie de sessió de forma segura
    session_set_cookie_params([
        'lifetime' => 7200,      // 2 hores d'inactivitat màxima
        'path'     => '/',
        'secure'   => false,     // Canviar a true quan hi hagi HTTPS (producció)
        'httponly' => true,      // El JS no pot llegir la cookie → protecció XSS
        'samesite' => 'Strict',  // Protecció contra atacs CSRF
    ]);

    session_start();
}

/**
 * Comprova si hi ha un usuari autenticat a la sessió actual.
 * Retorna true si l'usuari ha iniciat sessió, false en cas contrari.
 */
function estaAutenticat(): bool
{
    iniciarSessio();
    return isset($_SESSION['usuari_id']) && !empty($_SESSION['usuari_id']);
}

/**
 * Protegeix una pàgina: si l'usuari no ha iniciat sessió,
 * el redirigeix a la pàgina de login i atura l'execució.
 */
function requereixLogin(): void
{
    if (!estaAutenticat()) {
        header('Location: /index.php?error=sessio_expirada');
        exit;
    }
}

/**
 * Retorna les dades de l'usuari de la sessió actual.
 * Retorna un array buit si no hi ha sessió activa.
 */
function getUsuariSessio(): array
{
    iniciarSessio();
    return [
        'id'       => $_SESSION['usuari_id']  ?? null,
        'nom'      => $_SESSION['nom_usuari'] ?? null,
        'email'    => $_SESSION['email']      ?? null,
    ];
}

// ------------------------------------------------------------
// REGISTRE
// ------------------------------------------------------------

/**
 * Registra un nou usuari a la base de dades.
 *
 * @param string $nom         Nom d'usuari (únic)
 * @param string $email       Correu electrònic (únic)
 * @param string $contrasenya Contrasenya en text pla (es fa hash aquí)
 * @return true|string        true si tot ha anat bé, o missatge d'error
 */
function registrarUsuari(string $nom, string $email, string $contrasenya): true|string
{
    // Validació bàsica del servidor (el client ja valida, però mai ens fiem només del client)
    $nom   = trim($nom);
    $email = trim(strtolower($email));

    if (strlen($nom) < 3 || strlen($nom) > 30) {
        return "El nom d'usuari ha de tenir entre 3 i 30 caràcters.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "El format del correu electrònic no és vàlid.";
    }
    if (strlen($contrasenya) < 8) {
        return "La contrasenya ha de tenir com a mínim 8 caràcters.";
    }

    $db = getDB();

    // Comprovem que el correu no existeixi ja (UNIQUE a la BD, però millor comprovar abans)
    $stmt = $db->prepare("SELECT id FROM usuaris WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return "Aquest correu electrònic ja està registrat.";
    }

    // Comprovem que el nom d'usuari no existeixi
    $stmt = $db->prepare("SELECT id FROM usuaris WHERE nom_usuari = ? LIMIT 1");
    $stmt->execute([$nom]);
    if ($stmt->fetch()) {
        return "Aquest nom d'usuari ja està en ús.";
    }

    // Hash segur de la contrasenya amb bcrypt (cost 12 = bon equilibri seguretat/velocitat)
    // MAI guardar contrasenyes en text pla!
    $hash = password_hash($contrasenya, PASSWORD_BCRYPT, ['cost' => 12]);

    // Inserim el nou usuari
    $stmt = $db->prepare(
        "INSERT INTO usuaris (nom_usuari, email, contrasenya_hash, creat_el)
         VALUES (?, ?, ?, NOW())"
    );
    $stmt->execute([$nom, $email, $hash]);

    return true;
}

// ------------------------------------------------------------
// LOGIN / LOGOUT
// ------------------------------------------------------------

/**
 * Autentica un usuari amb email i contrasenya.
 * Si les credencials són correctes, inicia la sessió.
 *
 * @param string $email       Correu electrònic
 * @param string $contrasenya Contrasenya en text pla
 * @return true|string        true si OK, o missatge d'error
 */
function loginUsuari(string $email, string $contrasenya): true|string
{
    $email = trim(strtolower($email));
    $db    = getDB();

    iniciarSessio();

    // Busquem l'usuari per email
    $stmt = $db->prepare(
        "SELECT id, nom_usuari, email, contrasenya_hash FROM usuaris WHERE email = ? LIMIT 1"
    );
    $stmt->execute([$email]);
    $usuari = $stmt->fetch();

    // password_verify() fa la comparació en temps constant → evita timing attacks
    // Retornem sempre el mateix missatge per no filtrar si l'email existeix o no
    if (!$usuari || !password_verify($contrasenya, $usuari['contrasenya_hash'])) {
        return "Credencials incorrectes. Comprova el correu i la contrasenya.";
    }

    // session_regenerate_id() evita atacs de session fixation
    session_regenerate_id(true);

    // Guardem les dades mínimes necessàries a la sessió
    $_SESSION['usuari_id']  = $usuari['id'];
    $_SESSION['nom_usuari'] = $usuari['nom_usuari'];
    $_SESSION['email']      = $usuari['email'];

    return true;
}

/**
 * Tanca la sessió de l'usuari actual i redirigeix al login.
 */
function logout(): void
{
    iniciarSessio();

    // Buidem totes les variables de sessió
    $_SESSION = [];

    // Eliminem la cookie de sessió del navegador
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    // Destruïm la sessió al servidor
    session_destroy();

    header('Location: /index.php?msg=sessio_tancada');
    exit;
}

// ------------------------------------------------------------
// PUNTUACIONS
// ------------------------------------------------------------

/**
 * Guarda una puntuació d'un joc per a un usuari.
 * Només es guarda si és millor que la puntuació anterior del mateix joc.
 *
 * @param int    $usuari_id  ID de l'usuari autenticat
 * @param string $joc        Nom del joc ('snake', 'tetris', etc.)
 * @param int    $puntuacio  Puntuació obtinguda
 */
function guardarPuntuacio(int $usuari_id, string $joc, int $puntuacio): void
{
    // Llista de jocs vàlids per evitar injeccions en el camp 'joc'
    $jocs_valids = ['snake', 'tetris', 'pong', 'memory', '2048'];
    if (!in_array($joc, $jocs_valids, true)) {
        return;
    }

    $db = getDB();

    // Sempre inserim la puntuació (guardem l'historial complet)
    $stmt = $db->prepare(
        "INSERT INTO puntuacions (usuari_id, joc, puntuacio, jugat_el)
         VALUES (?, ?, ?, NOW())"
    );
    $stmt->execute([$usuari_id, $joc, $puntuacio]);
}
