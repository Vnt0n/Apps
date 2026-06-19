const form = document.getElementById('contactForm');
const messageContainer = document.getElementById('messageContainer');
const checkmark = document.querySelector('.checkmark');

function showError(message) {
    const old = form.parentNode.querySelector('.server-error');
    if (old) old.remove();
    const errorDiv = document.createElement('div');
    errorDiv.className = 'server-error';
    errorDiv.textContent = message;
    form.parentNode.insertBefore(errorDiv, form.nextSibling);
}

form.addEventListener('submit', function (event) {
    event.preventDefault();

    const submitButton = form.querySelector('button[type="submit"]');
    const originalText = submitButton.textContent;
    submitButton.textContent = 'Sending…';
    submitButton.disabled = true;

    const recaptchaResponse = grecaptcha.getResponse();
    if (!recaptchaResponse) {
        submitButton.textContent = originalText;
        submitButton.disabled = false;
        alert('Please complete the captcha before sending your message.');
        return;
    }

    const formData = new FormData(form);
    formData.append('g-recaptcha-response', recaptchaResponse);

    fetch(form.action, {
        method: 'POST',
        body: formData
    })
        .then(response => response.text().then(text => ({ ok: response.ok, text })))
        .then(result => {
            submitButton.textContent = originalText;
            submitButton.disabled = false;

            if (result.ok && result.text.includes('Thank you for your message!')) {
                form.style.display = 'none';
                messageContainer.style.display = 'flex';
                grecaptcha.reset();
                setTimeout(() => {
                    if (checkmark) checkmark.classList.add('animate');
                }, 100);
            } else {
                showError('Something went wrong. Please try again, or email contact@vnton.xyz.');
            }
        })
        .catch(() => {
            submitButton.textContent = originalText;
            submitButton.disabled = false;
            showError('Network error. Please try again, or email contact@vnton.xyz.');
        });
});
