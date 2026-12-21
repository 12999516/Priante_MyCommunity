<?php
/**
 * Classe Post (Modulo 8)
 * Rappresenta un record della tabella POST con autore (Modulo 7) e valutazioni (Modulo 9).
 */
class Post
{
    private ?int $idPost;
    private string $titolo;
    private string $contenuto;
    private string $dataCreazione;
    private ?int $idUtente;
    private string $autore;
    private int $votiSu;
    private int $votiGiu;
    private int $votoUtente;

    /**
     * Costruttore che riceve l'array associativo restituito dalla query SQL.
     */
    public function __construct(array $row = [])
    {
        $this->idPost        = isset($row['ID_POST']) ? (int)$row['ID_POST'] : null;
        $this->titolo        = trim((string)($row['TITOLO'] ?? ''));
        $this->contenuto     = trim((string)($row['CONTENUTO'] ?? ''));
        $this->dataCreazione = (string)($row['DATA_CREAZIONE'] ?? '');
        $this->idUtente      = isset($row['ID_UTENTE']) ? (int)$row['ID_UTENTE'] : null;
        $this->autore        = (string)($row['AUTORE'] ?? 'Sconosciuto');
        $this->votiSu        = (int)($row['VOTI_SU'] ?? 0);
        $this->votiGiu       = (int)($row['VOTI_GIU'] ?? 0);
        $this->votoUtente    = (int)($row['VOTO_UTENTE'] ?? 0);
    }

    public function getIdPost(): ?int
    {
        return $this->idPost;
    }

    public function getTitolo(): string
    {
        return $this->titolo;
    }

    public function getContenuto(): string
    {
        return $this->contenuto;
    }

    public function getDataCreazione(): string
    {
        return $this->dataCreazione;
    }

    public function getIdUtente(): ?int
    {
        return $this->idUtente;
    }

    public function getAutore(): string
    {
        return $this->autore;
    }

    public function getVotiSu(): int
    {
        return $this->votiSu;
    }

    public function getVotiGiu(): int
    {
        return $this->votiGiu;
    }

    public function getVotoUtente(): int
    {
        return $this->votoUtente;
    }

    public function isAutore(?int $idUtente): bool
    {
        return $this->idUtente !== null
            && $idUtente !== null
            && $this->idUtente === $idUtente;
    }

    /**
     * Restituisce tutti i post come oggetti Post, includendo autore e conteggio voti.
     * @return Post[]
     */
    public static function tutti(PDO $pdo, int $idUtenteCorrente = 0): array
    {
        $sql = "SELECT p.ID_POST, p.TITOLO, p.CONTENUTO, p.DATA_CREAZIONE, p.ID_UTENTE, u.USERNAME AS AUTORE
                FROM POST p
                LEFT JOIN UTENTE u ON p.ID_UTENTE = u.ID_UTENTE
                ORDER BY p.ID_POST DESC";

        $stmt = $pdo->query($sql);

        $stmtVotiSu = $pdo->prepare("SELECT COUNT(*) AS TOTALE FROM VOTO WHERE ID_POST = :id AND VALORE = 1");
        $stmtVotiGiu = $pdo->prepare("SELECT COUNT(*) AS TOTALE FROM VOTO WHERE ID_POST = :id AND VALORE = -1");
        $stmtVotoUtente = $pdo->prepare("SELECT VALORE FROM VOTO WHERE ID_POST = :id AND ID_UTENTE = :u LIMIT 1");

        $righe = $stmt->fetchAll();
        $posts = [];
        foreach ($righe as $row)
        {
            $idPost = (int)$row['ID_POST'];

            $stmtVotiSu->execute([
                ':id' => $idPost,
            ]);
            $rigaSu = $stmtVotiSu->fetch();
            $row['VOTI_SU'] = ($rigaSu !== false) ? (int)$rigaSu['TOTALE'] : 0;

            $stmtVotiGiu->execute([
                ':id' => $idPost,
            ]);
            $rigaGiu = $stmtVotiGiu->fetch();
            $row['VOTI_GIU'] = ($rigaGiu !== false) ? (int)$rigaGiu['TOTALE'] : 0;

            $row['VOTO_UTENTE'] = 0;
            if ($idUtenteCorrente > 0)
            {
                $stmtVotoUtente->execute([
                    ':id' => $idPost,
                    ':u'  => $idUtenteCorrente,
                ]);
                $rigaVoto = $stmtVotoUtente->fetch();
                if ($rigaVoto !== false)
                {
                    $row['VOTO_UTENTE'] = (int)$rigaVoto['VALORE'];
                }
            }

            $posts[] = new self($row);
        }

        return $posts;
    }

    public static function trovaPerId(PDO $pdo, int $idPost): ?self
    {
        $sql = "SELECT p.*, u.USERNAME AS AUTORE
                FROM POST p
                LEFT JOIN UTENTE u ON p.ID_UTENTE = u.ID_UTENTE
                WHERE p.ID_POST = :id
                LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id' => $idPost,
        ]);

        $row = $stmt->fetch();
        if ($row !== false)
        {
            return new self($row);
        }

        return null;
    }

    public function salva(PDO $pdo): bool
    {
        if ($this->titolo === '' || $this->contenuto === '' || $this->idUtente === null)
        {
            return false;
        }

        $sql = "INSERT INTO POST (TITOLO, CONTENUTO, DATA_CREAZIONE, ID_UTENTE)
                VALUES (:titolo, :contenuto, CURDATE(), :id_utente)";

        $stmt = $pdo->prepare($sql);
        $ok = $stmt->execute([
            ':titolo'    => $this->titolo,
            ':contenuto' => $this->contenuto,
            ':id_utente' => $this->idUtente,
        ]);

        if ($ok === true)
        {
            $this->idPost = (int)$pdo->lastInsertId();
        }

        return $ok;
    }

    public function elimina(PDO $pdo, int $idUtente): bool
    {
        if ($this->isAutore($idUtente) === false || $this->idPost === null)
        {
            return false;
        }

        $sql = "DELETE FROM POST
                WHERE ID_POST = :id AND ID_UTENTE = :id_utente";

        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':id'        => $this->idPost,
            ':id_utente' => $idUtente,
        ]);
    }

    public static function vota(PDO $pdo, int $idPost, int $idUtente, int $valore): void
    {
        if (in_array($valore, [1, -1], true) === false || self::trovaPerId($pdo, $idPost) === null)
        {
            return;
        }

        $sqlCerca = "SELECT ID_VOTO, VALORE
                     FROM VOTO
                     WHERE ID_POST = :post AND ID_UTENTE = :utente
                     LIMIT 1";

        $stmt = $pdo->prepare($sqlCerca);
        $stmt->execute([
            ':post'   => $idPost,
            ':utente' => $idUtente,
        ]);

        $esistente = $stmt->fetch();

        if ($esistente === false)
        {
            $sqlInsert = "INSERT INTO VOTO (ID_POST, ID_UTENTE, VALORE)
                          VALUES (:post, :utente, :valore)";

            $stmtInsert = $pdo->prepare($sqlInsert);
            $stmtInsert->execute([
                ':post'   => $idPost,
                ':utente' => $idUtente,
                ':valore' => $valore,
            ]);
        }
        elseif ((int)$esistente['VALORE'] === $valore)
        {
            $sqlDelete = "DELETE FROM VOTO
                          WHERE ID_VOTO = :id";

            $stmtDelete = $pdo->prepare($sqlDelete);
            $stmtDelete->execute([
                ':id' => $esistente['ID_VOTO'],
            ]);
        }
        else
        {
            $sqlUpdate = "UPDATE VOTO
                          SET VALORE = :valore
                          WHERE ID_VOTO = :id";

            $stmtUpdate = $pdo->prepare($sqlUpdate);
            $stmtUpdate->execute([
                ':valore' => $valore,
                ':id'     => $esistente['ID_VOTO'],
            ]);
        }
    }
}
