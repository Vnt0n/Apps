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

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        return response.text();
    })
    .then(data => {
        console.log('Réponse du serveur:', data);

        // Réinitialiser le bouton
        submitButton.textContent = originalText;
        submitButton.disabled = false;

        if (data.includes("Thank you for your message!")) {
            form.style.display = "none";
            messageContainer.style.display = "block";
            setTimeout(() => {
                if (checkmark) {
                    checkmark.classList.add("animate");
                }
            }, 100);
        } else {
            // Pour le debug - afficher la réponse complète
            console.error('Réponse inattendue du serveur:', data);

            // Créer un élément pour afficher l'erreur
            const errorDiv = document.createElement('div');
            errorDiv.style.cssText = 'background: #ffebee; border: 1px solid #f44336; padding: 10px; margin: 10px 0; border-radius: 4px; color: #c62828;';
            errorDiv.innerHTML = `<strong>Erreur:</strong> ${data}`;

            // Insérer l'erreur après le formulaire
            form.parentNode.insertBefore(errorDiv, form.nextSibling);

            // Aussi afficher dans une alerte pour plus de visibilité
            alert("Erreur du serveur: " + data);
        }
    })
    .catch(error => {
        console.error('Erreur détaillée:', error);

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

// Lancer le test au chargement de la page (optionnel)
// testConnection();
