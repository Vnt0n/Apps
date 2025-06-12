<?php
// Configuration - Remplacez par vos vraies informations
$to_email = "antoine.chosson@gmail.com"; // Votre adresse email
$from_name = "Contact Vnt0n Website";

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

// Préparer l'email
$subject = "Contact Vnt0n - " . $topic_display;

$email_body = "
Nouveau message depuis le site Vnt0n

Nom: $name
Email: $email
Sujet: $topic_display

Message:
$message

---
Envoyé depuis le formulaire de contact du site Vnt0n
Date: " . date('Y-m-d H:i:s') . "
IP: " . $_SERVER['REMOTE_ADDR'] . "
";

// Headers pour l'email
$headers = [
    'From: ' . $from_name . ' <noreply@' . $_SERVER['HTTP_HOST'] . '>',
    'Reply-To: ' . $email,
    'X-Mailer: PHP/' . phpversion(),
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8'
];

// Tentative d'envoi de l'email
try {
    $mail_sent = mail($to_email, $subject, $email_body, implode("\r\n", $headers));

    if ($mail_sent) {
        // Message de succès que le JavaScript attend
        echo "Thank you for your message! Nous vous répondrons bientôt.";

        // Log optionnel pour le debug (créer le dossier logs/ si nécessaire)
        /*
        $log_entry = date('Y-m-d H:i:s') . " - Message envoyé de $email ($name) - Sujet: $topic_display\n";
        file_put_contents('logs/contact.log', $log_entry, FILE_APPEND | LOCK_EX);
        */

    } else {
        throw new Exception("Échec de l'envoi de l'email");
    }

} catch (Exception $e) {
    http_response_code(500);
    echo "Erreur lors de l'envoi du message: " . $e->getMessage();

    // Log de l'erreur
    error_log("Erreur envoi email contact: " . $e->getMessage() . " - Data: " . json_encode($_POST));
}
?>
