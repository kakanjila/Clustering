<?php
$host = 'haproxy_db';
$user = 'app';
$pass = 'apppass';
$db   = 'appdb';
$server = gethostname();

$mysqli = new mysqli($host, $user, $pass, $db, 3306);
if ($mysqli->connect_error) {
    die("Connexion échouée : " . $mysqli->connect_error);
}

// Créer la table
$mysqli->query("CREATE TABLE IF NOT EXISTS visits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    visit_time DATETIME DEFAULT CURRENT_TIMESTAMP,
    server VARCHAR(50),
    note TEXT
)");

// === CRUD ===
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;

// CREATE
if ($action === 'add' && !empty($_POST['note'])) {
    $note = $mysqli->real_escape_string($_POST['note']);
    $srv = $mysqli->real_escape_string($server);
    $mysqli->query("INSERT INTO visits (server) VALUES ('$srv')");
    header("Location: /"); exit;
}

// UPDATE
if ($action === 'edit' && $id && !empty($_POST['note'])) {
    $note = $mysqli->real_escape_string($_POST['note']);
    $mysqli->query("UPDATE visits SET note='$note' WHERE id=$id");
    header("Location: /"); exit;
}

// DELETE
if ($action === 'delete' && $id) {
    $mysqli->query("DELETE FROM visits WHERE id=$id");
    header("Location: /"); exit;
}

// READ
$total = $mysqli->query("SELECT COUNT(*) AS c FROM visits")->fetch_assoc()['c'];
$res = $mysqli->query("SELECT * FROM visits ORDER BY id DESC LIMIT 20");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD - Cluster HA MySQL</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #0f172a; color: #e2e8f0; margin: 0; padding: 20px; }
        .container { max-width: 1000px; margin: 30px auto; background: #1e293b; border-radius: 16px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        h1 { text-align: center; color: #38bdf8; text-shadow: 0 0 10px #38bdf8; }
        .stats { display: flex; justify-content: center; gap: 30px; margin: 20px 0; flex-wrap: wrap; }
        .stat { background: #334155; padding: 15px 25px; border-radius: 12px; text-align: center; min-width: 140px; }
        .stat h3 { margin: 0; color: #94a3b8; font-size: 0.9em; }
        .stat p { margin: 8px 0 0; font-size: 1.6em; font-weight: bold; color: #38bdf8; }
        .server { background: #38bdf8; color: #0f172a; padding: 6px 14px; border-radius: 8px; font-weight: bold; animation: pulse 2s infinite; }
        @keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(56,189,248,0.7); } 70% { box-shadow: 0 0 0 10px rgba(56,189,248,0); } 100% { box-shadow: 0 0 0 0 rgba(56,189,248,0); } }

        .crud-form { background: #334155; padding: 20px; border-radius: 12px; margin: 20px 0; }
        input, textarea, button { padding: 10px; margin: 8px 0; border-radius: 8px; border: none; width: 100%; font-size: 1em; }
        textarea { height: 80px; resize: vertical; }
        button { background: #38bdf8; color: #0f172a; font-weight: bold; cursor: pointer; transition: 0.3s; }
        button:hover { background: #0ea5e9; transform: scale(1.02); }

        table { width: 100%; border-collapse: collapse; margin-top: 20px; background: #1e293b; border-radius: 12px; overflow: hidden; }
        th { background: #38bdf8; color: #0f172a; padding: 14px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #334155; }
        tr:hover { background: #334155; }
        .actions a { color: #fbbf24; margin: 0 8px; text-decoration: none; font-weight: bold; }
        .actions a:hover { color: #f59e0b; text-decoration: underline; }
        .actions .delete { color: #ef4444; }
        .actions .delete:hover { color: #dc2626; }

        .footer { text-align: center; margin-top: 30px; color: #64748b; font-size: 0.9em; }
    </style>
</head>
<body>
    <div class="container">
        <h1>CRUD - Cluster HA MySQL</h1>
        <p style="text-align:center; color:#fbbf24;">Master-Master + HAProxy + Load Balancing</p>

        <div class="stats">
            <div class="stat">
                <h3>Visites totales</h3>
                <p><?php echo $total; ?></p>
            </div>
            <div class="stat">
                <h3>Serveur actuel</h3>
                <p><span class="server"><?php echo $server; ?></span></p>
            </div>
        </div>

        <!-- CREATE -->
        <div class="crud-form">
            <form method="post" action="?action=add">
                <h3>Ajouter une visite</h3>
                <textarea name="note" placeholder="Note (ex: test CRUD)" required></textarea>
                <button type="submit">Ajouter</button>
            </form>
        </div>

        <!-- READ + UPDATE + DELETE -->
        <h2>Dernières 20 visites</h2>
        <table>
            <tr>
                <th>ID</th>
                <th>Heure</th>
                <th>Serveur</th>
                <th>Actions</th>
            </tr>
            <?php while ($r = $res->fetch_assoc()): ?>
            <tr>
                <td><?php echo $r['id']; ?></td>
                <td><?php echo $r['visit_time']; ?></td>
                <td><?php echo htmlspecialchars($r['server']); ?></td>
                <td class="actions">
                    <a href="?action=edit&id=<?php echo $r['id']; ?>">Modifier</a>
                    <a href="?action=delete&id=<?php echo $r['id']; ?>" class="delete" onclick="return confirm('Supprimer ?');">Supprimer</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>

        <div class="footer">
            Haute Disponibilité • Réplication en temps réel • CRUD complet
        </div>
    </div>
</body>
</html>
<?php $mysqli->close(); ?>