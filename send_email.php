<?php
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $name = htmlspecialchars($_POST['name']);
        $email = htmlspecialchars($_POST['email']);
        $message = htmlspecialchars($_POST['message']);

        $to = 'Vnt0n@gmx.com';
        $subject = 'Nouveau message de votre formulaire de contact';
        $body = "Nom: $name\nEmail: $email\n\nMessage:\n$message";
        $headers = "From: $email";

        if (mail($to, $subject, $body, $headers)) {
            echo "Merci pour votre message. Nous vous contacterons bientôt.";
        } else {
            echo "Désolé, une erreur s'est produite lors de l'envoi de votre message. Veuillez réessayer plus tard.";
        }
    } else {
        echo "Méthode non autorisée.";
    }
?>
