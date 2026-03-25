<?php
// ============================================================
// db.php — Connexió a la base de dades MariaDB via PDO
// ============================================================
// Propòsit: Proporcionar una única instància de connexió PDO
// reutilitzable a tota l'aplicació (patró Singleton simple).
// Les credencials es llegeixen de variables d'entorn per evitar
// guardar secrets al codi font.
// ============================================================

/**
 * Retorna una connexió PDO a la base de dades.
 * Llança una excepció si la connexió falla.
 */
function getDB(): PDO
{
    // Variable estàtica: només es crea la connexió una vegada per petició
    static $connexio = null;

    if ($connexio !== null) {
        return $connexio;
    }

    // Llegim les credencials de les variables d'entorn (definides al .env / docker-compose)
    $host   = getenv('DB_HOST')   ?: 'mariadb';
    $port   = getenv('DB_PORT')   ?: '3306';
    $dbname = getenv('DB_NAME')   ?: 'videojocs';
    $usuari = getenv('DB_USER')   ?: 'videojocs_user';
    $passwd = getenv('DB_PASS')   ?: '';

    // DSN (Data Source Name): cadena que identifica la BD
    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

    // Opcions PDO recomanades per a producció
    $opcions = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // Errors → excepcions PHP
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // Fetch com a array associatiu
        PDO::ATTR_EMULATE_PREPARES   => false,                   // Prepared statements reals (més segurs)
    ];

    try {
        $connexio = new PDO($dsn, $usuari, $passwd, $opcions);
        return $connexio;
    } catch (PDOException $e) {
        // IMPORTANT: Mai mostrar l'error real a l'usuari en producció (filtra informació sensible)
        error_log('[DB] Error de connexió: ' . $e->getMessage());
        http_response_code(500);
        die(json_encode(['error' => 'Error intern del servidor. Torna-ho a intentar.']));
    }
}
