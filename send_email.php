<?php

require_once 'autoload.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $recipient = 'Vnt0n@gmx.com';
    $subject = 'Nouveau message du formulaire de contact';

    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS);
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_SPECIAL_CHARS);

    if ($name && $email && $message) {

        $recaptcha = new \ReCaptcha\ReCaptcha("6LducBcqAAAAAJ-Lz5K3Q-psYin79lL370UNHiAB");
        $gRecaptchaResponse = $_POST['g-recaptcha-response'];
        $remoteIp = $_SERVER['REMOTE_ADDR'];
        $resp = $recaptcha->setExpectedHostname('vnton.xyz')
                          ->verify($gRecaptchaResponse, $remoteIp);
        if ($resp->isSuccess()) {

            $email_body = "Nom: $name\n";
            $email_body .= "Email: $email\n";
            $email_body .= "Message:\n$message\n";

            if (mail($recipient, $subject, $email_body, "From: $email")) {
                echo "Thank you for your message!";
            } else {
                echo "Please confirm you are human by clicking on the reCATCHA.";
            }
        } else {
            $errors = $resp->getErrorCodes();
            echo "reCAPTCHA error: ";
            var_dump($errors);
        }
    } else {
        echo "Invalid form datas";
    }
} else {
    echo "Error";
}
?>
