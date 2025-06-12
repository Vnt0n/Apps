<?php
// Version simplifiée sans PHPMailer pour debug

// Activer l'affichage des erreurs pour debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Headers pour éviter les problèmes d'encodage
header('Content-Type: text/html; charset=UTF-8');

// Log de début
error_log("send_email.php: Script démarré");

try {
    // Vérifier que la requête est en POST
    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        throw new Exception("Méthode non autorisée");
    }

    // Configuration - CHANGEZ CET EMAIL
    $to_email = "antoine.chosson@gmail.com"; // Votre email
    $from_name = "Contact Vnt0n Website";

    // Fonction pour nettoyer les données d'entrée
    function clean_input($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        return $data;
    }

    // Récupérer et valider les données du formulaire
    $name = isset($_POST['name']) ? clean_input($_POST['name']) : '';
    $email = isset($_POST['email']) ? clean_input($_POST['email']) : '';
    $topic = isset($_POST['topic']) ? clean_input($_POST['topic']) : '';
    $message = isset($_POST['message']) ? clean_input($_POST['message']) : '';

    error_log("Données reçues: name=$name, email=$email, topic=$topic");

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

    // Si il y a des erreurs, les retourner
    if (!empty($errors)) {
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

    // Préparer l'email
    $subject = "Contact Vnt0n - " . $topic_display;

    $email_body = "Nouveau message depuis le site Vnt0n

Nom: $name
Email: $email
Sujet: $topic_display

Message:
$message

---
Envoyé depuis le formulaire de contact du site Vnt0n
Date: " . date('Y-m-d H:i:s') . "
IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'N/A') . "
";

    // Headers pour l'email
    $headers = [
        'From: ' . $from_name . ' <noreply@' . $_SERVER['HTTP_HOST'] . '>',
        'Reply-To: ' . $email,
        'X-Mailer: PHP/' . phpversion(),
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8'
    ];

    error_log("Tentative d'envoi email à: $to_email");

    // Tentative d'envoi de l'email
    $mail_sent = mail($to_email, $subject, $email_body, implode("\r\n", $headers));
    
    if ($mail_sent) {
        error_log("Email envoyé avec succès");
        // Message de succès que le JavaScript attend
        echo "Thank you for your message! Nous vous répondrons bientôt.";
    } else {
        throw new Exception("Échec de l'envoi de l'email avec la fonction mail()");
    }
    
} catch (Exception $e) {
    error_log("Erreur dans send_email.php: " . $e->getMessage());
    http_response_code(500);
    echo "Erreur: " . $e->getMessage();
}
?>