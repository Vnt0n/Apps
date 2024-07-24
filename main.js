const form = document.getElementById('contactForm');
const messageContainer = document.getElementById('messageContainer');
const checkmark = document.querySelector('.checkmark');

form.addEventListener('submit', function (event) {
    event.preventDefault();

    const formData = new FormData(form);
    fetch('send_email.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        if (data.includes("Thank you for your message!")) {
            form.style.display = "none";
            messageContainer.style.display = "block";
            setTimeout(() => {
                checkmark.classList.add("animate");
            }, 100);
        } else {
            alert("Please confirm you are human by clicking on the reCATCHA.");
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert("Something went wrong. Try again.");
    });
});
