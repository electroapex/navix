/*
|--------------------------------------------------------------------------
| NAVIX PORTAL SHELL - shared by every portal page
|--------------------------------------------------------------------------
| Globals other page scripts use:
|   navixApi.get(path, params)    -> Promise<json>
|   paths are API routes such as "parcels/book" (see app/config/api_routes.php)
|   navixApi.post(path, body)     -> Promise<json>   (sends X-CSRF-Token)
|   showToast(message, type)
|   escapeHtml(text)
*/

const NAVIX_CONFIG = window.NavixPageConfig || {};

/*
 * Shared map/chart palette. Kept in one place so every Leaflet layer and
 * Chart.js dataset matches the evergreen UI in both themes.
 */
const NAVIX_COLORS = {
    primary: "#176BFF",
    primarySoft: "#38BDF8",
    accent: "#F59E0B",
    success: "#10B981",
    warning: "#F59E0B",
    danger: "#EF4444",
    info: "#0EA5E9",
    slate: "#94A3B8",
    path: "#176BFF",
    trail: "#10B981",
    gridLight: "#E2E8F2",
    gridDark: "#1B2B45",
    textLight: "#64748B",
    textDark: "#8094B2"
};

function escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text === null || text === undefined ? "" : String(text);
    return div.innerHTML;
}

function showToast(message, type) {
    const stack = document.getElementById("toast-stack");

    if (!stack) {
        return;
    }

    const toast = document.createElement("div");
    toast.className = "toast toast--" + (type || "info");
    toast.textContent = message;
    stack.appendChild(toast);

    setTimeout(function () {
        toast.classList.add("is-leaving");
        setTimeout(function () {
            toast.remove();
        }, 350);
    }, 3800);
}

function csrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute("content") : "";
}

/*
| Small fetch wrapper. Always resolves to the JSON body; network errors
| become { success: false, message }.
*/
const navixApi = {
    get: function (path, params) {
        const query = params ? new URLSearchParams(params).toString() : "";
        return navixApi.request(path + (query ? "&" + query : ""), { method: "GET" });
    },

    post: function (path, body) {
        return navixApi.request(path, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-Token": csrfToken()
            },
            body: JSON.stringify(body || {})
        });
    },

    request: function (url, options) {
        options.credentials = "same-origin";

        return fetch((NAVIX_CONFIG.apiUrl || "api.php") + "?route=" + url, options)
            .then(function (response) {
                return response.json().catch(function () {
                    return { success: false, message: "Unexpected server response." };
                });
            })
            .catch(function () {
                return { success: false, message: "Network error. Check your connection." };
            });
    }
};

document.addEventListener("DOMContentLoaded", function () {

    /* |---- MOBILE SIDEBAR ----| */
    const sidebarButton = document.querySelector("[data-sidebar-toggle]");

    function setSidebar(open) {
        document.body.classList.toggle("sidebar-open", open);

        if (sidebarButton) {
            sidebarButton.setAttribute("aria-expanded", open ? "true" : "false");
        }
    }

    if (sidebarButton) {
        sidebarButton.addEventListener("click", function () {
            setSidebar(!document.body.classList.contains("sidebar-open"));
        });
    }

    document.addEventListener("click", function (event) {
        if (document.body.classList.contains("sidebar-open") &&
            !event.target.closest(".sidebar") &&
            !event.target.closest("[data-sidebar-toggle]")) {
            setSidebar(false);
        }
    });

    /* |---- NOTIFICATIONS ----| */
    const notifBox = document.querySelector("[data-notif]");
    const notifCount = document.querySelector("[data-notif-count]");
    const notifList = document.querySelector("[data-notif-list]");

    function timeAgo(value) {
        const seconds = Math.floor((Date.now() - new Date(value.replace(" ", "T")).getTime()) / 1000);

        if (seconds < 60) { return "just now"; }
        if (seconds < 3600) { return Math.floor(seconds / 60) + " min ago"; }
        if (seconds < 86400) { return Math.floor(seconds / 3600) + " h ago"; }
        return Math.floor(seconds / 86400) + " d ago";
    }

    function loadNotifications() {
        navixApi.get("notifications/list").then(function (result) {
            if (!result.success) {
                return;
            }

            notifCount.textContent = result.unread > 9 ? "9+" : String(result.unread);
            notifCount.hidden = result.unread === 0;

            if (result.items.length === 0) {
                notifList.innerHTML = '<div class="empty"><strong>No notifications</strong><span>You are all caught up.</span></div>';
                return;
            }

            let html = "";

            for (let index = 0; index < result.items.length; index++) {
                const item = result.items[index];
                const tag = item.link ? "a" : "div";
                const href = item.link ? ' href="' + escapeHtml(item.link) + '"' : "";
                const unread = Number(item.is_read) === 0 ? " is-unread" : "";

                html += "<" + tag + href + ' class="notif__item' + unread + '">' +
                    "<strong>" + escapeHtml(item.title) + "</strong>" +
                    "<span>" + escapeHtml(item.message) + "</span><br>" +
                    "<span>" + escapeHtml(timeAgo(item.created_at)) + "</span>" +
                    "</" + tag + ">";
            }

            notifList.innerHTML = html;
        });
    }

    if (notifBox) {
        const toggle = notifBox.querySelector("[data-notif-toggle]");

        toggle.addEventListener("click", function (event) {
            event.stopPropagation();
            const open = !notifBox.classList.contains("is-open");
            notifBox.classList.toggle("is-open", open);
            toggle.setAttribute("aria-expanded", open ? "true" : "false");

            if (open) {
                loadNotifications();
            }
        });

        notifBox.querySelector("[data-notif-read]").addEventListener("click", function () {
            navixApi.post("notifications/read").then(function () {
                loadNotifications();
            });
        });

        document.addEventListener("click", function (event) {
            if (!event.target.closest("[data-notif]")) {
                notifBox.classList.remove("is-open");
            }
        });

        loadNotifications();
        setInterval(loadNotifications, 30000);
    }

    /* |---- MODALS: <button data-modal-open="id">, <dialog id="id">, [data-modal-close] ----| */
    document.addEventListener("click", function (event) {
        const opener = event.target.closest("[data-modal-open]");

        if (opener) {
            const dialog = document.getElementById(opener.getAttribute("data-modal-open"));

            if (dialog && typeof dialog.showModal === "function") {
                dialog.showModal();
            }
        }

        const closer = event.target.closest("[data-modal-close]");

        if (closer) {
            const parentDialog = closer.closest("dialog");

            if (parentDialog) {
                parentDialog.close();
            }
        }
    });

    /* |---- CONFIRM BEFORE SUBMIT: <form data-confirm="Are you sure?"> ----| */
    document.addEventListener("submit", function (event) {
        const form = event.target;
        const question = form.getAttribute("data-confirm");

        if (question && !window.confirm(question)) {
            event.preventDefault();
        }
    });

    /* |---- SCROLL REVEAL ----| */
    const revealItems = document.querySelectorAll(".reveal");

    if ("IntersectionObserver" in window) {
        let revealObserver = null;

        function onReveal(entries) {
            for (let index = 0; index < entries.length; index++) {
                if (entries[index].isIntersecting) {
                    entries[index].target.classList.add("is-visible");
                    revealObserver.unobserve(entries[index].target);
                }
            }
        }

        // ANY visible slice must reveal the element. A percentage threshold
        // (e.g. 0.08) can never be reached by cards taller than the viewport,
        // which left long tables permanently hidden at opacity 0.
        revealObserver = new IntersectionObserver(onReveal, { threshold: 0 });

        for (let index = 0; index < revealItems.length; index++) {
            revealItems[index].style.setProperty("--delay", (index % 4) * 0.07 + "s");
            revealObserver.observe(revealItems[index]);
        }
    } else {
        for (let index = 0; index < revealItems.length; index++) {
            revealItems[index].classList.add("is-visible");
        }
    }
});
