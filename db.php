<?php
$host = 'w00r8.myd.infomaniak.com'; // Adresse du serveur
$dbname = 'w00r8_analysefi';        // Nom de la base de données
$username = 'w00r8_florian';        // Nom d'utilisateur de la base
$password = 'DBSmdp30!';            // Mot de passe de la base

// Connexion à la base de données avec PDO
try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); // Gestion des erreurs
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>
