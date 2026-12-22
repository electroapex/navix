/*
|--------------------------------------------------------------------------
| NAVIX THEME CONTROLLER
|--------------------------------------------------------------------------
| Reads and writes localStorage['navix-theme'], follows the operating system
| until the user picks a theme, and announces changes with navix:themechange.
*/

const themeStorageKey = "navix-theme";

/*
|---- SAVED AND INITIAL THEME ----|
*/

/* Return the saved theme, or null when there is none. */
function readSavedTheme() {
    try {
        const saved = localStorage.getItem(themeStorageKey);

        if (saved === "light" || saved === "dark") {
            return saved;
        }
    } catch (error) {
        console.warn("Navix could not read the saved theme.", error);
    }

    return null;
}

/* Use the saved theme first, then fall back to the operating system. */
function getInitialTheme() {
    const saved = readSavedTheme();

    if (saved !== null) {
        return saved;
    }

    if (window.matchMedia("(prefers-color-scheme: dark)").matches) {
        return "dark";
    }

    return "light";
}

/*
|---- UPDATE THEME-AWARE ELEMENTS ----|
*/

/* Swap every themed image using its light/dark data attributes. */
function updateThemeImages(theme) {
    const images = document.querySelectorAll("[data-theme-image]");

    for (let index = 0; index < images.length; index++) {
        const image = images[index];
        const path = theme === "dark"
            ? image.dataset.darkSrc
            : image.dataset.lightSrc;

        if (path) {
            image.src = path;
        }
    }
}

/* Update the label and pressed state of every theme toggle button. */
function updateThemeToggles(theme) {
    const buttons = document.querySelectorAll("[data-theme-toggle]");
    const isDark = theme === "dark";
    const label = isDark ? "Switch to light theme" : "Switch to dark theme";

    for (let index = 0; index < buttons.length; index++) {
        const button = buttons[index];

        button.setAttribute("aria-pressed", String(isDark));
        button.setAttribute("aria-label", label);
        button.setAttribute("title", label);
    }
}

/*
|---- APPLY A THEME ----|
*/

/* Apply a theme everywhere, optionally saving it for next time. */
function applyTheme(theme, savePreference) {
    if (theme !== "light" && theme !== "dark") {
        return;
    }

    document.documentElement.setAttribute("data-theme", theme);
    document.documentElement.style.colorScheme = theme;

    updateThemeImages(theme);
    updateThemeToggles(theme);

    if (savePreference === true) {
        try {
            localStorage.setItem(themeStorageKey, theme);
        } catch (error) {
            console.warn("Navix could not save the theme.", error);
        }
    }

    window.dispatchEvent(
        new CustomEvent("navix:themechange", {
            detail: { theme: theme }
        })
    );
}

/*
|---- LISTENERS ----|
*/

/* Handle clicks on theme toggles and forced-theme controls. */
function onThemeDocumentClick(event) {
    const target = event.target;

    if (!(target instanceof Element)) {
        return;
    }

    const toggle = target.closest("[data-theme-toggle]");

    if (toggle) {
        const current = document.documentElement.getAttribute("data-theme");

        applyTheme(current === "dark" ? "light" : "dark", true);
    }

    const fixed = target.closest("[data-theme-set]");

    if (fixed) {
        applyTheme(fixed.dataset.themeSet, true);
    }
}

/* Follow the operating system only while the user has not chosen a theme. */
function onSystemThemeChange(event) {
    if (readSavedTheme() !== null) {
        return;
    }

    applyTheme(event.matches ? "dark" : "light", false);
}

/* Attach the document and media-query listeners once. */
function initTheme() {
    document.addEventListener("click", onThemeDocumentClick);

    const systemTheme = window.matchMedia("(prefers-color-scheme: dark)");

    systemTheme.addEventListener("change", onSystemThemeChange);
}

/*
|---- START ----|
*/

/* Apply the first theme right away so the page does not flash. */
applyTheme(getInitialTheme(), false);

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initTheme);
} else {
    initTheme();
}
