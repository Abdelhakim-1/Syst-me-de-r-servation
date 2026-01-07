<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

ini_set('session.save_path', __DIR__ . '/sessions');
session_start();

$couchdb = require __DIR__ . '/config_couchdb.php';
$status=$couchdb->testConnection();
$isConnected = $status['success'] ?? false;
//var_dump($isConnected);

//$salles = $couchdb->getByType('salle');
//var_dump($salles);

if ($isConnected) {
    try {
        // Initialiser la DB si nécessaire
        $couchdb->initDatabase();

        // Ajouter les salles de base si elles n'existent pas
        $couchdb->initializeSalles();
    } catch (Exception $e) {
        $_SESSION['erreur'] = 'Erreur lors de l\'initialisation des salles : ' . $e->getMessage();
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'reserver') {
        $salleId = $_POST['salleId'] ?? '';
        $dateDebut = $_POST['dateDebut'] ?? '';
        $dateFin = $_POST['dateFin'] ?? '';
        $utilisateur = $_POST['utilisateur'] ?? '';
        $objet = $_POST['objet'] ?? '';
        $participants = $_POST['participants'] ?? 1;

        if (!$salleId || !$dateDebut || !$dateFin || !$utilisateur) {
            $_SESSION['erreur'] = 'Tous les champs sont obligatoires';
        } elseif (strtotime($dateDebut) >= strtotime($dateFin)) {
            $_SESSION['erreur'] = 'La date de fin doit être après la date de début';
        } elseif ($couchdb->hasConflict($salleId, $dateDebut, $dateFin)) {
            $_SESSION['erreur'] = 'Cette salle est déjà réservée pour cette plage horaire';
        } else {
            try {
                $reservation = [
                    '_id' => 'res_' . time(),
                    'type' => 'reservation',
                    'salleId' => $salleId,
                    'dateDebut' => $dateDebut,
                    'dateFin' => $dateFin,
                    'utilisateur' => $utilisateur,
                    'objet' => $objet,
                    'participants' => (int)$participants,
                    'statut' => 'confirmée',
                    'dateCreation' => date('Y-m-d H:i:s')
                ];

                $couchdb->upsert($reservation);
                $_SESSION['succes'] = 'Réservation créée avec succès !';
            } catch (Exception $e) {
                $_SESSION['erreur'] = 'Erreur lors de la création : ' . $e->getMessage();
            }
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } elseif ($action === 'supprimer') {
        $resId = $_POST['resId'] ?? '';
        try {
            $couchdb->delete($resId);
            $_SESSION['succes'] = 'Réservation supprimée';
        } catch (Exception $e) {
            $_SESSION['erreur'] = 'Erreur lors de la suppression : ' . $e->getMessage();
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Récupérer les données
try {
    $salles = $couchdb->getByType('salle');
    $reservations = $couchdb->getByType('reservation');

    // Trier par date
    usort($reservations, fn($a, $b) => strtotime($a['dateDebut']) - strtotime($b['dateDebut']));
} catch (Exception $e) {
    $_SESSION['erreur'] = 'Impossible de se connecter à CouchDB : ' . $e->getMessage();
    $salles = [];
    $reservations = [];
}

// Fonction pour obtenir le nom de la salle
function getNomSalle($salleId, $salles) {
    foreach ($salles as $s) {
        if ($s['_id'] === $salleId) return $s['nom'];
    }
    return 'Salle inconnue';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Système de Réservation - CouchDB</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        header {
            text-align: center;
            color: white;
            margin-bottom: 40px;
        }

        h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }

        .subtitle {
            font-size: 1.1em;
            opacity: 0.9;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            animation: slideIn 0.3s ease;
        }

        .alert.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        @media (max-width: 768px) {
            .content {
                grid-template-columns: 1fr;
            }
        }

        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            padding: 30px;
        }

        .card h2 {
            color: #667eea;
            margin-bottom: 20px;
            font-size: 1.5em;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 0.95em;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 1em;
            font-family: inherit;
            transition: border-color 0.3s;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 6px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            width: 100%;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        button:active {
            transform: translateY(0);
        }

        .btn-danger {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .btn-danger:hover {
            box-shadow: 0 5px 15px rgba(245, 87, 108, 0.4);
        }

        .reservations-container {
            display: grid;
            gap: 15px;
        }

        .reservation-card {
            border-left: 5px solid #667eea;
            background: #f8f9fa;
            padding: 18px;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .reservation-card:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transform: translateX(5px);
        }

        .res-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 12px;
        }

        .res-salle {
            font-size: 1.1em;
            font-weight: 700;
            color: #667eea;
        }

        .res-badge {
            background: #667eea;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }

        .res-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
            margin-bottom: 12px;
            font-size: 0.95em;
        }

        .res-detail-item {
            color: #666;
        }

        .res-detail-item strong {
            color: #333;
        }

        .res-actions {
            display: flex;
            gap: 10px;
        }

        .res-actions form {
            flex: 1;
        }

        .res-actions button {
            width: 100%;
            padding: 8px;
            font-size: 0.9em;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        .salle-item {
            padding: 12px;
            background: #f8f9fa;
            border-radius: 6px;
            margin-bottom: 10px;
            border: 2px solid #e0e0e0;
            transition: all 0.3s;
        }

        .salle-item:hover {
            border-color: #667eea;
            background: #f0f3ff;
        }

        .salle-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }

        .salle-info {
            font-size: 0.9em;
            color: #666;
            margin-bottom: 5px;
        }

        .salle-equipements {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 8px;
        }

        .equip-tag {
            background: #667eea;
            color: white;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 0.85em;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .stat-number {
            font-size: 2em;
            font-weight: 700;
            color: #667eea;
        }

        .stat-label {
            color: #666;
            font-size: 0.9em;
            margin-top: 5px;
        }

        .db-status {
            position: fixed;
            top: 20px;
            right: 20px;
            background: white;
            padding: 12px 20px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            font-size: 0.9em;
            font-weight: 600;
        }

        .db-status.connected {
            color: #28a745;
            border-left: 4px solid #28a745;
        }

        .db-status.disconnected {
            color: #dc3545;
            border-left: 4px solid #dc3545;
        }

        @media (max-width: 768px) {
            .stats {
                grid-template-columns: 1fr;
            }
            h1 {
                font-size: 1.8em;
            }
            .db-status {
                position: static;
                margin-bottom: 20px;
            }
        }
    </style>
</head>
<body>
<div class="db-status <?php echo $isConnected ? 'connected' : 'disconnected'; ?>">
    🔌 <?php echo $isConnected ? 'CouchDB Connecté' : 'CouchDB Déconnecté'; ?>
</div>
<div class="container">
    <header>
        <h1> Système de Réservation</h1>
        <p class="subtitle">Avec CouchDB NoSQL</p>
    </header>

    <?php if (isset($_SESSION['succes'])): ?>
        <div class="alert success">✓ <?php echo htmlspecialchars($_SESSION['succes']); ?></div>
        <?php unset($_SESSION['succes']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['erreur'])): ?>
        <div class="alert error">✗ <?php echo htmlspecialchars($_SESSION['erreur']); ?></div>
        <?php unset($_SESSION['erreur']); ?>
    <?php endif; ?>

    <div class="stats">
        <div class="stat-card">
            <div class="stat-number"><?php echo count($salles); ?></div>
            <div class="stat-label">Salles disponibles</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo count($reservations); ?></div>
            <div class="stat-label">Réservations totales</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo count(array_filter($reservations, fn($r) => $r['statut'] === 'confirmée')); ?></div>
            <div class="stat-label">Confirmées</div>
        </div>
    </div>

    <div class="content">
        <!-- Formulaire de réservation -->
        <div class="card">
            <h2>🎯 Nouvelle Réservation</h2>
            <form method="POST">
                <input type="hidden" name="action" value="reserver">

                <div class="form-group">
                    <label for="salleId">Salle *</label>
                    <select id="salleId" name="salleId" required>
                        <option value="">-- Sélectionner une salle --</option>
                        <?php foreach ($salles as $salle): ?>
                            <option value="<?php echo htmlspecialchars($salle['_id']); ?>">
                                <?php echo htmlspecialchars($salle['nom']); ?> (Cap: <?php echo $salle['capacite']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="utilisateur">Votre nom *</label>
                    <input type="text" id="utilisateur" name="utilisateur" required>
                </div>

                <div class="form-group">
                    <label for="objet">Objet de la réunion *</label>
                    <textarea id="objet" name="objet" rows="2" placeholder="Ex: Réunion d'équipe, Formation..." required></textarea>
                </div>

                <div class="form-group">
                    <label for="participants">Nombre de participants *</label>
                    <input type="number" id="participants" name="participants" min="1" value="1" required>
                </div>

                <div class="form-group">
                    <label for="dateDebut">Date et heure de début *</label>
                    <input type="datetime-local" id="dateDebut" name="dateDebut" required>
                </div>

                <div class="form-group">
                    <label for="dateFin">Date et heure de fin *</label>
                    <input type="datetime-local" id="dateFin" name="dateFin" required>
                </div>

                <button type="submit">Réserver la salle</button>
            </form>
        </div>

        <!-- Détails des salles -->
        <div class="card">
            <h2>🏢 Salles & Équipements</h2>
            <div>
                <?php if (empty($salles)): ?>
                    <div class="empty-state">
                        <p>Impossible de charger les salles. Vérifiez votre connexion CouchDB.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($salles as $salle): ?>
                        <div class="salle-item">
                            <div class="salle-name"><?php echo htmlspecialchars($salle['nom']); ?></div>
                            <div class="salle-info">📍 <?php echo htmlspecialchars($salle['localisation']); ?> | 👥 Capacité: <?php echo $salle['capacite']; ?></div>
                            <div class="salle-equipements">
                                <?php foreach ($salle['equipements'] as $equip): ?>
                                    <span class="equip-tag"><?php echo htmlspecialchars($equip); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Liste des réservations -->
    <div class="card">
        <h2>📋 Réservations par Date</h2>
        <div class="reservations-container">
            <?php if (empty($reservations)): ?>
                <div class="empty-state">
                    <p>Aucune réservation pour le moment</p>
                </div>
            <?php else: ?>
                <?php foreach ($reservations as $res): ?>
                    <div class="reservation-card">
                        <div class="res-header">
                            <span class="res-salle"><?php echo htmlspecialchars(getNomSalle($res['salleId'], $salles)); ?></span>
                            <span class="res-badge"><?php echo ucfirst($res['statut']); ?></span>
                        </div>
                        <div class="res-details">
                            <div class="res-detail-item">
                                <strong>👤 Organisateur:</strong> <?php echo htmlspecialchars($res['utilisateur']); ?>
                            </div>
                            <div class="res-detail-item">
                                <strong>📅 Date:</strong> <?php echo date('d/m/Y', strtotime($res['dateDebut'])); ?>
                            </div>
                            <div class="res-detail-item">
                                <strong>⏰ Horaires:</strong> <?php echo date('H:i', strtotime($res['dateDebut'])); ?> - <?php echo date('H:i', strtotime($res['dateFin'])); ?>
                            </div>
                            <div class="res-detail-item">
                                <strong>👥 Participants:</strong> <?php echo $res['participants']; ?>
                            </div>
                        </div>
                        <div class="res-detail-item" style="margin-bottom: 12px;">
                            <strong>📌 Objet:</strong> <?php echo htmlspecialchars($res['objet']); ?>
                        </div>
                        <div class="res-actions">
                            <form method="POST" style="flex: 1;">
                                <input type="hidden" name="action" value="supprimer">
                                <input type="hidden" name="resId" value="<?php echo htmlspecialchars($res['_id']); ?>">
                                <button type="submit" class="btn-danger" onclick="return confirm('Confirmer la suppression ?')">Supprimer</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>

