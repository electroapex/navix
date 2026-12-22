/*
| Customer live tracking: polls the tracking/parcel API route every 4 s and moves the van.
*/
document.addEventListener("DOMContentLoaded", function () {
    const config = NAVIX_CONFIG;

    if (!config.trackingNumber) {
        return;
    }

    const map = createNavixMap("track-map", 12);
    let layers = {};
    let lastStatus = null;
    let lastEventCount = document.querySelectorAll("#event-list li").length;
    const stepOrder = ["pending", "assigned", "dispatched", "in_transit", "delivered"];
    const stepLabels = { pending: "Booked", assigned: "Route planned", dispatched: "Left depot", in_transit: "Out for delivery", delivered: "Delivered", failed: "Delivery failed", cancelled: "Cancelled" };

    function formatStatus(status) {
        return status.replace(/_/g, " ").replace(/\b\w/g, function (letter) { return letter.toUpperCase(); });
    }

    function drawStaticPoints() {
        if (!map || !config.pickup || !config.delivery) {
            return;
        }

        L.marker(config.pickup, { icon: navixStopIcon("A", "pending") }).addTo(map).bindPopup("Pickup area");
        L.marker(config.delivery, { icon: navixStopIcon("B", "pending", true) }).addTo(map).bindPopup("Delivery area");
        map.fitBounds([config.pickup, config.delivery], { padding: [60, 60] });
    }

    function renderEvents(events) {
        let html = "";

        for (let index = 0; index < events.length; index++) {
            const event = events[index];
            html += '<li class="is-' + escapeHtml(event.status.replace(/_/g, "-")) + '">' +
                "<strong>" + escapeHtml(formatStatus(event.status)) + (event.location ? " · " + escapeHtml(event.location) : "") + "</strong>" +
                "<p>" + escapeHtml(event.description) + "</p>" +
                "<time>" + escapeHtml(event.event_time) + "</time></li>";
        }

        document.getElementById("event-list").innerHTML = html;
    }

    function renderStatus(status) {
        const stepIndex = stepOrder.indexOf(status);
        document.getElementById("status-pill").innerHTML = '<span class="pill pill--' + status.replace(/_/g, "-") + '">' + escapeHtml(formatStatus(status)) + "</span>";
        document.getElementById("progress-label").textContent = stepLabels[status] || formatStatus(status);
        document.getElementById("progress-bar").style.width = (stepIndex >= 0 ? Math.round((stepIndex / 4) * 100) : 0) + "%";
    }

    function renderLive(live, status) {
        const badge = document.getElementById("live-badge");
        badge.classList.toggle("hidden", !live || !live.is_live);

        if (!live) {
            return;
        }

        layers = drawLiveRoute(map, layers, live, { animateMs: 3500 });
        document.getElementById("driver-name").textContent = live.route.driver_name || "—";
        document.getElementById("vehicle-name").textContent = live.route.vehicle || "—";

        let mine = null;
        let before = 0;

        for (let index = 0; index < live.stops.length; index++) {
            if (live.stops[index].is_mine) {
                mine = live.stops[index];
            }
        }

        if (mine) {
            for (let index = 0; index < live.stops.length; index++) {
                const stop = live.stops[index];

                if (stop.order < mine.order && (stop.status === "pending" || stop.status === "arrived")) {
                    before++;
                }
            }
        }

        document.getElementById("stops-before").textContent = mine ? String(before) : "—";

        const etaValue = document.getElementById("eta-value");
        const etaMeta = document.getElementById("eta-meta");
        const etaLabel = document.getElementById("eta-label");

        if (status === "delivered") {
            etaLabel.textContent = "Delivered";
            etaValue.textContent = "Done";
            etaMeta.textContent = "Your parcel has arrived.";
        } else if (mine && mine.eta_minutes !== null && status === "in_transit") {
            const arrival = new Date(Date.now() + (mine.eta_minutes + before * 5) * 60000);
            etaLabel.textContent = "Estimated arrival";
            etaValue.textContent = arrival.toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" });
            etaMeta.textContent = "About " + formatMinutes(mine.eta_minutes + before * 5) + " away · " + mine.remaining_km + " km by road";
        } else if (mine && (status === "assigned" || status === "dispatched")) {
            etaLabel.textContent = "Planned run";
            etaValue.textContent = formatMinutes(live.route.estimated_minutes);
            etaMeta.textContent = "Route by " + (live.route.algorithm === "astar" ? "A* search" : "Dijkstra") + " · " + live.route.total_km + " km total";
        }
    }

    function poll() {
        navixApi.get("tracking/parcel", { tracking_number: config.trackingNumber }).then(function (result) {
            if (!result.success) {
                return;
            }

            if (lastStatus !== null && result.status !== lastStatus) {
                showToast("Status update: " + formatStatus(result.status), "success");
            }

            lastStatus = result.status;
            renderStatus(result.status);

            if (result.events.length !== lastEventCount) {
                lastEventCount = result.events.length;
                renderEvents(result.events);
            }

            renderLive(result.live, result.status);
        });
    }

    if (config.live) {
        renderLive(config.live, null);
    } else {
        drawStaticPoints();
    }

    poll();
    setInterval(poll, 4000);
});
