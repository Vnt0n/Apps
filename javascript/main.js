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

    // Vérifier le captcha avant d'envoyer
    const recaptchaResponse = grecaptcha.getResponse();
    if (!recaptchaResponse) {
        // Réinitialiser le bouton
        submitButton.textContent = originalText;
        submitButton.disabled = false;

        alert('Veuillez compléter le captcha avant d\'envoyer le message.');
        return;
    }

    const formData = new FormData(form);

    // Ajouter la réponse du captcha aux données
    formData.append('g-recaptcha-response', recaptchaResponse);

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
            // Succès - Modification pour maintenir la mise en page stable
            form.style.display = "none";
            messageContainer.style.display = "flex"; // Changé de "block" à "flex"

            // Réinitialiser le captcha
            grecaptcha.reset();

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
        alert(`Veuillez cocher le CAPTCHA.`);
    });
});
