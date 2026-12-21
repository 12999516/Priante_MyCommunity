<?php
if (session_status() === PHP_SESSION_NONE)
{
    session_start();
}

// Pulisce eventuali sessioni precedenti prive di id_utente
if (isset($_SESSION['utente']) === true && empty($_SESSION['id_utente']) === true)
{
    $_SESSION = [];
}

$host = getenv('DB_HOST');
$db   = getenv('DB_NAME');
$user = getenv('DB_USER');
$pass = getenv('DB_PASSWORD');

$pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// Tabella utenti (Moduli 5-6)
$pdo->exec("CREATE TABLE IF NOT EXISTS UTENTE (
    ID_UTENTE INT AUTO_INCREMENT PRIMARY KEY,
    USERNAME VARCHAR(50) UNIQUE NOT NULL,
    PASSWORD VARCHAR(255) NOT NULL
)");

// Tabella post con chiave esterna verso UTENTE (Modulo 7)
$pdo->exec("CREATE TABLE IF NOT EXISTS POST (
    ID_POST INT AUTO_INCREMENT PRIMARY KEY,
    TITOLO VARCHAR(255),
    CONTENUTO TEXT,
    DATA_CREAZIONE DATE,
    ID_UTENTE INT NULL,
    FOREIGN KEY (ID_UTENTE) REFERENCES UTENTE(ID_UTENTE) ON DELETE CASCADE
)");

// Aggiorna la tabella POST esistente se ID_POST non e ancora AUTO_INCREMENT
$colIdPost = $pdo->query("SHOW COLUMNS FROM POST LIKE 'ID_POST'")->fetch();
if ($colIdPost !== false && str_contains((string)$colIdPost['Extra'], 'auto_increment') === false)
{
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $pdo->exec("ALTER TABLE POST MODIFY ID_POST INT AUTO_INCREMENT");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
}

// Aggiorna la tabella POST esistente se manca ancora ID_UTENTE
if ($pdo->query("SHOW COLUMNS FROM POST LIKE 'ID_UTENTE'")->fetch() === false)
{
    $pdo->exec("ALTER TABLE POST ADD COLUMN ID_UTENTE INT NULL, ADD CONSTRAINT fk_post_utente FOREIGN KEY (ID_UTENTE) REFERENCES UTENTE(ID_UTENTE) ON DELETE CASCADE");
}

// Tabella valutazioni associata a POST e UTENTE (Modulo 9)
$pdo->exec("CREATE TABLE IF NOT EXISTS VOTO (
    ID_VOTO INT AUTO_INCREMENT PRIMARY KEY,
    ID_POST INT NOT NULL,
    ID_UTENTE INT NOT NULL,
    VALORE TINYINT NOT NULL,
    UNIQUE KEY uq_voto_post_utente (ID_POST, ID_UTENTE),
    FOREIGN KEY (ID_POST) REFERENCES POST(ID_POST) ON DELETE CASCADE,
    FOREIGN KEY (ID_UTENTE) REFERENCES UTENTE(ID_UTENTE) ON DELETE CASCADE
)");

function richiediLogin(): void
{
    if (empty($_SESSION['id_utente']) === true)
    {
        header('Location: login.php');
        exit;
    }
}
