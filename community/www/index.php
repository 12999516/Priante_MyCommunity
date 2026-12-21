<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Post.php';

$idUtenteCorrente = (int)($_SESSION['id_utente'] ?? 0);
$posts = Post::tutti($pdo, $idUtenteCorrente);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>NVIDIA COMMUNITY</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php require __DIR__ . '/nav.php'; ?>

    <h2>Tutti i Post</h2>
    <?php
    if (empty($posts) === true)
    {
        echo '<p>Nessun post presente.</p>';
    }
    else
    {
        foreach ($posts as $post)
        {
            $idPost = (int)$post->getIdPost();
            $titolo = $post->getTitolo();
            $contenuto = nl2br($post->getContenuto());
            $autore = $post->getAutore();
            $data = $post->getDataCreazione();
            $votiSu = $post->getVotiSu();
            $votiGiu = $post->getVotiGiu();

            echo '<article>';
            echo '<h3>' . $titolo . '</h3>';
            echo '<p>' . $contenuto . '</p>';
            echo '<p><small>Autore: <strong>' . $autore . '</strong> | Data: ' . $data . '</small></p>';
            echo '<p>Valutazioni: 👍 Pollice su: <strong>' . $votiSu . '</strong> | 👎 Pollice giù: <strong>' . $votiGiu . '</strong></p>';

            if ($idUtenteCorrente > 0)
            {
                $classeSu = 'btn-voto';
                $testoSu = '👍 Pollice su';
                if ($post->getVotoUtente() === 1)
                {
                    $classeSu = 'btn-voto attivo';
                    $testoSu = '👍 Pollice su (Tuo voto)';
                }

                $classeGiu = 'btn-voto';
                $testoGiu = '👎 Pollice giù';
                if ($post->getVotoUtente() === -1)
                {
                    $classeGiu = 'btn-voto attivo';
                    $testoGiu = '👎 Pollice giù (Tuo voto)';
                }

                echo '<div class="azioni">';
                echo '<form action="vota.php" method="POST">';
                echo '<input type="hidden" name="id_post" value="' . $idPost . '">';
                echo '<button type="submit" name="valore" value="1" class="' . $classeSu . '">' . $testoSu . '</button> ';
                echo '<button type="submit" name="valore" value="-1" class="' . $classeGiu . '">' . $testoGiu . '</button>';
                echo '</form>';

                if ($post->isAutore($idUtenteCorrente) === true)
                {
                    echo '<form action="elimina.php" method="POST" onsubmit="return confirm(\'Sei sicuro di voler eliminare questo post?\');">';
                    echo '<input type="hidden" name="elimina_id" value="' . $idPost . '">';
                    echo '<button type="submit" class="btn-elimina">Elimina</button>';
                    echo '</form>';
                }
                echo '</div>';
            }
            else
            {
                echo '<p><small><a href="login.php">Accedi</a> per votare.</small></p>';
            }

            echo '</article>';
        }
    }
    ?>
</body>
</html>
