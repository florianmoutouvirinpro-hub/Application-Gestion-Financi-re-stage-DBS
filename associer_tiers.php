<?php
include 'db.php'; // Connexion à la base de données

if (isset($_POST['operation_id']) && isset($_POST['tiers_id'])) {
    $operation_id = $_POST['operation_id'];
    $tiers_id = $_POST['tiers_id'];

    // Mettre à jour l'opération avec le tiers sélectionné
    $stmt = $conn->prepare("UPDATE operations SET tiers_id = ? WHERE id = ?");
    $stmt->execute([$tiers_id, $operation_id]);

    echo "L'opération a été associée avec succès.";
} else {
    echo "Erreur : opération ou tiers manquants.";
}
?>
