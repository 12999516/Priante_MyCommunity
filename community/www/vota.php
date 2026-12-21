<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Post.php';

richiediLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $idPost = filter_input(INPUT_POST, 'id_post', FILTER_VALIDATE_INT);
    $valore = filter_input(INPUT_POST, 'valore', FILTER_VALIDATE_INT);

    if ($idPost !== false && $idPost !== null && $idPost > 0 && $valore !== false && $valore !== null)
    {
        Post::vota($pdo, $idPost, (int)$_SESSION['id_utente'], $valore);
    }
}

header('Location: index.php');
exit;
