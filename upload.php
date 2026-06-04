<?php
include 'db.php'; // Connexion à la base de données
include 'auth.php'; // Authentification utilisateur

// Fonction pour trouver la meilleure correspondance unique
function findBestMatch($libelle, $tiers) {
    $matches = [];
    foreach ($tiers as $tier) {
        // Normaliser les libellés pour les comparer sans tenir compte de la casse, des espaces et autres caractères spéciaux
        $normalizedLibelle = preg_replace('/[^A-Za-z0-9]/', '', strtolower($libelle));
        $normalizedTierName = preg_replace('/[^A-Za-z0-9]/', '', strtolower($tier['nom_tiers']));
        
        similar_text($normalizedLibelle, $normalizedTierName, $similarity);
        if ($similarity >= 50) { // Diminution du seuil pour inclure des correspondances potentielles
            $matches[] = $tier;
        }
    }

    // Retourner la correspondance unique si elle existe, sinon null
    return count($matches) === 1 ? $matches[0] : null;
}

// Vérifier si un fichier a été téléchargé
if (isset($_FILES['file'])) {
    // Traitement du fichier CSV
    $file = $_FILES['file']['tmp_name'];

    // Vérification de l'importation du fichier (évite les doublons)
    $file_nameIndex = $_FILES['file']['name'];
    $stmt_check = $conn->prepare("SELECT * FROM import_files WHERE file_nameIndex = ?");
    $stmt_check->execute([$file_nameIndex]);
    if ($stmt_check->rowCount() > 0) {
        $message = "Ce fichier a déjà été importé.";
    } else {
        if (($handle = fopen($file, "r")) !== FALSE) {
            $header = fgetcsv($handle, 1000, ";"); // Lire les entêtes du fichier
            $operations = [];
            $invalid_rows = 0;

            // Récupérer tous les tiers pour effectuer la correspondance
            $tiers = $conn->query("SELECT id, nom_tiers, numero_compte FROM tiers")->fetchAll(PDO::FETCH_ASSOC);

            while (($data = fgetcsv($handle, 1000, ";")) !== FALSE) {
                // Ignorer les lignes vides
                if (empty($data[2])) continue;

                // Validation et conversion des dates
                $date_operation_obj = DateTime::createFromFormat('d-m-Y', $data[0]);
                $date_valeur_obj = DateTime::createFromFormat('d-m-Y', $data[1]);

                if (!$date_operation_obj || !$date_valeur_obj) {
                    $invalid_rows++;
                    continue; // Passer à la ligne suivante si une date est invalide
                }

                $date_operation = $date_operation_obj->format('Y-m-d');
                $date_valeur = $date_valeur_obj->format('Y-m-d');

                // Lecture des autres données
                $libelle_operation = $data[2];
                $montant_operation = str_replace(',', '.', $data[3]);
                $type_operation = ($montant_operation >= 0) ? 'PRODUIT' : 'CHARGE';

                // Recherche floue du tiers basé sur le libellé
                $best_match = findBestMatch($libelle_operation, $tiers);

                // Initialisation de multi_match_options pour éviter les erreurs
                $multi_match_options = [];

                if ($best_match) {
                    // Si une correspondance unique est trouvée, associer directement
                    $operations[] = [
                        'date_operation' => $date_operation,
                        'date_valeur' => $date_valeur,
                        'libelle_operation' => $libelle_operation,
                        'montant_operation' => $montant_operation,
                        'type_operation' => $type_operation,
                        'tiers_id' => $best_match['id'],
                        'nom_tiers' => $best_match['nom_tiers'],
                        'multi_match_options' => [] // Aucune option multiple si une correspondance unique
                    ];
                } else {
                    // Si aucune correspondance unique n'est trouvée, stocker pour validation manuelle
                    foreach ($tiers as $tier) {
                        $multi_match_options[] = [
                            'id' => $tier['id'],
                            'nom' => $tier['nom_tiers']
                        ];
                    }
                    $operations[] = [
                        'date_operation' => $date_operation,
                        'date_valeur' => $date_valeur,
                        'libelle_operation' => $libelle_operation,
                        'montant_operation' => $montant_operation,
                        'type_operation' => $type_operation,
                        'multi_match_options' => $multi_match_options // Ajouter les options multiples ici
                    ];
                }
            }
            fclose($handle);

            // Enregistrement des opérations dans la base de données
            foreach ($operations as $operation) {
                // Vérification de tiers_id et insertion en conséquence
                if (isset($operation['tiers_id']) && $operation['tiers_id'] !== null) {
                    $stmt = $conn->prepare("INSERT INTO operations (date_operation, date_valeur, libelle_operation, montant_operation, type_operation, tiers_id) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([ 
                        $operation['date_operation'],
                        $operation['date_valeur'],
                        $operation['libelle_operation'],
                        $operation['montant_operation'],
                        $operation['type_operation'],
                        $operation['tiers_id']
                    ]);
                } else {
                    // Si aucune correspondance, enregistrement sans tiers_id
                    $stmt = $conn->prepare("INSERT INTO operations (date_operation, date_valeur, libelle_operation, montant_operation, type_operation) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([ 
                        $operation['date_operation'],
                        $operation['date_valeur'],
                        $operation['libelle_operation'],
                        $operation['montant_operation'],
                        $operation['type_operation']
                    ]);
                }
            }

            // Enregistrer dans la table des imports pour éviter les doublons
            $stmt_import = $conn->prepare("INSERT INTO import_files (file_nameIndex) VALUES (?)");
            $stmt_import->execute([$file_nameIndex]);

            $message = "Le fichier a été importé avec succès et les opérations ont été enregistrées.";

            // Ajouter un message pour les lignes invalides
            if ($invalid_rows > 0) {
                $message .= " Certaines lignes ($invalid_rows) ont été ignorées en raison de dates invalides.";
            }
        }
    }
}

// Gérer la modification de l'association du tiers
if (isset($_POST['modifier_association'])) {
    $operation_id = $_POST['operation_id'];
    $tiers_id = $_POST['tiers_id'];

    // Mise à jour de l'opération avec le nouveau tiers
    $stmt = $conn->prepare("UPDATE operations SET tiers_id = ? WHERE id = ?");
    $stmt->execute([$tiers_id, $operation_id]);

    // Rediriger pour éviter la réexécution du formulaire
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

// Récupérer les opérations
$operations = $conn->query("SELECT o.*, t.nom_tiers FROM operations o 
                            LEFT JOIN tiers t ON o.tiers_id = t.id
                            ORDER BY o.date_operation DESC")->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les tiers
$tiers = $conn->query("SELECT id, nom_tiers, numero_compte FROM tiers ORDER BY nom_tiers ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analyse et Lien des Opérations</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <link rel="icon" href="Photo & image/cropped-cropped-2019-20-Logo_DBS_Carre - Copie.png" type="image/png"> <!-- Ajout du favicon -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <style>
        .btn-red {
            background-color: #fa193b;
            color: white;
        }
        .btn-red:hover {
            background-color: #e01e31;
            color: white;
        }
        .btn-back {
            background-color: #007bff;
            color: white;
        }
        .btn-back:hover {
            background-color: #0056b3;
            color: white;
        }
        .table th, .table td {
            vertical-align: middle;
        }
        .select2-container {
            width: 100% !important;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <h2 class="text-center">Analyse des Opérations</h2>

        <?php if (isset($message)): ?>
            <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="file" class="form-label">Télécharger un fichier CSV</label>
                <input type="file" class="form-control" id="file" name="file" required>
            </div>
            <button type="submit" class="btn btn-red">Télécharger et Analyser</button>
        </form>

        <h3 class="mt-5">Liste des Opérations</h3>
        <table class="table table-striped mt-3">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Date Valeur</th>
                    <th>Libellé</th>
                    <th>Montant</th>
                    <th>Type d'opération</th>
                    <th>Tiers</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($operations as $operation): ?>
                    <tr>
                        <td><?= $operation['date_operation'] ?></td>
                        <td><?= $operation['date_valeur'] ?></td>
                        <td><?= htmlspecialchars($operation['libelle_operation']) ?></td>
                        <td><?= number_format($operation['montant_operation'], 2, ',', ' ') ?> €</td>
                        <td><?= $operation['type_operation'] ?></td>
                        <td>
                            <?php if ($operation['tiers_id']): ?>
                                <?= htmlspecialchars($operation['nom_tiers']) ?>
                                <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modifierModal<?= $operation['id'] ?>">Modifier</button>
                            <?php else: ?>
                                <select class="form-select select2" name="tiers_id_<?= $operation['id'] ?>" required>
                                    <option value="">Sélectionner un tiers</option>
                                    <?php foreach ($tiers as $tier): ?>
                                        <option value="<?= $tier['id'] ?>"><?= htmlspecialchars($tier['nom_tiers']) ?> - <?= $tier['numero_compte'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!$operation['tiers_id']): ?>
                                <button type="button" class="btn btn-red associer" data-operation-id="<?= $operation['id'] ?>">Associer</button>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <!-- Modal pour modifier l'association -->
                    <div class="modal fade" id="modifierModal<?= $operation['id'] ?>" tabindex="-1" aria-labelledby="modifierModalLabel<?= $operation['id'] ?>" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="modifierModalLabel<?= $operation['id'] ?>">Modifier l'association</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label for="tiers_id" class="form-label">Sélectionner un tiers</label>
                                            <select class="form-select" name="tiers_id">
                                                <option value="">Sélectionner un tiers</option>
                                                <?php foreach ($tiers as $tier): ?>
                                                    <option value="<?= $tier['id'] ?>" <?= ($tier['id'] == $operation['tiers_id']) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($tier['nom_tiers']) ?> - <?= $tier['numero_compte'] ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <input type="hidden" name="operation_id" value="<?= $operation['id'] ?>">
                                        <button type="submit" name="modifier_association" class="btn btn-primary">Modifier</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php endforeach; ?>
            </tbody>
        </table>

        <a href="index.php" class="btn btn-red mt-3">Retour à l'accueil</a>
    </div>

    <script>
        $(document).ready(function() {
            $('.select2').select2({
                placeholder: 'Rechercher un tiers',
                width: 'resolve'
            });

            $('.associer').click(function() {
                var operationId = $(this).data('operation-id');
                var tiersId = $('select[name="tiers_id_' + operationId + '"]').val();

                if (tiersId) {
                    $.ajax({
                        url: 'associer_tiers.php',
                        method: 'POST',
                        data: {
                            operation_id: operationId,
                            tiers_id: tiersId
                        },
                        success: function(response) {
                            alert(response);
                            location.reload(); // Recharger la page pour mettre à jour la liste
                        },
                        error: function() {
                            alert('Erreur lors de l\'association.');
                        }
                    });
                } else {
                    alert('Veuillez sélectionner un tiers.');
                }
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