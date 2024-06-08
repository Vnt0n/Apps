document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("contactForm");
    const messageContainer = document.getElementById("messageContainer");
    form.addEventListener("submit", function (e) {
        e.preventDefault();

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
