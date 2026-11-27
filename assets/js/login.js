
document.addEventListener("DOMContentLoaded", () => {
    const loginForm = document.getElementById("loginForm");
    const usernameInput = document.getElementById("login_identifier");
    const passwordInput = document.getElementById("password");

    if (!loginForm || !usernameInput || !passwordInput) return;

    // Display a validation message below an input
    function showError(input, message) {
        let error = input.parentElement.querySelector(".validation-error");

        if (!error) {
            error = document.createElement("small");
            error.className = "validation-error";
            error.style.color = "#f87171";
            error.style.display = "block";
            error.style.marginTop = "6px";
            input.insertAdjacentElement("afterend", error);
        }

        error.textContent = message;
        input.setAttribute("aria-invalid", "true");
    }

    // Remove the validation message
    function clearError(input) {
        const error = input.parentElement.querySelector(".validation-error");

        if (error) {
            error.remove();
        }

        input.removeAttribute("aria-invalid");
    }

    // Clear errors while the user corrects their input
    usernameInput.addEventListener("input", () => clearError(usernameInput));
    passwordInput.addEventListener("input", () => clearError(passwordInput));

    // Validate before submitting the login form
    loginForm.addEventListener("submit", (event) => {
        let isValid = true;

        clearError(usernameInput);
        clearError(passwordInput);

        if (usernameInput.value.trim() === "") {
            showError(usernameInput, "Please enter your username or email.");
            isValid = false;
        }

        if (passwordInput.value.trim() === "") {
            showError(passwordInput, "Please enter your password.");
            isValid = false;
        }

        if (!isValid) {
            event.preventDefault();

            if (usernameInput.value.trim() === "") {
                usernameInput.focus();
            } else {
                passwordInput.focus();
            }
        }
    });
});
