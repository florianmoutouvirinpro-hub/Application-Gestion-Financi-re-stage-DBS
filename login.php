<?php
session_start();
include 'db.php';  // Assurez-vous que ce fichier contient la connexion à la base de données

$error = '';  // Variable d'erreur à afficher

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sécuriser l'entrée de l'utilisateur
    $username = htmlspecialchars(trim($_POST['username']));
    $password = htmlspecialchars(trim($_POST['password']));

    // Vérification si les champs sont vides
    if (empty($username) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";
    } else {
        // Récupérer l'utilisateur depuis la base de données
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = :username");
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Vérifier si l'utilisateur existe et si le mot de passe est correct
        if ($user && password_verify($password, $user['password'])) {
            // Connexion réussie, créer la session
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_id'] = $user['id'];

            // Rediriger vers la page d'accueil après connexion réussie
            header('Location: index.php');
            exit;
        } else {
            // En cas d'erreur d'authentification
            $error = "Nom d'utilisateur ou mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VEUILLEZ VOUS CONNECTER</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" href="Photo & image/cropped-cropped-2019-20-Logo_DBS_Carre - Copie.png" type="image/png"> <!-- Ajout du favicon -->
    <style>
        body {
            background-color: #f8f9fa;
            min-height: 100vh;  /* Pour que le footer soit visible même si le contenu est court */
            position: relative;
        }
        .header {
            text-align: center;
            margin-top: 20px;
        }
        .header img {
            width: 150px;
            height: auto;
            margin-bottom: 20px;
        }
        .container {
            max-width: 400px;
            margin-top: 50px;
        }
        .logo {
            display: block;
            margin: 0 auto;
            width: 100px;
            height: auto;
        }
        h2 {
            text-align: center;
            margin-top: 20px;
        }
        .form-control {
            border-radius: 50px;
        }
        .btn-custom {
            background-color: #fa193b;
            color: white;
            border-radius: 50px;
        }
        .btn-custom:hover {
            background-color: #d61b28;
            color: white;
        }
        .form-group {
            position: relative;
        }
        footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 20px;
            background-color: #fff; /* Fond blanc */
            color: #fa193b; /* Texte rouge */
            font-size: 12px;
            font-style: italic;
            border-top: 1px solid #ddd;
            position: fixed;
            bottom: 0;
            width: 100%;
            box-shadow: 0 -2px 5px rgba(0, 0, 0, 0.1); /* Ombre subtile pour le footer */
            z-index: 1000;
        }
        footer img.logo {
            width: 40px; /* Réduit la taille pour une meilleure harmonie */
            height: auto;
            margin-right: 10px;
        }
        footer span {
            flex-grow: 1;
            text-align: center;
        }
        @media (max-width: 576px) {
            h2 {
                font-size: 1.5rem;
            }
            .btn-custom {
                font-size: 1rem;
            }
            footer {
                flex-wrap: wrap;
                text-align: center;
            }
            footer img.logo {
                margin: 0 auto 10px;
            }
            footer span {
                text-align: center;
                flex-grow: unset;
                width: 100%;
            }
        }
        video {
            width: 100%; /* Utilisation de toute la largeur disponible */
            max-width: 400px; /* Limite la largeur de la vidéo */
            height: auto; /* Ajuste la hauteur proportionnellement */
            margin-top: 20px;
            border-radius: 10px;
        }
    </style>
</head>
<body>

    <!-- Ajout de l'image en haut de la page -->
    <div class="header">
        <!-- Logo cliquable -->
        <a href="https://dbs.school/">
            <img src="Photo & image/cropped-cropped-2019-20-Logo_DBS_Carre - Copie.png" alt="Logo du site">
        </a>
    </div>

    <div class="container">
        <h2>VEUILLEZ VOUS CONNECTER</h2>

        <!-- Affichage des erreurs -->
        <?php if (isset($error) && $error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <!-- Formulaire de connexion -->
        <form method="POST">
            <!-- Nom d'utilisateur -->
            <div class="mb-3">
                <label for="username" class="form-label">Nom d'utilisateur</label>
                <input type="text" name="username" id="username" class="form-control" required>
            </div>

            <!-- Mot de passe -->
            <div class="mb-3 form-group">
                <label for="password" class="form-label">Mot de passe</label>
                <input type="password" name="password" id="password" class="form-control" required>
                <!-- Bouton pour afficher/masquer le mot de passe -->
                <button type="button" id="toggle-password" class="btn btn-outline-secondary w-100 mt-2">Afficher/Masquer</button>
            </div>

            <button type="submit" class="btn btn-custom w-100">Se connecter</button>
        </form>

        <!-- Vidéo cliquable -->
        <a href="https://www.youtube.com/@DBSofficiel">
            <video autoplay loop muted>
                <source src="Photo & image/business School.mp4" type="video/mp4">
                Votre navigateur ne supporte pas la vidéo.
            </video>
        </a>
    </div>

    <footer>
        <a href="https://dbs.school/">
            <img src="Photo & image/cropped-cropped-2019-20-Logo_DBS_Carre - Copie.png" alt="Logo du site" class="logo">
        </a>
        <span>&copy; 2024 Application de Comptabilité - Tous droits réservés</span>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Script pour afficher/masquer le mot de passe
        const togglePasswordButton = document.getElementById('toggle-password');
        const passwordField = document.getElementById('password');
        
        togglePasswordButton.addEventListener('click', function () {
            // Alterner le type du champ de mot de passe
            const type = passwordField.type === 'password' ? 'text' : 'password';
            passwordField.type = type;
        });
    </script>
</body>
</html>
