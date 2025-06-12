<?php
// Script de diagnostic pour identifier les problèmes

echo "<h2>Diagnostic du serveur</h2>";

// 1. Vérifier la version PHP
echo "<h3>1. Version PHP</h3>";
echo "Version PHP: " . phpversion() . "<br>";

// 2. Vérifier si PHPMailer est disponible
echo "<h3>2. PHPMailer</h3>";
if (file_exists('vendor/autoload.php')) {
    echo "✅ Composer autoload trouvé<br>";
    require_once 'vendor/autoload.php';
    
    if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        echo "✅ PHPMailer disponible<br>";
    } else {
        echo "❌ PHPMailer non disponible après autoload<br>";
    }
} else {
    echo "❌ Composer autoload non trouvé<br>";
    
    // Vérifier installation manuelle
    if (file_exists('PHPMailer/src/PHPMailer.php')) {
        echo "✅ PHPMailer manuel trouvé<br>";
    } else {
        echo "❌ PHPMailer manuel non trouvé<br>";
    }
}

// 3. Vérifier les extensions PHP nécessaires
echo "<h3>3. Extensions PHP</h3>";
$required_extensions = ['openssl', 'curl', 'json'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "✅ Extension $ext disponible<br>";
    } else {
        echo "❌ Extension $ext manquante<br>";
    }
}

// 4. Vérifier les permissions
echo "<h3>4. Permissions</h3>";
if (is_writable('.')) {
    echo "✅ Répertoire actuel accessible en écriture<br>";
} else {
    echo "❌ Répertoire actuel non accessible en écriture<br>";
}

// 5. Test de base POST
echo "<h3>5. Test POST</h3>";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    echo "✅ Requête POST reçue<br>";
    echo "Données POST: <pre>" . print_r($_POST, true) . "</pre>";
} else {
    echo "ℹ️ Pas de données POST (normal pour ce diagnostic)<br>";
}

// 6. Vérifier les logs d'erreur
echo "<h3>6. Configuration erreurs</h3>";
echo "Display errors: " . (ini_get('display_errors') ? 'ON' : 'OFF') . "<br>";
echo "Log errors: " . (ini_get('log_errors') ? 'ON' : 'OFF') . "<br>";
echo "Error log: " . ini_get('error_log') . "<br>";

// 7. Test simple d'envoi (sans SMTP)
echo "<h3>7. Test fonction mail() native</h3>";
if (function_exists('mail')) {
    echo "✅ Fonction mail() disponible<br>";
    
    // Test basique (ne pas vraiment envoyer)
    $headers = 'From: test@' . $_SERVER['HTTP_HOST'];
    $result = @mail('test@example.com', 'Test', 'Test message', $headers, '-f test@' . $_SERVER['HTTP_HOST']);
    
    if ($result) {
        echo "✅ Test mail() réussi (mais email peut ne pas être livré)<br>";
    } else {
        echo "❌ Test mail() échoué<br>";
    }
} else {
    echo "❌ Fonction mail() non disponible<br>";
}

// 8. Informations serveur
echo "<h3>8. Informations serveur</h3>";
echo "Serveur: " . $_SERVER['SERVER_SOFTWARE'] . "<br>";
echo "Host: " . $_SERVER['HTTP_HOST'] . "<br>";
echo "Document root: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";

echo "<hr>";
echo "<p><strong>Instructions :</strong></p>";
echo "<ul>";
echo "<li>Si PHPMailer n'est pas disponible, installez-le avec Composer ou téléchargez-le manuellement</li>";
echo "<li>Si des extensions manquent, contactez votre hébergeur</li>";
echo "<li>Vérifiez les logs d'erreur de votre serveur pour plus de détails</li>";
echo "</ul>";
?>