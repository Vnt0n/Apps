document.addEventListener("DOMContentLoaded", function() {
    const form = document.getElementById("contactForm");
    const messageContainer = document.getElementById("messageContainer");
    const checkmark = document.querySelector(".checkmark");

    form.addEventListener("submit", function(e) {
        e.preventDefault();

        grecaptcha.enterprise.ready(function() {
            grecaptcha.enterprise.execute('6LdmQBcqAAAAAKCdJxM-g0_UHjrTHe0zmzs5mY0u', { action: 'contact' }).then(function(token) {
                // Ajouter le token reCAPTCHA au formulaire
                document.getElementById('recaptchaResponse').value = token;

                const formData = new FormData(form);

                fetch("send_email.php", {
                    method: "POST",
                    body: formData,
                })
                .then(response => response.text())
                .then(data => {
                    if (data.includes("Merci pour votre message")) {
                        form.style.display = "none";
                        messageContainer.style.display = "block";
                        setTimeout(() => {
                            checkmark.classList.add("animate");
                        }, 100); // Slight delay to ensure the display change takes effect
                    } else {
                        alert("Erreur lors de l'envoi du message. Veuillez réessayer plus tard.");
                    }
                })
                .catch(error => {
                    console.error("Erreur:", error);
                    alert("Erreur lors de l'envoi du message. Veuillez réessayer plus tard.");
                });
            });
        });
    });
});
