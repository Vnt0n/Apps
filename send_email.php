<?php
// Version debug avec affichage des erreurs

// ACTIVER L'AFFICHAGE DES ERREURS POUR DEBUG
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Headers pour éviter les problèmes d'encodage
header('Content-Type: text/html; charset=UTF-8');

echo "<!-- Debug: Script démarré -->\n";

try {
    echo "<!-- Debug: Début du try -->\n";

    // Vérifier que la requête est en POST
    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        echo "<!-- Debug: Pas de POST -->\n";
        throw new Exception("Méthode non autorisée: " . $_SERVER["REQUEST_METHOD"]);
    }

    echo "<!-- Debug: POST détecté -->\n";

    // Configuration - CHANGEZ CET EMAIL PAR LE VÔTRE
    $to_email = "antoine.chosson@gmail.com"; // Remplacez par votre email
    $from_name = "Contact Vnt0n Website";

    echo "<!-- Debug: Configuration OK -->\n";

    // Fonction pour nettoyer les données d'entrée
    function clean_input($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        return $data;
    }

    echo "<!-- Debug: Fonction clean_input définie -->\n";

    // Récupérer et valider les données du formulaire
    $name = isset($_POST['name']) ? clean_input($_POST['name']) : '';
    $email = isset($_POST['email']) ? clean_input($_POST['email']) : '';
    $topic = isset($_POST['topic']) ? clean_input($_POST['topic']) : '';
    $message = isset($_POST['message']) ? clean_input($_POST['message']) : '';

    echo "<!-- Debug: Données récupérées - name: $name, email: $email, topic: $topic -->\n";

    // Validation des champs requis
    $errors = [];

    if (empty($name)) {
        $errors[] = "Le nom est requis";
    }

    if (empty($email)) {
        $errors[] = "L'email est requis";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format d'email invalide";
    }

    if (empty($topic)) {
        $errors[] = "Le sujet est requis";
    }

    if (empty($message)) {
        $errors[] = "Le message est requis";
    }

    // Protection anti-spam basique
    if (strlen($message) > 5000) {
        $errors[] = "Message trop long";
    }

    echo "<!-- Debug: Validation terminée - erreurs: " . count($errors) . " -->\n";

    // Si il y a des erreurs, les retourner
    if (!empty($errors)) {
        http_response_code(400);
        throw new Exception("Erreurs de validation: " . implode(", ", $errors));
    }

    // Mapper les topics pour un affichage plus lisible
    $topic_labels = [
        'simple-dart-club' => 'Simple Dart Club',
        'simple-sleep-control' => 'Simple Sleep Control',
        'piksy' => 'Piksy',
        'other' => 'Autre'
    ];

    $topic_display = isset($topic_labels[$topic]) ? $topic_labels[$topic] : $topic;

    echo "<!-- Debug: Topic mappé: $topic_display -->\n";

    // Préparer l'email
    $subject = "Contact Vnt0n - " . $topic_display;

    $email_body = "Nouveau message depuis le site Vnt0n

Nom: $name
Email: $email
Sujet: $topic_display

Message:
$message

---
Informations techniques:
Envoyé depuis: " . $_SERVER['HTTP_HOST'] . "
Date: " . date('Y-m-d H:i:s') . " (UTC)
IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'N/A') . "
User Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'N/A');

    echo "<!-- Debug: Email body préparé -->\n";

    // Headers pour l'email (améliorés pour éviter les spams)
    $headers = [
        'From: ' . $from_name . ' <noreply@' . $_SERVER['HTTP_HOST'] . '>',
        'Reply-To: ' . $name . ' <' . $email . '>',
        'X-Mailer: PHP/' . phpversion(),
        'X-Priority: 3',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit'
    ];

    echo "<!-- Debug: Headers préparés -->\n";

    // Paramètre supplémentaire pour éviter les problèmes avec certains serveurs
    $additional_parameters = '-f noreply@' . $_SERVER['HTTP_HOST'];

    echo "<!-- Debug: Avant appel mail() -->\n";

    // Tentative d'envoi de l'email
    $mail_sent = mail($to_email, $subject, $email_body, implode("\r\n", $headers), $additional_parameters);

    echo "<!-- Debug: Après appel mail() - résultat: " . ($mail_sent ? 'true' : 'false') . " -->\n";

    if ($mail_sent) {
        echo "<!-- Debug: Mail envoyé avec succès -->\n";

        // Message de succès que le JavaScript attend
        echo "Thank you for your message! Nous vous répondrons bientôt.";

    } else {
        echo "<!-- Debug: Échec mail() -->\n";
        throw new Exception("Échec de l'envoi de l'email");
    }

} catch (Exception $e) {
    echo "<!-- Debug: Exception capturée: " . $e->getMessage() . " -->\n";

    // Log de l'erreur dans le fichier d'erreur du serveur
    error_log("Erreur envoi email contact vnton.xyz: " . $e->getMessage() . " - Data: " . json_encode($_POST ?? []));

    // Retourner une erreur HTTP appropriée
    if (!headers_sent()) {
        http_response_code(500);
    }

    echo "Erreur lors de l'envoi du message: " . $e->getMessage();
}

echo "<!-- Debug: Fin du script -->\n";
?>
