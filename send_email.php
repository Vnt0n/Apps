<?php
// Version simplifiée sans autoload.php pour identifier le problème
ini_set('display_errors', 0); // Désactiver l'affichage des erreurs en production
error_reporting(E_ALL);

// Fonction de log personnalisée
function writeLog($message) {
    $log = date('Y-m-d H:i:s') . " - " . $message . "\n";
    file_put_contents('debug.log', $log, FILE_APPEND | LOCK_EX);
}

try {
    writeLog("Début du script send_email.php");

    // Vérifier la méthode HTTP
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        writeLog("Méthode HTTP non POST: " . $_SERVER['REQUEST_METHOD']);
        echo "Error";
        exit;
    }

    writeLog("Méthode POST confirmée");

    // Récupérer et valider les données
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $topic = isset($_POST['topic']) ? trim($_POST['topic']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';

    writeLog("Données reçues - Name: $name, Email: $email, Topic: $topic");

    // Validation simple
    if (empty($name) || empty($email) || empty($topic) || empty($message) || $topic === '-') {
        writeLog("Validation échouée - données manquantes");
        echo "Invalid form data.";
        exit;
    }

    // Validation email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        writeLog("Email invalide: $email");
        echo "Invalid email address.";
        exit;
    }

    writeLog("Validation réussie");

    // Préparer l'email
    $to = 'contact@vnton.xyz';
    $subject = "Nouveau message concernant $topic";

    $email_body = "Nom: $name\n";
    $email_body .= "Email: $email\n";
    $email_body .= "Sujet: $topic\n";
    $email_body .= "Message:\n$message\n";
    $email_body .= "\n---\n";
    $email_body .= "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . "\n";
    $email_body .= "Date: " . date('Y-m-d H:i:s') . "\n";

    // En-têtes basiques
    $headers = "From: contact@vnton.xyz\r\n";
    $headers .= "Reply-To: $email\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    writeLog("Tentative d'envoi email");

    // Tenter l'envoi
    if (function_exists('mail')) {
        $result = mail($to, $subject, $email_body, $headers);

        if ($result) {
            writeLog("Email envoyé avec succès");
            echo "Thank you for your message!";
        } else {
            writeLog("Échec mail() - pas d'erreur spécifique");
            echo "Something went wrong. Try again.";
        }
    } else {
        writeLog("Fonction mail() non disponible");
        echo "Mail function not available.";
    }

} catch (Exception $e) {
    writeLog("Exception capturée: " . $e->getMessage());
    echo "Something went wrong. Try again.";
} catch (Error $e) {
    writeLog("Erreur fatale: " . $e->getMessage());
    echo "Something went wrong. Try again.";
}

writeLog("Fin du script");
?>
