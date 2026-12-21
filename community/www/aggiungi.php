<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Post.php';
richiediLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $post = new Post([
        'TITOLO'    => $_POST['titolo'] ?? '',
        'CONTENUTO' => $_POST['contenuto'] ?? '',
        'ID_UTENTE' => $_SESSION['id_utente'],
    ]);

    if ($post->salva($pdo) === true)
    {
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Aggiungi Post - NVIDIA COMMUNITY</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php require __DIR__ . '/nav.php'; ?>

    <h2>Aggiungi Nuovo Post</h2>
    <form method="POST" class="box-form">
        <p><label>Titolo:<br><input type="text" name="titolo" required></label></p>
        <p><label>Contenuto:<br><textarea name="contenuto" rows="5" required></textarea></label></p>
        <p><button type="submit" class="btn-invia">Invia</button></p>
    </form>
</body>
</html>
