<?php
// Version avec validation reCAPTCHA

// Headers pour éviter les problèmes d'encodage
header('Content-Type: text/html; charset=UTF-8');

try {
    // Vérifier que la requête est en POST
    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        throw new Exception("Méthode non autorisée");
    }

    // Configuration - CHANGEZ CET EMAIL ET LA CLÉ SECRÈTE
    $to_email = "antoine.chosson@gmail.com"; // Remplacez par votre email
    $recaptcha_secret_key = "6LducBcqAAAAAJ-Lz5K3Q-psYin79lL370UNHiAB"; // Remplacez par votre clé secrète reCAPTCHA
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
    $recaptcha_response = isset($_POST['g-recaptcha-response']) ? $_POST['g-recaptcha-response'] : '';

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

    // Validation du reCAPTCHA
    if (empty($recaptcha_response)) {
        $errors[] = "Veuillez compléter le captcha";
    } else {
        // Vérifier le captcha avec l'API Google
        $verify_url = "https://www.google.com/recaptcha/api/siteverify";
        $verify_data = [
            'secret' => $recaptcha_secret_key,
            'response' => $recaptcha_response,
            'remoteip' => $_SERVER['REMOTE_ADDR']
        ];

        $verify_request = curl_init();
        curl_setopt($verify_request, CURLOPT_URL, $verify_url);
        curl_setopt($verify_request, CURLOPT_POST, true);
        curl_setopt($verify_request, CURLOPT_POSTFIELDS, http_build_query($verify_data));
        curl_setopt($verify_request, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($verify_request, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($verify_request, CURLOPT_TIMEOUT, 10);

        $verify_response = curl_exec($verify_request);

        if (curl_error($verify_request)) {
            $errors[] = "Erreur de vérification du captcha: " . curl_error($verify_request);
        } else {
            $verify_result = json_decode($verify_response, true);

            if (!$verify_result || !$verify_result['success']) {
                $errors[] = "Validation du captcha échouée";
                error_log("reCAPTCHA validation failed: " . json_encode($verify_result));
            }
        }

        curl_close($verify_request);
    }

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
User Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'N/A') . "
Captcha validé: Oui";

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

    // Paramètre supplémentaire pour éviter les problèmes avec certains serveurs
    $additional_parameters = '-f noreply@' . $_SERVER['HTTP_HOST'];

    // Tentative d'envoi de l'email
    $mail_sent = mail($to_email, $subject, $email_body, implode("\r\n", $headers), $additional_parameters);

    if ($mail_sent) {
        // Log de succès (optionnel)
        /*
        $log_entry = date('Y-m-d H:i:s') . " - Message envoyé de $email ($name) - Sujet: $topic_display - Captcha OK\n";
        @file_put_contents('logs/contact.log', $log_entry, FILE_APPEND | LOCK_EX);
        */

        // Message de succès que le JavaScript attend
        echo "Thank you for your message! Nous vous répondrons bientôt.";

    } else {
        throw new Exception("Échec de l'envoi de l'email");
    }

} catch (Exception $e) {
    // Log de l'erreur dans le fichier d'erreur du serveur
    error_log("Erreur envoi email contact vnton.xyz: " . $e->getMessage() . " - Data: " . json_encode($_POST ?? []));

    // Retourner une erreur HTTP appropriée
    if (!headers_sent()) {
        http_response_code(500);
    }

    echo "Erreur lors de l'envoi du message: " . $e->getMessage();
}
?>
