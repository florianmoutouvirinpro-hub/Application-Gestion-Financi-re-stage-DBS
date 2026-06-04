<?php
session_start();
include 'db.php';

if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    
    // Enregistrer la déconnexion dans l'historique des activités
    $stmt = $conn->prepare("INSERT INTO activity_log (user_id, action, timestamp) VALUES (:user_id, 'logout_due_to_inactivity', NOW())");
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();
}

// Supprimer toutes les variables de session et détruire la session
session_unset();
session_destroy();

// Rediriger vers la page de connexion
header("Location: login.php");
exit;
?>
