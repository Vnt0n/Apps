<?php

require_once 'autoload.php';

if (isset($_POST['ok'])) {
    $recaptcha = new \ReCaptcha\ReCaptcha("6LducBcqAAAAAJ-Lz5K3Q-psYin79lL370UNHiAB");
    $gRecaptchaResponse = $_POST['g-recaptcha-response'];
    $resp = $recaptcha->setExpectedHostname('vnton.xyz')
                      ->verify($gRecaptchaResponse, $remoteIp);
    if ($resp->isSuccess()) {
        echo "Success";
    } else {
        $errors = $resp->getErrorCodes();
        var_dump($errors);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Configuration
    $recipient = 'Vnt0n@gmx.com'; // Remplacez par votre adresse email
    $subject = 'Nouveau message du formulaire de contact';

    // Filtrage des données POST
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS);
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_SPECIAL_CHARS);

    // Vérification des données
    if ($name && $email && $message) {
        // Construction du corps de l'email
        $email_body = "Nom: $name\n";
        $email_body .= "Email: $email\n";
        $email_body .= "Message:\n$message\n";

        // Envoi de l'email
        if (mail($recipient, $subject, $email_body, "From: $email")) {
            echo "Merci pour votre message";
        } else {
            echo "Erreur lors de l'envoi du message";
        }
    } else {
        echo "Données du formulaire invalides";
    }
} else {
    echo "Méthode de requête non autorisée";
}
?>
