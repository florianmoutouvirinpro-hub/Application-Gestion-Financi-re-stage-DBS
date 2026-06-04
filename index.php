<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bienvenue sur l'Application de Comptabilité</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" href="Photo & image/cropped-cropped-2019-20-Logo_DBS_Carre - Copie.png" type="image/png"> <!-- Ajout du favicon -->
    <style>
        body {
            background-color: #fa193b;
            font-family: 'Roboto', Arial, sans-serif;
            color: #fff;
            margin-bottom: 60px;
        }
        .container {
            max-width: 800px;
            margin: 30px auto;
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
        }
        h1 {
            font-size: 2.5rem;
            color: #fa193b;
            text-align: center;
            margin-bottom: 20px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .btn-custom {
            background-color: #fff;
            color: #fa193b;
            border-radius: 50px;
            text-transform: uppercase;
            padding: 10px 20px;
            font-size: 1.1rem;
            border: 2px solid #fff;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease-in-out;
            margin: 10px 0;
        }
        .btn-custom:hover {
            background-color: #fa193b;
            color: #fff;
        }
        video {
            width: 100%;
            height: auto;
            max-height: 300px;
            border-radius: 15px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            margin-top: 30px;
        }
        footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 20px;
            background-color: #fff;
            color: #fa193b;
            font-size: 12px;
            font-style: italic;
            border-top: 1px solid #ddd;
            position: fixed;
            bottom: 0;
            width: 100%;
            box-shadow: 0 -2px 5px rgba(0, 0, 0, 0.1);
            z-index: 1000;
        }
        footer img.logo {
            width: 40px;
            height: auto;
            margin-right: 10px;
        }
        footer span {
            flex-grow: 1;
            text-align: center;
        }
        @media (max-width: 576px) {
            h1 {
                font-size: 2rem;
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
    </style>
</head>
<body>

    <div class="container">
        <h1>Bienvenue dans l'Application de Comptabilité</h1>

        <div class="text-center">
            <a href="upload.php" class="btn btn-custom">Importer un fichier CSV / & connecter les comptes à l'opération</a><br>
            <a href="analyse.php" class="btn btn-custom">Analyser les Opérations</a><br>
            <a href="comptes.php" class="btn btn-custom">Gérer les tiers & comptes</a><br>
            <a href="logout.php" class="btn btn-custom">Déconnexion</a><br>
        </div>

        <video autoplay loop muted>
            <source src="Photo & image/vidéo noel dbs.mp4" type="video/mp4">
            Votre navigateur ne supporte pas la vidéo.
        </video>
    </div>

    <footer>
        <a href="https://ecampus.dbs.school/">
            <img src="Photo & image/cropped-cropped-2019-20-Logo_DBS_Carre - Copie.png" alt="Logo du site" class="logo">
        </a>
        <span>&copy; 2024 Application de Comptabilité - Tous droits réservés</span>
    </footer>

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
