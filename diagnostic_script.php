<?php
// Script de diagnostic pour tester la configuration email
echo "<h1>Diagnostic de la configuration email</h1>";

// 1. Test de la fonction mail()
echo "<h2>1. Test de la fonction mail()</h2>";
if (function_exists('mail')) {
    echo "✅ La fonction mail() est disponible<br>";
    
    // Test d'envoi simple
    $test_result = mail(
        'contact@vnton.xyz',
        'Test de diagnostic',
        'Ceci est un test automatique du script de diagnostic.',
        'From: contact@vnton.xyz'
    );
    
    if ($test_result) {
        echo "✅ Test d'envoi réussi (vérifiez votre boîte mail)<br>";
    } else {
        echo "❌ Échec du test d'envoi<br>";
    }
} else {
    echo "❌ La fonction mail() n'est pas disponible<br>";
}

// 2. Configuration PHP
echo "<h2>2. Configuration PHP</h2>";
echo "Version PHP: " . phpversion() . "<br>";
echo "SMTP: " . ini_get('SMTP') . "<br>";
echo "smtp_port: " . ini_get('smtp_port') . "<br>";
echo "sendmail_path: " . ini_get('sendmail_path') . "<br>";

// 3. Test des en-têtes
echo "<h2>3. Test des logs d'erreur</h2>";
$log_file = "contact_errors.log";
if (file_exists($log_file)) {
    echo "Fichier de log trouvé. Dernières lignes:<br>";
    $lines = file($log_file);
    $last_lines = array_slice($lines, -10);
    foreach ($last_lines as $line) {
        echo htmlspecialchars($line) . "<br>";
    }
} else {
    echo "Aucun fichier de log trouvé.<br>";
}

// 4. Test des permissions
echo "<h2>4. Permissions et accès</h2>";
echo "Dossier courant: " . getcwd() . "<br>";
echo "Utilisateur PHP: " . get_current_user() . "<br>";
echo "Permissions dossier: " . substr(sprintf('%o', fileperms('.')), -4) . "<br>";

// 5. Variables d'environnement
echo "<h2>5. Variables d'environnement</h2>";
echo "SERVER_NAME: " . $_SERVER['SERVER_NAME'] . "<br>";
echo "HTTP_HOST: " . $_SERVER['HTTP_HOST'] . "<br>";
echo "DOCUMENT_ROOT: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";

// 6. Test de connectivité SMTP (si port 25 accessible)
echo "<h2>6. Test de connectivité SMTP</h2>";
$smtp_hosts = ['localhost', 'smtp.' . $_SERVER['SERVER_NAME'], '127.0.0.1'];
foreach ($smtp_hosts as $host) {
    $connection = @fsockopen($host, 25, $errno, $errstr, 5);
    if ($connection) {
        echo "✅ Connexion SMTP possible vers $host:25<br>";
        fclose($connection);
    } else {
        echo "❌ Impossible de se connecter à $host:25 ($errstr)<br>";
    }
}

// 7. Informations sur l'hébergement
echo "<h2>7. Informations système</h2>";
echo "OS: " . php_uname() . "<br>";
echo "Loaded extensions: " . implode(', ', get_loaded_extensions()) . "<br>";

// 8. Test avec différentes configurations
echo "<h2>8. Test avec en-têtes avancés</h2>";
$headers = "From: contact@vnton.xyz\r\n";
$headers .= "Reply-To: contact@vnton.xyz\r\n";
$headers .= "Return-Path: contact@vnton.xyz\r\n";
$headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

$advanced_test = mail(
    'contact@vnton.xyz',
    'Test avec en-têtes avancés',
    'Test avec en-têtes complets pour éviter le spam.',
    $headers
);

echo $advanced_test ? "✅ Test avancé réussi" : "❌ Test avancé échoué";
echo "<br><br>";

echo "<h2>Recommandations</h2>";
echo "<ul>";
echo "<li>Vérifiez les logs de votre serveur web</li>";
echo "<li>Contactez votre hébergeur pour vérifier la configuration SMTP</li>";
echo "<li>Vérifiez que votre domaine a des enregistrements MX valides</li>";
echo "<li>Considérez l'utilisation de PHPMailer avec SMTP authentifié</li>";
echo "<li>Vérifiez les dossiers spam de votre boîte mail</li>";
echo "</ul>";
?>