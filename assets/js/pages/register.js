/*
|--------------------------------------------------------------------------
| NAVIX REGISTER PAGE CONTROLLER
|--------------------------------------------------------------------------
| Shows and hides password fields on the registration form.
*/

document.addEventListener("DOMContentLoaded", function () {
    const buttons = document.querySelectorAll(".password-toggle");

    /*
    |---- SHOW / HIDE PASSWORD ----|
    */

    /* Toggle one password field between hidden and visible. */
    function onPasswordToggle(event) {
        const button = event.currentTarget;
        const input = document.getElementById(button.dataset.target);

        if (!input) {
            return;
        }

        const isPassword = input.type === "password";

        input.type = isPassword ? "text" : "password";

        const label = isPassword ? "Hide password" : "Show password";

        button.setAttribute("aria-label", label);
        button.setAttribute("title", label);
    }

    /*
    |---- WIRE THE BUTTONS ----|
    */

    for (let index = 0; index < buttons.length; index++) {
        buttons[index].addEventListener("click", onPasswordToggle);
    }
});
