<?php

require_once 'autoload.php';

// Définir des constantes pour les valeurs réutilisables
define('RECIPIENT_EMAIL', 'contact@vnton.xyz');
define('SENDER_EMAIL', 'contact@vnton.xyz');
define('EXPECTED_HOSTNAME', 'vnton.xyz');

// Fonction pour logger les erreurs
function logError($message) {
    error_log(date('Y-m-d H:i:s') . " - Contact Form Error: " . $message . "\n", 3, "contact_errors.log");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Récupérer les données du formulaire
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS);
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $topic = filter_input(INPUT_POST, 'topic', FILTER_SANITIZE_SPECIAL_CHARS);
    $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_SPECIAL_CHARS);

    // Log pour debug
    logError("Tentative d'envoi - Name: $name, Email: $email, Topic: $topic");

    // Vérifier que toutes les données nécessaires sont présentes
    if ($name && $email && $message && $topic && $topic !== '-') {

        // Mettre à jour le sujet de l'email pour inclure le champ "It's about..."
        $subject = "=?UTF-8?B?" . base64_encode("Nouveau message concernant $topic") . "?=";

        // Construire le corps de l'email
        $email_body = "Nom: $name\n";
        $email_body .= "Email: $email\n";
        $email_body .= "Sujet: $topic\n";
        $email_body .= "Message:\n$message\n";
        $email_body .= "\n---\n";
        $email_body .= "IP: " . $_SERVER['REMOTE_ADDR'] . "\n";
        $email_body .= "User Agent: " . $_SERVER['HTTP_USER_AGENT'] . "\n";
        $email_body .= "Date: " . date('Y-m-d H:i:s') . "\n";

        // Construire les en-têtes de l'email avec plus d'informations
        $headers = array();
        $headers[] = "From: " . SENDER_EMAIL;
        $headers[] = "Reply-To: $email";
        $headers[] = "Return-Path: " . SENDER_EMAIL;
        $headers[] = "X-Mailer: PHP/" . phpversion();
        $headers[] = "MIME-Version: 1.0";
        $headers[] = "Content-Type: text/plain; charset=UTF-8";
        $headers[] = "Content-Transfer-Encoding: 8bit";
        $headers[] = "X-Priority: 3";
        $headers[] = "X-MSMail-Priority: Normal";

        $headers_string = implode("\r\n", $headers);

        // Tenter d'envoyer l'email
        $mail_sent = mail(RECIPIENT_EMAIL, $subject, $email_body, $headers_string);

        if ($mail_sent) {
            logError("Email envoyé avec succès à " . RECIPIENT_EMAIL);
            echo "Thank you for your message!";
        } else {
            logError("Échec de l'envoi d'email via mail()");

            // Tenter d'obtenir plus d'informations sur l'erreur
            $last_error = error_get_last();
            if ($last_error) {
                logError("Dernière erreur PHP: " . print_r($last_error, true));
            }

            echo "Something went wrong. Try again.";
        }

    } else {
        logError("Données de formulaire invalides - Name: $name, Email: $email, Topic: $topic, Message length: " . strlen($message));
        echo "Invalid form data.";
    }
} else {
    logError("Méthode HTTP non autorisée: " . $_SERVER['REQUEST_METHOD']);
    echo "Error";
}

// Test de la configuration mail (à supprimer une fois que ça marche)
if (isset($_GET['test_mail'])) {
    $test_result = mail('contact@vnton.xyz', 'Test Email', 'Ceci est un test', 'From: contact@vnton.xyz');
    echo $test_result ? "Test mail OK" : "Test mail FAILED";
    logError("Test mail result: " . ($test_result ? "SUCCESS" : "FAILED"));
}
?>
