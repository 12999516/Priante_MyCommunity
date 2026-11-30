<?php
session_start();
$host = getenv('DB_HOST') ?: 'db';
$db   = getenv('DB_NAME') ?: 'community';
$user = getenv('DB_USER') ?: 'studente';
$pass = getenv('DB_PASSWORD') ?: 'esempio_password';

$pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);

$pdo->exec("CREATE TABLE IF NOT EXISTS UTENTE (ID_UTENTE INT AUTO_INCREMENT PRIMARY KEY, USERNAME VARCHAR(50) UNIQUE NOT NULL, PASSWORD VARCHAR(255) NOT NULL)");

$p = $_GET['p'] ?? 'home';
$msg = isset($_GET['reg']) ? 'Registrazione completata! Effettua il login.' : '';

if ($p === 'logout') {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Accesso a inserimento ed eliminazione consentito solo dopo il login
if (($p === 'inserisci' || isset($_POST['inserisci']) || isset($_POST['elimina_id'])) && empty($_SESSION['utente'])) {
    header('Location: index.php?p=login');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['registrati'])) {
        $u = trim($_POST['user'] ?? '');
        $pw = $_POST['pass'] ?? '';
        if ($u !== '' && $pw !== '') {
            $stmt = $pdo->prepare("SELECT 1 FROM UTENTE WHERE USERNAME = :u");
            $stmt->execute([':u' => $u]);
            if ($stmt->fetch()) {
                $msg = 'Nome utente già esistente.';
            } else {
                $pdo->prepare("INSERT INTO UTENTE (USERNAME, PASSWORD) VALUES (:u, :p)")
                    ->execute([':u' => $u, ':p' => password_hash($pw, PASSWORD_DEFAULT)]);
                header('Location: index.php?p=login&reg=1');
                exit;
            }
        }
    } elseif (isset($_POST['login'])) {
        $u = trim($_POST['user'] ?? '');
        $pw = $_POST['pass'] ?? '';
        $stmt = $pdo->prepare("SELECT * FROM UTENTE WHERE USERNAME = :u");
        $stmt->execute([':u' => $u]);
        $row = $stmt->fetch();
        if ($row && password_verify($pw, $row['PASSWORD'])) {
            $_SESSION['utente'] = $row['USERNAME'];
            header('Location: index.php');
            exit;
        }
        $msg = 'Nome utente o password errati.';
    } elseif (isset($_POST['inserisci'])) {
        $titolo = trim($_POST['titolo'] ?? '');
        $contenuto = trim($_POST['contenuto'] ?? '');
        if ($titolo !== '' && $contenuto !== '') {
            $pdo->prepare("INSERT INTO POST (ID_POST, TITOLO, CONTENUTO, DATA_CREAZIONE) SELECT COALESCE(MAX(ID_POST), 0) + 1, :titolo, :contenuto, CURDATE() FROM POST")
                ->execute([':titolo' => $titolo, ':contenuto' => $contenuto]);
            header('Location: index.php');
            exit;
        }
    } elseif (isset($_POST['elimina_id'])) {
        $pdo->prepare("DELETE FROM POST WHERE ID_POST = :id")->execute([':id' => $_POST['elimina_id']]);
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>NVIDIA COMMUNITY</title>
</head>
<body>
    <h1>NVIDIA COMMUNITY</h1>
    <nav>
        <a href="index.php"><button type="button">Home</button></a>
        <a href="index.php?p=inserisci"><button type="button">Aggiungi</button></a>
        <?php if (!empty($_SESSION['utente'])): ?>
            | Utente: <strong><?= htmlspecialchars($_SESSION['utente']) ?></strong>
            <a href="index.php?p=logout"><button type="button">Logout</button></a>
        <?php else: ?>
            <a href="index.php?p=login"><button type="button">Login</button></a>
            <a href="index.php?p=registrati"><button type="button">Registrati</button></a>
        <?php endif; ?>
    </nav>
    <hr>

    <?php if ($msg): ?><p><strong><?= htmlspecialchars($msg) ?></strong></p><?php endif; ?>

    <?php if ($p === 'login'): ?>
        <h2>Login</h2>
        <form method="POST">
            <p><label>Username:<br><input type="text" name="user" required></label></p>
            <p><label>Password:<br><input type="password" name="pass" required></label></p>
            <p><button type="submit" name="login">Accedi</button></p>
        </form>
        <p>Non hai un account? <a href="index.php?p=registrati">Registrati</a></p>

    <?php elseif ($p === 'registrati'): ?>
        <h2>Registrazione</h2>
        <form method="POST">
            <p><label>Username:<br><input type="text" name="user" required></label></p>
            <p><label>Password:<br><input type="password" name="pass" required></label></p>
            <p><button type="submit" name="registrati">Registrati</button></p>
        </form>
        <p>Hai già un account? <a href="index.php?p=login">Accedi</a></p>

    <?php elseif ($p === 'inserisci'): ?>
        <h2>Aggiungi Nuovo Post</h2>
        <form method="POST">
            <p><label>Titolo:<br><input type="text" name="titolo" required size="50"></label></p>
            <p><label>Contenuto:<br><textarea name="contenuto" rows="5" cols="50" required></textarea></label></p>
            <p><button type="submit" name="inserisci">Invia</button></p>
        </form>

    <?php else: ?>
        <h2>Tutti i Post</h2>
        <?php
        $posts = $pdo->query("SELECT * FROM POST ORDER BY ID_POST DESC")->fetchAll();
        if (empty($posts)): ?>
            <p>Nessun post presente.</p>
        <?php else:
            foreach ($posts as $row): ?>
            <article>
                <h3><?= htmlspecialchars($row['TITOLO']) ?></h3>
                <p><?= nl2br(htmlspecialchars($row['CONTENUTO'])) ?></p>
                <p><small>Data: <?= htmlspecialchars($row['DATA_CREAZIONE']) ?></small></p>
                <?php if (!empty($_SESSION['utente'])): ?>
                    <form method="POST" onsubmit="return confirm('Sei sicuro di voler eliminare questo post?');">
                        <input type="hidden" name="elimina_id" value="<?= $row['ID_POST'] ?>">
                        <button type="submit">Elimina</button>
                    </form>
                <?php endif; ?>
                <hr>
            </article>
        <?php endforeach; endif; ?>
    <?php endif; ?>
</body>
</html>
