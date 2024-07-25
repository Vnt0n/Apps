<?php

require_once 'autoload.php';

// Définir des constantes pour les valeurs réutilisables
define('RECIPIENT_EMAIL', 'contact@vnton.xyz');
define('SENDER_EMAIL', 'contact@vnton.xyz');
define('RECAPTCHA_SECRET_KEY', '6LducBcqAAAAAJ-Lz5K3Q-psYin79lL370UNHiAB');
define('EXPECTED_HOSTNAME', 'vnton.xyz');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Récupérer les données du formulaire
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS);
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $topic = filter_input(INPUT_POST, 'topic', FILTER_SANITIZE_SPECIAL_CHARS); // Nouveau champ
    $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_SPECIAL_CHARS);

    // Vérifier que toutes les données nécessaires sont présentes
    if ($name && $email && $message && $topic && $topic !== '-') {

        // Vérifier le reCAPTCHA
        if (verifyRecaptcha($_POST['g-recaptcha-response'], $_SERVER['REMOTE_ADDR'])) {

            // Mettre à jour le sujet de l'email pour inclure le champ "It's about..."
            $subject = "Nouveau message du formulaire de contact - $topic";

            // Construire le corps de l'email
            $email_body = "Nom: $name\n";
            $email_body .= "Email: $email\n";
            $email_body .= "Message:\n$message\n";

            // Construire les en-têtes de l'email
            $headers = "From: " . SENDER_EMAIL . "\r\n";
            $headers .= "Reply-To: $email\r\n";

            // Envoyer l'email
            if (mail(RECIPIENT_EMAIL, $subject, $email_body, $headers)) {
                echo "Thank you for your message!";
            } else {
                echo "Something went wrong. Try again.";
            }
        } else {
            echo "reCAPTCHA error.";
        }
    } else {
        echo "Invalid form data.";
    }
} else {
    echo "Error";
}

/**
 * Vérifie le reCAPTCHA.
 *
 * @param string $gRecaptchaResponse La réponse du reCAPTCHA.
 * @param string $remoteIp L'adresse IP distante.
 * @return bool True si le reCAPTCHA est vérifié, sinon False.
 */
function verifyRecaptcha($gRecaptchaResponse, $remoteIp) {
    $recaptcha = new \ReCaptcha\ReCaptcha(RECAPTCHA_SECRET_KEY);
    $resp = $recaptcha->setExpectedHostname(EXPECTED_HOSTNAME)
                      ->verify($gRecaptchaResponse, $remoteIp);
    return $resp->isSuccess();
}
?>
