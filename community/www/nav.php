<h1>NVIDIA COMMUNITY</h1>
<nav>
    <a href="index.php"><button type="button">Home</button></a>
    <a href="aggiungi.php"><button type="button">Aggiungi</button></a>
    <?php
    if (empty($_SESSION['id_utente']) === false)
    {
        $utenteHtml = $_SESSION['utente'];
        echo '<span>Utente: <strong>' . $utenteHtml . '</strong></span>';
        echo '<a href="logout.php"><button type="button">Logout</button></a>';
    }
    else
    {
        echo '<a href="login.php"><button type="button">Login</button></a>';
        echo '<a href="registrati.php"><button type="button">Registrati</button></a>';
    }
    ?>
</nav>
<hr>
