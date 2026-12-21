<?php
require_once __DIR__ . '/db.php';

$msg = '';
if (isset($_GET['reg']) === true)
{
    $msg = 'Registrazione completata! Effettua il login.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $u = trim($_POST['user'] ?? '');
    $pw = $_POST['pass'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM UTENTE WHERE USERNAME = :u");
    $stmt->execute([
        ':u' => $u,
    ]);
    $row = $stmt->fetch();

    if ($row !== false && password_verify($pw, $row['PASSWORD']) === true)
    {
        $_SESSION['id_utente'] = (int)$row['ID_UTENTE'];
        $_SESSION['utente'] = $row['USERNAME'];
        header('Location: index.php');
        exit;
    }

    $msg = 'Nome utente o password errati.';
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Login - NVIDIA COMMUNITY</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php require __DIR__ . '/nav.php'; ?>

    <h2>Login</h2>
    <?php
    if ($msg !== '')
    {
        echo '<p class="msg"><strong>' . $msg . '</strong></p>';
    }
    ?>

    <form method="POST" class="box-form">
        <p><label>Username:<br><input type="text" name="user" required></label></p>
        <p><label>Password:<br><input type="password" name="pass" required></label></p>
        <p><button type="submit" class="btn-invia">Accedi</button></p>
    </form>
    <p>Non hai un account? <a href="registrati.php">Registrati</a></p>
</body>
</html>
