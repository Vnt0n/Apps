<?php
session_start();

// Vérifier le jeton CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF token');
    }
}

// Générer un nouveau jeton CSRF pour chaque session
$csrf_token = bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validation des données
    function validate_input($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        return $data;
    }

    $name = validate_input($_POST['name']);
    $email = validate_input($_POST['email']);
    $message = validate_input($_POST['message']);
    $recaptcha_response = $_POST['recaptcha_response'];

    // Validation des champs
    if (empty($name) || empty($email) || empty($message) || empty($recaptcha_response)) {
        die("Tous les champs sont requis.");
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Adresse email invalide.");
    }

    // Vérification reCAPTCHA v3
    $recaptcha_secret = '6LdmQBcqAAAAAILEBgNpcPckSjbSTeqzV4ASEdWq'; // Remplacez par votre clé secrète reCAPTCHA
    $recaptcha_url = 'https://www.google.com/recaptcha/api/siteverify';

    $response = file_get_contents($recaptcha_url . '?secret=' . $recaptcha_secret . '&response=' . $recaptcha_response);
    $responseKeys = json_decode($response, true);

    if (!$responseKeys["success"] || $responseKeys["score"] < 0.5) {
        die('reCAPTCHA verification failed.');
    }

    // Préparation du message email
    $to = 'Vnt0n@gmx.com'; // Remplacez par votre adresse email
    $subject = 'Nouveau message de votre formulaire de contact';
    $body = "Nom: $name\nEmail: $email\n\nMessage:\n$message";
    $headers = "From: $email";

    // Envoi de l'email
    if (mail($to, $subject, $body, $headers)) {
        echo "Merci pour votre message. Nous vous contacterons bientôt.";
    } else {
        echo "Désolé, une erreur s'est produite lors de l'envoi de votre message. Veuillez réessayer plus tard.";
    }
} else {
    echo "Méthode non autorisée.";
}
?>
