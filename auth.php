<?php
session_start();

// Vérifier si l'utilisateur est authentifié
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
?>
