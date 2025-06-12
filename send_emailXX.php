<?php
require_once 'PHPMailer/src/Exception.php';
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// =================================
// CONFIGURATION - À PERSONNALISER
// =================================

// Votre email de réception
$to_email = "antoine.chosson@gmail.com";
$to_name = "Vnt0n";

// Configuration SMTP - Exemple avec Gmail
$smtp_host = "smtp.gmail.com";
$smtp_port = 587;
$smtp_username = "votre-email-gmail@gmail.com"; // Votre email Gmail
$smtp_password = "votre-mot-de-passe-app"; // Mot de passe d'application Gmail
$smtp_secure = PHPMailer::ENCRYPTION_STARTTLS;

// Ou exemple avec un autre provider (OVH, Office365, etc.)
/*
$smtp_host = "ssl0.ovh.net"; // Pour OVH
$smtp_port = 587;
$smtp_username = "contact@votre-domaine.com";
$smtp_password = "votre-mot-de-passe";
$smtp_secure = PHPMailer::ENCRYPTION_STARTTLS;
*/

// =================================
// TRAITEMENT DU FORMULAIRE
// =================================

// Headers pour éviter les problèmes d'encodage
header('Content-Type: text/html; charset=UTF-8');

// Vérifier que la requête est en POST
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    http_response_code(405);
    die("Méthode non autorisée");
}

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

// Si il y a des erreurs, les retourner
if (!empty($errors)) {
    http_response_code(400);
    echo "Erreurs de validation: " . implode(", ", $errors);
    exit;
}

// Mapper les topics pour un affichage plus lisible
$topic_labels = [
    'simple-dart-club' => 'Simple Dart Club',
    'simple-sleep-control' => 'Simple Sleep Control',
    'piksy' => 'Piksy',
    'other' => 'Autre'
];

$topic_display = isset($topic_labels[$topic]) ? $topic_labels[$topic] : $topic;

// =================================
// ENVOI DE L'EMAIL AVEC PHPMAILER
// =================================

try {
    // Créer une instance PHPMailer
    $mail = new PHPMailer(true);

    // Configuration SMTP
    $mail->isSMTP();
    $mail->Host = $smtp_host;
    $mail->SMTPAuth = true;
    $mail->Username = $smtp_username;
    $mail->Password = $smtp_password;
    $mail->SMTPSecure = $smtp_secure;
    $mail->Port = $smtp_port;

    // Configuration de l'encodage
    $mail->CharSet = 'UTF-8';

    // Pour le debug (à désactiver en production)
    // $mail->SMTPDebug = SMTP::DEBUG_SERVER;

    // Destinataires
    $mail->setFrom($smtp_username, 'Contact Vnt0n Website');
    $mail->addAddress($to_email, $to_name);
    $mail->addReplyTo($email, $name);

    // Contenu de l'email
    $mail->isHTML(false); // Email en texte brut
    $mail->Subject = "Contact Vnt0n - " . $topic_display;

    $email_body = "Nouveau message depuis le site Vnt0n

Nom: $name
Email: $email
Sujet: $topic_display

Message:
$message

---
Informations techniques:
Date: " . date('Y-m-d H:i:s') . "
IP: " . $_SERVER['REMOTE_ADDR'] . "
User Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'N/A');

    $mail->Body = $email_body;

    // Envoi de l'email
    $mail->send();

    // Message de succès que le JavaScript attend
    echo "Thank you for your message! Nous vous répondrons bientôt.";

    // Log optionnel pour le suivi (créer le dossier logs/ si nécessaire)
    /*
    $log_entry = date('Y-m-d H:i:s') . " - Message envoyé de $email ($name) - Sujet: $topic_display\n";
    file_put_contents('logs/contact.log', $log_entry, FILE_APPEND | LOCK_EX);
    */

} catch (Exception $e) {
    http_response_code(500);
    echo "Erreur lors de l'envoi du message. Veuillez réessayer plus tard.";

    // Log de l'erreur détaillée (pour le développeur)
    error_log("Erreur PHPMailer: " . $mail->ErrorInfo . " - Exception: " . $e->getMessage());
}
?>
