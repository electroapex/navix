/*
|--------------------------------------------------------------------------
| NAVIX LANDING PAGE CONTROLLER
|--------------------------------------------------------------------------
| Mobile navigation, modals, the demo-form preview and scroll reveal for the
| landing page. Everything runs once the page has loaded.
*/

document.addEventListener("DOMContentLoaded", function () {
    const menuButton = document.querySelector("[data-menu-toggle]");
    const navigation = document.querySelector("#primary-navigation");
    let lastFocusedElement = null;
    let revealObserver = null;

    /*
    |---- MOBILE NAVIGATION ----|
    */

    /* Close the collapsed menu and restore the button labels. */
    function closeMenu() {
        if (!menuButton || !navigation) {
            return;
        }

        navigation.classList.remove("is-open");
        menuButton.setAttribute("aria-expanded", "false");
        menuButton.setAttribute("aria-label", "Open navigation");
    }

    /* Open or close the collapsed menu. */
    function onMenuClick() {
        if (!menuButton || !navigation) {
            return;
        }

        const isOpen = navigation.classList.toggle("is-open");

        menuButton.setAttribute("aria-expanded", String(isOpen));
        menuButton.setAttribute(
            "aria-label",
            isOpen ? "Close navigation" : "Open navigation"
        );
    }

    /* Close the menu when a link inside it is used. */
    function bindNavigationLinks() {
        if (!navigation) {
            return;
        }

        const links = navigation.querySelectorAll("a");

        for (let index = 0; index < links.length; index++) {
            links[index].addEventListener("click", closeMenu);
        }
    }

    /* Close the menu when clicking outside of it. */
    function onDocumentClick(event) {
        if (!menuButton || !navigation) {
            return;
        }

        if (!navigation.contains(event.target) && !menuButton.contains(event.target)) {
            closeMenu();
        }
    }

    /*
    |---- MODALS ----|
    */

    /* Open a modal and move focus into it. */
    function openModal(modal) {
        if (!modal) {
            return;
        }

        lastFocusedElement = document.activeElement;

        modal.classList.add("is-open");
        modal.setAttribute("aria-hidden", "false");
        document.body.classList.add("modal-open");

        const firstInput = modal.querySelector("input, select, button, a[href]");

        if (firstInput) {
            firstInput.focus();
        }
    }

    /* Close a modal and restore focus to what opened it. */
    function closeModal(modal) {
        if (!modal) {
            return;
        }

        modal.classList.remove("is-open");
        modal.setAttribute("aria-hidden", "true");

        if (!document.querySelector(".modal.is-open")) {
            document.body.classList.remove("modal-open");
        }

        if (lastFocusedElement && typeof lastFocusedElement.focus === "function") {
            lastFocusedElement.focus();
        }
    }

    /* Wire all buttons that open a modal. */
    function bindModalOpeners() {
        const buttons = document.querySelectorAll("[data-modal-open]");

        for (let index = 0; index < buttons.length; index++) {
            const button = buttons[index];

            button.addEventListener("click", function () {
                const modal = document.getElementById(button.dataset.modalOpen);

                openModal(modal);
            });
        }
    }

    /* Wire all buttons that close a modal. */
    function bindModalClosers() {
        const buttons = document.querySelectorAll("[data-modal-close]");

        for (let index = 0; index < buttons.length; index++) {
            const button = buttons[index];

            button.addEventListener("click", function () {
                closeModal(button.closest("[data-modal]"));
            });
        }
    }

    /* Close a modal when its backdrop is clicked. */
    function onModalBackdropClick(event) {
        if (event.target === event.currentTarget) {
            closeModal(event.currentTarget);
        }
    }

    /* Wire backdrop clicks for all modals. */
    function bindModalBackdrops() {
        const modals = document.querySelectorAll("[data-modal]");

        for (let index = 0; index < modals.length; index++) {
            modals[index].addEventListener("click", onModalBackdropClick);
        }
    }

    /* Handle Escape by closing open modals and the mobile menu. */
    function onEscape(event) {
        if (event.key !== "Escape") {
            return;
        }

        const openModals = document.querySelectorAll(".modal.is-open");

        for (let index = 0; index < openModals.length; index++) {
            closeModal(openModals[index]);
        }

        closeMenu();
    }

    /*
    |---- DEMO FORM PREVIEW ----|
    */

    /* Replace the demo submit with an honest local preview. */
    function onDemoSubmit(event) {
        event.preventDefault();

        const form = event.currentTarget;

        if (!form.reportValidity()) {
            return;
        }

        const status = form.querySelector("[data-form-status]");

        if (status) {
            status.textContent =
                "Your form preview is complete. No request has been sent or stored because backend submission is not connected yet.";
        }

        form.reset();
    }

    /* Wire the demo form preview. */
    function bindDemoForm() {
        const form = document.querySelector("[data-demo-form]");

        if (form) {
            form.addEventListener("submit", onDemoSubmit);
        }
    }

    /*
    |---- SCROLL REVEAL ----|
    */

    /* Add the visible class as each element scrolls into view. */
    function onRevealEntries(entries) {
        for (let index = 0; index < entries.length; index++) {
            const entry = entries[index];

            if (entry.isIntersecting) {
                entry.target.classList.add("is-visible");

                if (revealObserver) {
                    revealObserver.unobserve(entry.target);
                }
            }
        }
    }

    /* Reveal elements on scroll, or show them all without IntersectionObserver. */
    function bindScrollReveal() {
        const elements = document.querySelectorAll("[data-reveal]");

        if (!("IntersectionObserver" in window)) {
            for (let index = 0; index < elements.length; index++) {
                elements[index].classList.add("is-visible");
            }

            return;
        }

        revealObserver = new IntersectionObserver(onRevealEntries, {
            threshold: 0.12
        });

        for (let index = 0; index < elements.length; index++) {
            revealObserver.observe(elements[index]);
        }
    }

    /*
    |---- START ----|
    */

    if (menuButton) {
        menuButton.addEventListener("click", onMenuClick);
    }

    bindNavigationLinks();
    document.addEventListener("click", onDocumentClick);
    bindModalOpeners();
    bindModalClosers();
    bindModalBackdrops();
    document.addEventListener("keydown", onEscape);
    bindDemoForm();
    bindScrollReveal();
});


/* Scroll progress bar + gentle hero parallax (landing page only). */
document.addEventListener("DOMContentLoaded", function () {
    const bar = document.createElement("div");
    bar.className = "scroll-progress";
    document.body.appendChild(bar);
    const heroImage = document.querySelector(".hero img");
    const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    function onScroll() {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        bar.style.width = (max > 0 ? (window.scrollY / max) * 100 : 0) + "%";

        if (heroImage && !reduceMotion && window.scrollY < window.innerHeight) {
            heroImage.style.transform = "translateY(" + (window.scrollY * 0.25) + "px) scale(1.05)";
        }
    }

    window.addEventListener("scroll", onScroll, { passive: true });
    onScroll();
});
