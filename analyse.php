<?php
include 'db.php';
include 'auth.php';

// Récupération des données filtrées
$filtre_date_debut = $_GET['date_debut'] ?? '';
$filtre_date_fin = $_GET['date_fin'] ?? '';
$filtre_type = $_GET['type'] ?? '';
$filtre_tiers = $_GET['tiers'] ?? [];

// Requête pour récupérer les tiers (nom_tiers, numero_compte)
$query_tiers = "SELECT id, nom_tiers, numero_compte FROM tiers ORDER BY nom_tiers";
$tiers_result = $conn->query($query_tiers);
$tiers = $tiers_result->fetchAll(PDO::FETCH_ASSOC);

// Requête principale pour les opérations
$query = "
    SELECT operations.*, tiers.numero_compte, tiers.nom_tiers, date_operation 
    FROM operations
    LEFT JOIN tiers ON operations.tiers_id = tiers.id
    WHERE 1
";
$params = [];

// Application des filtres
if ($filtre_date_debut) {
    $query .= " AND date_operation >= ?";
    $params[] = $filtre_date_debut;
}
if ($filtre_date_fin) {
    $query .= " AND date_operation <= ?";
    $params[] = $filtre_date_fin;
}
if ($filtre_type) {
    $query .= " AND type_operation = ?";
    $params[] = $filtre_type;
}
if (!empty($filtre_tiers)) {
    $query .= " AND tiers.id IN (" . implode(",", array_fill(0, count($filtre_tiers), '?')) . ")";
    $params = array_merge($params, $filtre_tiers);
}

$query .= " ORDER BY date_operation";
$operations = $conn->prepare($query);
$operations->execute($params);
$data = $operations->fetchAll(PDO::FETCH_ASSOC);

// Préparer les données pour les graphiques (groupées par date)
$date_labels = [];
$charges = [];
$produits = [];

foreach ($data as $operation) {
    $date = $operation['date_operation'];
    $montant = abs($operation['montant_operation']);

    if (!isset($date_labels[$date])) {
        $date_labels[$date] = true;
        $charges[$date] = 0;
        $produits[$date] = 0;
    }

    if ($operation['type_operation'] === 'CHARGE') {
        $charges[$date] += $montant;
    } else {
        $produits[$date] += $montant;
    }
}

$date_labels = array_keys($date_labels);
$total_charges = array_sum($charges);
$total_produits = array_sum($produits);

// Génération du rapport CSV si demandé
if (isset($_GET['download_report'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=rapport_analyse.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Date', 'Libellé', 'Montant', 'Type', 'Compte', 'Tiers']);

    foreach ($data as $operation) {
        fputcsv($output, [
            $operation['date_operation'],
            $operation['libelle_operation'],
            number_format($operation['montant_operation'], 2, ',', ' '),
            $operation['type_operation'],
            $operation['numero_compte'] ?? 'Non attribué',
            $operation['nom_tiers'] ?? 'Non attribué'
        ]);
    }
    fclose($output);
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analyse des Données</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
    <link rel="icon" href="Photo & image/cropped-cropped-2019-20-Logo_DBS_Carre - Copie.png" type="image/png"> <!-- Ajout du favicon -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
    <style>
        .btn-red {
            background-color: #fa193b;
            color: white;
        }

        .btn-red:hover {
            background-color: #e01e31;
            color: white;
        }

        .container {
            max-width: 1200px;
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        .dropdown-menu {
            max-height: 300px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="d-flex justify-content-between mb-4">
            <h2 class="text-center">Analyse des Données</h2>
            <a href="index.php" class="btn btn-red">Retour à l'accueil</a>
        </div>

        <!-- Formulaire de filtrage -->
        <form method="GET" class="row g-3 mb-4">
            <div class="col-md-3">
                <input type="date" name="date_debut" class="form-control" value="<?= $filtre_date_debut ?>">
            </div>
            <div class="col-md-3">
                <input type="date" name="date_fin" class="form-control" value="<?= $filtre_date_fin ?>">
            </div>
            <div class="col-md-3">
                <select name="type" class="form-select">
                    <option value="">Tous</option>
                    <option value="CHARGE" <?= $filtre_type === 'CHARGE' ? 'selected' : '' ?>>Charges</option>
                    <option value="PRODUIT" <?= $filtre_type === 'PRODUIT' ? 'selected' : '' ?>>Produits</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="tiers[]" class="form-select select2" multiple="multiple">
                    <option value="">Tous les tiers</option>
                    <?php foreach ($tiers as $tier): ?>
                        <option value="<?= $tier['id'] ?>" <?= in_array($tier['id'], $filtre_tiers) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($tier['nom_tiers']) ?> (<?= htmlspecialchars($tier['numero_compte']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-red w-100">Filtrer</button>
            </div>
            <div class="col-md-2">
                <button type="submit" name="download_report" class="btn btn-secondary w-100">Télécharger le rapport</button>
            </div>
        </form>

        <!-- Graphiques -->
        <div class="chart-container mb-4">
            <canvas id="comparisonChart"></canvas>
        </div>

        <!-- Données tabulaires -->
        <table class="table table-striped mt-4">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Libellé</th>
                    <th>Montant</th>
                    <th>Type</th>
                    <th>Compte</th>
                    <th>Tiers</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($data)): ?>
                    <tr>
                        <td colspan="6" class="text-center">Aucune donnée disponible pour cette recherche.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($data as $operation): ?>
                        <tr>
                            <td><?= $operation['date_operation'] ?></td>
                            <td><?= htmlspecialchars($operation['libelle_operation']) ?></td>
                            <td><?= number_format($operation['montant_operation'], 2, ',', ' ') ?> €</td>
                            <td><?= $operation['type_operation'] ?></td>
                            <td><?= htmlspecialchars($operation['numero_compte'] ?? 'Non attribué') ?></td>
                            <td><?= htmlspecialchars($operation['nom_tiers'] ?? 'Non attribué') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const labels = <?= json_encode($date_labels) ?>;
            const chargesData = <?= json_encode(array_values($charges)) ?>;
            const produitsData = <?= json_encode(array_values($produits)) ?>;

            new Chart(document.getElementById('comparisonChart'), {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Charges',
                            data: chargesData,
                            backgroundColor: '#ff6384'
                        },
                        {
                            label: 'Produits',
                            data: produitsData,
                            backgroundColor: '#36a2eb'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { beginAtZero: true },
                        y: { beginAtZero: true }
                    }
                }
            });

            // Initialisation de Select2 pour la sélection multiple avec recherche
            $('.select2').select2({
                placeholder: 'Sélectionnez un ou plusieurs tiers',
                width: '100%'
            });
        });
    </script>
<script>
    let inactivityTime = 0;
    const alertTime = 3 * 60 * 1000; // 3 minutes en millisecondes avant l'alerte
    const warningDuration = 20 * 1000; // 20 secondes pour le message d'alerte

    let alertTimeout;

    function resetInactivityTimer() {
        clearTimeout(alertTimeout);
        inactivityTime = 0;

        // Redémarrer le décompte d'inactivité
        alertTimeout = setTimeout(() => {
            showAlert();
        }, alertTime);
    }

    function playAlertSound() {
        const audio = new Audio('Photo & image/siren-alert-96052.mp3'); // Remplacez par le chemin de votre fichier audio
        audio.play();
    }

    function showAlert() {
        playAlertSound();
        const alertBox = document.createElement('div');
        alertBox.id = 'alert-box';
        alertBox.style.position = 'fixed';
        alertBox.style.top = '50%';
        alertBox.style.left = '50%';
        alertBox.style.transform = 'translate(-50%, -50%)';
        alertBox.style.padding = '20px';
        alertBox.style.backgroundColor = 'red';
        alertBox.style.color = 'white';
        alertBox.style.fontSize = '18px';
        alertBox.style.zIndex = '10000';
        alertBox.innerText = "Vous êtes inactif depuis 3 minutes. L'application va se déconnecter dans 20 secondes si aucune action n'est effectuée.";

        document.body.appendChild(alertBox);

        // Retirer le message après 20 secondes
        setTimeout(() => {
            document.body.removeChild(alertBox);
            logoutUser();
        }, warningDuration);
    }

    function logoutUser() {
        window.location.href = 'logout.php'; // Déconnecter l'utilisateur
    }

    // Réinitialiser le timer sur n'importe quelle activité
    window.onload = resetInactivityTimer;
    document.onmousemove = resetInactivityTimer;
    document.onkeypress = resetInactivityTimer;
</script>
</body>
</html>