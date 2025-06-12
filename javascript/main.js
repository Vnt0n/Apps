const form = document.getElementById('contactForm');
const messageContainer = document.getElementById('messageContainer');
const checkmark = document.querySelector('.checkmark');

form.addEventListener('submit', function (event) {
    event.preventDefault();

    // Afficher un indicateur de chargement
    const submitButton = form.querySelector('button[type="submit"]');
    const originalText = submitButton.textContent;
    submitButton.textContent = 'Envoi en cours...';
    submitButton.disabled = true;

    const formData = new FormData(form);

    // Log des données envoyées pour debug
    console.log('Données du formulaire:');
    for (let [key, value] of formData.entries()) {
        console.log(key, value);
    }

    fetch('send_email.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        console.log('Statut de la réponse:', response.status);
        console.log('Headers de la réponse:', response.headers);

        // IMPORTANT: Lire la réponse même si status 500
        return response.text().then(text => {
            return {
                status: response.status,
                ok: response.ok,
                text: text
            };
        });
    })
    .then(responseData => {
        console.log('Réponse complète du serveur:', responseData.text);
        console.log('Status:', responseData.status);

        // Réinitialiser le bouton
        submitButton.textContent = originalText;
        submitButton.disabled = false;

        if (responseData.ok && responseData.text.includes("Thank you for your message!")) {
            // Succès
            form.style.display = "none";
            messageContainer.style.display = "block";
            setTimeout(() => {
                if (checkmark) {
                    checkmark.classList.add("animate");
                }
            }, 100);
        } else {
            // Erreur - afficher la réponse complète pour debug
            console.error('Erreur serveur:', responseData.text);

            // Créer un élément pour afficher l'erreur complète
            const errorDiv = document.createElement('div');
            errorDiv.style.cssText = 'background: #ffebee; border: 1px solid #f44336; padding: 10px; margin: 10px 0; border-radius: 4px; color: #c62828; max-height: 300px; overflow-y: auto; font-family: monospace; font-size: 12px; white-space: pre-wrap;';
            errorDiv.innerHTML = `<strong>Erreur serveur (Status ${responseData.status}):</strong><br>${responseData.text}`;

            // Supprimer l'ancienne erreur si elle existe
            const oldError = form.parentNode.querySelector('.server-error');
            if (oldError) {
                oldError.remove();
            }

            // Ajouter la classe pour pouvoir la supprimer plus tard
            errorDiv.classList.add('server-error');

            // Insérer l'erreur après le formulaire
            form.parentNode.insertBefore(errorDiv, form.nextSibling);

            // Aussi afficher une alerte plus courte
            alert(`Erreur serveur (${responseData.status}). Voir les détails sous le formulaire et dans la console.`);
        }
    })
    .catch(error => {
        console.error('Erreur de connexion:', error);

        // Réinitialiser le bouton
        submitButton.textContent = originalText;
        submitButton.disabled = false;

        // Message d'erreur plus informatif
        alert(`Erreur de connexion: ${error.message}. Vérifiez la console pour plus de détails.`);
    });
});

// Fonction de test pour vérifier la connectivité
function testConnection() {
    fetch('diagnostic.php')
        .then(response => response.text())
        .then(data => {
            console.log('Test de diagnostic:', data);
        })
        .catch(error => {
            console.error('Erreur de diagnostic:', error);
        });
}

// Test automatique au chargement pour vérifier que PHP fonctionne
console.log('Test de connectivité PHP...');
testConnection();
