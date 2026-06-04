<?php
include 'db.php';
include 'auth.php';

// Suppression d'un tiers après confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'confirm_delete_tier') {
    $tier_id = intval($_POST['tier_id']);
    $query = "DELETE FROM tiers WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$tier_id]);
    $message = "Tiers supprimé avec succès.";
}

// Ajout d'un nouveau tiers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_tier') {
    $nom_tiers = trim($_POST['nom_tiers']);
    $numero_compte = trim($_POST['numero_compte']);
    $detail_compte = trim($_POST['detail_compte']);

    if (!empty($nom_tiers) && !empty($numero_compte)) {
        $query = "INSERT INTO tiers (nom_tiers, numero_compte, detail_compte) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->execute([$nom_tiers, $numero_compte, $detail_compte]);
        $message = "Nouveau tiers créé avec succès.";
    } else {
        $message = "Veuillez remplir tous les champs requis.";
    }
}

// Récupération des tiers existants
$tiers = $conn->query("SELECT * FROM tiers")->fetchAll(PDO::FETCH_ASSOC);

// Liste des numéros de compte prédéfinis
$account_list = [
    "455100", "605000", "606100", "606300", "606400", "613200", "613520", "615200", "616000",
    "616800", "618300", "618500", "621000", "622600", "622700", "622800", "623000", "623400",
    "623600", "623610", "623620", "623800", "625100", "625112", "625113", "625600", "625700",
    "626100", "626112", "626200", "627000", "628100", "631000", "641000", "645100", "645200",
    "645300", "645330", "647500", "648200", "648500", "651000", "681100", "706000", "758000", 
    "740000"
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <title>Gestion des Comptes et Tiers</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="icon" href="Photo & image/cropped-cropped-2019-20-Logo_DBS_Carre - Copie.png" type="image/png"> <!-- Ajout du favicon -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .btn-red {
            background-color: #fa193b;
            color: white;
        }
        .btn-red:hover {
            background-color: #e01e31;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="text-start mb-3">
            <a href="index.php" class="btn btn-red">Retour à l'accueil</a>
        </div>

        <h2 class="text-center">Gestion des Comptes et Tiers</h2>

        <?php if (isset($message)): ?>
            <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <h3>Créer un nouveau tiers</h3>
        <form method="POST" class="row g-3">
            <input type="hidden" name="action" value="add_tier">
            <div class="col-md-4">
                <input type="text" class="form-control" name="nom_tiers" placeholder="Nom du Tiers" required>
            </div>
            <div class="col-md-4">
                <select class="form-select" name="numero_compte" required>
                    <option value="">Sélectionnez un numéro de compte</option>
                    <?php foreach ($account_list as $account): ?>
                        <option value="<?= $account ?>"><?= $account ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <input type="text" class="form-control" name="detail_compte" placeholder="Détail du Compte (optionnel)">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-red w-100">Créer le Tiers</button>
            </div>
        </form>

        <h3 class="mt-5">Liste des Tiers</h3>
        <table class="table table-striped mt-3">
            <thead>
                <tr>
                    <th>Nom du Tiers</th>
                    <th>Numéro de Compte</th>
                    <th>Détail</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tiers as $tier): ?>
                    <tr>
                        <td><?= htmlspecialchars($tier['nom_tiers']) ?></td>
                        <td><?= htmlspecialchars($tier['numero_compte']) ?></td>
                        <td><?= htmlspecialchars($tier['detail_compte'] ?? 'Aucun') ?></td>
                        <td>
                            <button type="button" class="btn btn-red btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModal" 
                                data-tier-id="<?= $tier['id'] ?>" 
                                data-tier-name="<?= htmlspecialchars($tier['nom_tiers']) ?>">
                                Supprimer
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Modal de confirmation -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Confirmation de suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <p>Êtes-vous sûr de vouloir supprimer le tiers suivant ?</p>
                    <p><strong id="tierName"></strong></p>
                </div>
                <div class="modal-footer">
                    <form method="POST">
                        <input type="hidden" name="action" value="confirm_delete_tier">
                        <input type="hidden" name="tier_id" id="modalTierId">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-red">Confirmer</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        var deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var tierId = button.getAttribute('data-tier-id');
            var tierName = button.getAttribute('data-tier-name');
            
            var modalTierId = document.getElementById('modalTierId');
            var modalTierName = document.getElementById('tierName');

            modalTierId.value = tierId;
            modalTierName.textContent = tierName;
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
