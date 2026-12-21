<?php
require_once __DIR__ . '/db.php';

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $u = trim($_POST['user'] ?? '');
    $pw = $_POST['pass'] ?? '';

    if ($u !== '' && $pw !== '')
    {
        $stmt = $pdo->prepare("SELECT ID_UTENTE FROM UTENTE WHERE USERNAME = :u");
        $stmt->execute([
            ':u' => $u,
        ]);

        if ($stmt->fetch() !== false)
        {
            $msg = 'Nome utente già esistente.';
        }
        else
        {
            $stmtInsert = $pdo->prepare("INSERT INTO UTENTE (USERNAME, PASSWORD) VALUES (:u, :p)");
            $stmtInsert->execute([
                ':u' => $u,
                ':p' => password_hash($pw, PASSWORD_DEFAULT),
            ]);

            header('Location: login.php?reg=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Registrazione - NVIDIA COMMUNITY</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php require __DIR__ . '/nav.php'; ?>

    <h2>Registrazione</h2>
    <?php
    if ($msg !== '')
    {
        echo '<p class="msg"><strong>' . $msg . '</strong></p>';
    }
    ?>

    <form method="POST" class="box-form">
        <p><label>Username:<br><input type="text" name="user" required></label></p>
        <p><label>Password:<br><input type="password" name="pass" required></label></p>
        <p><button type="submit" class="btn-invia">Registrati</button></p>
    </form>
    <p>Hai già un account? <a href="login.php">Accedi</a></p>
</body>
</html>
