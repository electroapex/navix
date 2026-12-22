/*
|--------------------------------------------------------------------------
| NAVIX LOGIN PAGE CONTROLLER
|--------------------------------------------------------------------------
| Immediate browser feedback only. The PHP page still checks everything.
*/

document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("loginForm");
    const email = document.getElementById("email");
    const password = document.getElementById("password");
    const toggle = document.getElementById("passwordToggle");

    /*
    |---- FIELD ERRORS ----|
    */

    /* Mark a field as invalid and show its message. */
    function showFieldError(input, errorElement, message) {
        input.classList.add("invalid");
        input.setAttribute("aria-invalid", "true");
        errorElement.textContent = message;
        errorElement.classList.add("visible");
    }

    /* Clear one field's error state. */
    function clearFieldError(input, errorElement) {
        input.classList.remove("invalid");
        input.removeAttribute("aria-invalid");
        errorElement.textContent = "";
        errorElement.classList.remove("visible");
    }

    /* Clear the page-level login alert. */
    function clearGeneralError() {
        const alert = document.getElementById("loginAlert");

        if (!alert) {
            return;
        }

        alert.textContent = "";
        alert.classList.remove("visible");
    }

    /*
    |---- VALIDATION ----|
    */

    /* Return true when the email looks valid. */
    function validateEmail() {
        const error = document.getElementById("emailError");
        const value = email.value.trim();

        if (!value) {
            showFieldError(email, error, "Please enter your email address.");
            return false;
        }

        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (!emailPattern.test(value)) {
            showFieldError(email, error, "Please enter a valid email address.");
            return false;
        }

        clearFieldError(email, error);
        return true;
    }

    /* Return true when a password was entered. */
    function validatePassword() {
        const error = document.getElementById("passwordError");

        if (!password.value) {
            showFieldError(password, error, "Please enter your password.");
            return false;
        }

        clearFieldError(password, error);
        return true;
    }

    /*
    |---- INPUT AND BUTTON EVENTS ----|
    */

    /* Clear email errors while typing. */
    function onEmailInput() {
        clearFieldError(email, document.getElementById("emailError"));
        clearGeneralError();
    }

    /* Clear password errors while typing. */
    function onPasswordInput() {
        clearFieldError(password, document.getElementById("passwordError"));
        clearGeneralError();
    }

    /* Toggle password visibility from the eye button. */
    function onPasswordToggle() {
        const isPassword = password.type === "password";

        password.type = isPassword ? "text" : "password";

        const label = isPassword ? "Hide password" : "Show password";

        toggle.setAttribute("aria-label", label);
        toggle.setAttribute("title", label);
    }

    /* Stop the submit only when a field is invalid. */
    function onSubmit(event) {
        clearGeneralError();

        const emailValid = validateEmail();
        const passwordValid = validatePassword();

        if (emailValid && passwordValid) {
            return;
        }

        event.preventDefault();

        if (!emailValid) {
            email.focus();
        } else {
            password.focus();
        }
    }

    /*
    |---- WIRE THE CONTROLS ----|
    */

    if (email) {
        email.addEventListener("input", onEmailInput);
    }

    if (password) {
        password.addEventListener("input", onPasswordInput);
    }

    if (toggle) {
        toggle.addEventListener("click", onPasswordToggle);
    }

    if (form) {
        form.addEventListener("submit", onSubmit);
    }
});
