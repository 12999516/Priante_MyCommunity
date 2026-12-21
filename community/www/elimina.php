<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Post.php';
richiediLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $id = filter_input(INPUT_POST, 'elimina_id', FILTER_VALIDATE_INT);

    if ($id !== false && $id !== null && $id > 0)
    {
        $post = Post::trovaPerId($pdo, $id);

        if ($post !== null && $post->isAutore((int)$_SESSION['id_utente']) === true)
        {
            $post->elimina($pdo, (int)$_SESSION['id_utente']);
        }
    }
}

header('Location: index.php');
exit;
