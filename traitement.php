<?php
// =========================================================================
// ÉTAPE 0 : PRÉPARATION ET LISTES AUTORISÉES (Centralisation)
// =========================================================================

// Refus d'accès direct ou via GET
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Méthode non autorisée
    die("Erreur : Ce script doit être accédé via un formulaire POST.");
}

// Tableau pour stocker les messages d'erreur
$erreurs = []; 

// Listes de valeurs autorisées (pour la validation)
$villes_autorisees = ['Paris', 'Lyon', 'Marseille', 'Toulouse'];
$sexes_autorises = ['H', 'F'];
$loisirs_autorises = ['Sport', 'Lecture', 'Voyage', 'Musique'];

// Tableau pour stocker les données nettoyées et validées
$data_validee = []; 

// =========================================================================
// ÉTAPE 1 : SÉCURITÉ & RÉCUPÉRATION (Filtrage et Normalisation)
// =========================================================================

// Fonction simplifiée pour récupérer et nettoyer
function recuperer_et_nettoyer($champ, $filtre = FILTER_SANITIZE_FULL_SPECIAL_CHARS) {
    // Utilisation de filter_input pour récupérer et nettoyer en une seule étape
    $valeur = filter_input(INPUT_POST, $champ, $filtre);
    // Normalisation : suppression des espaces inutiles en début et fin
    return is_string($valeur) ? trim($valeur) : $valeur;
}

// Nom
$data_validee['nom'] = recuperer_et_nettoyer('nom');

// Email (utilisation d'un filtre spécifique pour l'email)
$data_validee['email'] = recuperer_et_nettoyer('email', FILTER_SANITIZE_EMAIL);

// Mot de passe (on le récupère, mais la validation n'inclut pas le nettoyage du contenu)
$data_validee['mdp'] = recuperer_et_nettoyer('mdp');

// Sexe
$data_validee['sexe'] = recuperer_et_nettoyer('sexe');

// Ville
$data_validee['ville'] = recuperer_et_nettoyer('ville');

// Loisirs (récupération d'un tableau, nécessite une vérification manuelle)
$loisirs_post = $_POST['loisirs'] ?? []; // Récupère le tableau des loisirs
$data_validee['loisirs'] = [];
if (is_array($loisirs_post)) {
    foreach ($loisirs_post as $loisir) {
        // Nettoyage de chaque élément du tableau
        $loisir_nettoye = trim(htmlspecialchars($loisir)); 
        $data_validee['loisirs'][] = $loisir_nettoye;
    }
}

// Animaux de compagnie (case à cocher : 'oui' si coché, null sinon)
$data_validee['animaux'] = recuperer_et_nettoyer('animaux');


// =========================================================================
// ÉTAPE 2 : VALIDATIONS
// =========================================================================

// 1. Validation du NOM (min/max length)
if (empty($data_validee['nom'])) {
    $erreurs['nom'] = "Le nom est obligatoire.";
} elseif (strlen($data_validee['nom']) < 2 || strlen($data_validee['nom']) > 50) {
    $erreurs['nom'] = "Le nom doit contenir entre 2 et 50 caractères.";
}

// 2. Validation de l'EMAIL (format)
if (!filter_var($data_validee['email'], FILTER_VALIDATE_EMAIL)) {
    $erreurs['email'] = "Le format de l'adresse email n'est pas valide.";
}

// 3. Validation du MOT DE PASSE (longueur)
if (strlen($data_validee['mdp']) < 8) {
    $erreurs['mdp'] = "Le mot de passe doit contenir au moins 8 caractères.";
}

// 4. Validation du SEXE (liste autorisée)
if (!in_array($data_validee['sexe'], $sexes_autorises)) {
    $erreurs['sexe'] = "Le sexe sélectionné est invalide.";
}

// 5. Validation de la VILLE (liste autorisée)
if (!in_array($data_validee['ville'], $villes_autorisees)) {
    $erreurs['ville'] = "La ville sélectionnée est invalide ou non répertoriée.";
}

// 6. Validation des LOISIRS (vérifier que chaque loisir soumis est autorisé)
foreach ($data_validee['loisirs'] as $loisir) {
    if (!in_array($loisir, $loisirs_autorises)) {
        $erreurs['loisirs'] = "Un ou plusieurs loisirs sélectionnés sont invalides.";
        break; 
    }
}

// =========================================================================
// ÉTAPE 3 : GESTION DES ERREURS
// =========================================================================
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Traitement du Formulaire</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .recap { border: 1px solid #ccc; padding: 15px; background-color: #f9f9f9; }
        .erreur { color: red; border: 1px solid red; padding: 10px; margin-bottom: 20px; }
        .resultat { border: 2px solid green; padding: 15px; margin-top: 20px; }
    </style>
</head>
<body>
    <?php if (!empty($erreurs)): ?>
        
        <div class="erreur">
            <h2>❌ Erreur de Validation</h2>
            <p>Le formulaire contient des erreurs. Veuillez corriger les champs suivants :</p>
            <ul>
                <?php foreach ($erreurs as $champ => $message): ?>
                    <li>**<?php echo htmlspecialchars(ucfirst($champ)); ?>** : <?php echo htmlspecialchars($message); ?></li>
                <?php endforeach; ?>
            </ul>
            <p><a href="index.html">Retourner au formulaire</a></p>
        </div>

    <?php else: ?>
        
        <h2>✅ Données Validées avec Succès !</h2>

        <div class="recap">
            <h3>Récapitulatif de votre profil :</h3>
            <ul>
                <li>**Nom** : <?php echo htmlspecialchars($data_validee['nom']); ?></li>
                <li>**Email** : <?php echo htmlspecialchars($data_validee['email']); ?></li>
                <li>**Sexe** : <?php echo htmlspecialchars($data_validee['sexe']); ?></li>
                <li>**Ville** : <?php echo htmlspecialchars($data_validee['ville']); ?></li>
                <li>**Loisirs** : <?php echo empty($data_validee['loisirs']) ? 'Aucun' : htmlspecialchars(implode(', ', $data_validee['loisirs'])); ?></li>
                <li>**Animaux de compagnie** : <?php echo $data_validee['animaux'] === 'oui' ? 'Oui' : 'Non'; ?></li>
            </ul>
        </div>
        
        <?php
        // Liste de profils simulés (côté serveur)
        $profils_serveur = [
            ['nom' => 'Alice', 'sexe' => 'F', 'ville' => 'Paris', 'loisirs' => ['Lecture', 'Musique']],
            ['nom' => 'Bob', 'sexe' => 'H', 'ville' => 'Lyon', 'loisirs' => ['Sport', 'Voyage']],
            ['nom' => 'Charlie', 'sexe' => 'H', 'ville' => 'Paris', 'loisirs' => ['Lecture', 'Voyage']],
            ['nom' => 'Diana', 'sexe' => 'F', 'ville' => 'Toulouse', 'loisirs' => ['Musique']],
        ];

        $resultats_recherche = [];
        $critere_ville = $data_validee['ville'];
        
        // Simuler une recherche basée sur la ville soumise
        foreach ($profils_serveur as $profil) {
            if ($profil['ville'] === $critere_ville) {
                $resultats_recherche[] = $profil;
            }
        }
        ?>

        <div class="resultat">
            <h3>🔎 Résultats de la recherche (Filtre par Ville)</h3>
            <p>Recherche de profils résidant à **<?php echo htmlspecialchars($critere_ville); ?>**.</p>
            
            <?php if (!empty($resultats_recherche)): ?>
                <ul>
                    <?php foreach ($resultats_recherche as $profil): ?>
                        <li>
                            **<?php echo htmlspecialchars($profil['nom']); ?>** (<?php echo htmlspecialchars($profil['sexe']); ?>)
                            - Loisirs : <?php echo htmlspecialchars(implode(', ', $profil['loisirs'])); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>Aucun profil correspondant à ce critère n'a été trouvé.</p>
            <?php endif; ?>
        </div>

    <?php endif; ?>
</body>
</html>