/*
| Live fleet map (dispatcher + admin): every active route, polled every 5 s.
*/
document.addEventListener("DOMContentLoaded", function () {
    const config = NAVIX_CONFIG;
    const map = createNavixMap(config.fleetMapId, 12);
    const list = document.getElementById(config.fleetListId);
    const caption = document.getElementById("fleet-caption");
    const colors = [NAVIX_COLORS.primary, NAVIX_COLORS.info, NAVIX_COLORS.accent, NAVIX_COLORS.success, NAVIX_COLORS.danger, "#2F6B5A"];
    let routeLayers = {};
    let firstFit = true;
    let depotDrawn = false;

    function render(fleet) {
        const seen = {};
        let bounds = null;
        let html = "";

        for (let index = 0; index < fleet.length; index++) {
            const live = fleet[index];
            const id = live.route.id;
            seen[id] = true;

            routeLayers[id] = drawLiveRoute(map, routeLayers[id] || {}, live, { color: colors[index % colors.length], fit: false, animateMs: 3000 });

            if (routeLayers[id].path) {
                bounds = bounds ? bounds.extend(routeLayers[id].path.getBounds()) : routeLayers[id].path.getBounds();
            }

            const percent = live.stops.length > 0 ? Math.round((live.done_count / live.stops.length) * 100) : 0;
            const statusLabel = live.is_live ? '<span class="pill pill--live">LIVE</span>' : '<span class="pill pill--' + live.route.status.replace("_", "-") + '">' + escapeHtml(live.route.status.replace("_", " ")) + "</span>";

            html += '<div class="stop" style="cursor:pointer" data-focus="' + id + '">' +
                '<span class="stop__num" style="background:' + colors[index % colors.length] + ';color:#fff">' + (index + 1) + "</span>" +
                "<div><strong>" + escapeHtml(live.route.driver_name || "Driver") + "</strong><small>" + escapeHtml(live.route.name) + " · " + escapeHtml(live.route.vehicle) + "</small>" +
                '<div class="progress" style="margin-top:8px"><span style="width:' + percent + '%"></span></div></div>' +
                '<div class="stop__meta">' + statusLabel + "<b>" + live.done_count + "/" + live.stops.length + "</b></div></div>";
        }

        for (const id in routeLayers) {
            if (!seen[id]) {
                clearLiveRoute(map, routeLayers[id]);
                delete routeLayers[id];
            }
        }

        if (list) {
            list.innerHTML = fleet.length === 0 ? '<div class="empty"><strong>No vans on the road</strong><span>Dispatched routes will appear here.</span></div>' : html;
        }

        if (caption) {
            caption.textContent = fleet.length + " active route" + (fleet.length === 1 ? "" : "s") + " · updated " + new Date().toLocaleTimeString();
        }

        if (bounds && firstFit) {
            map.fitBounds(bounds, { padding: [40, 40] });
            firstFit = false;
        }

        if (!depotDrawn && fleet.length === 0) {
            depotDrawn = true;
            L.marker([31.4697, 74.339], { icon: navixDepotIcon() }).addTo(map).bindPopup("Navix Central Depot");
        }
    }

    if (list) {
        list.addEventListener("click", function (event) {
            const item = event.target.closest("[data-focus]");

            if (item && routeLayers[item.getAttribute("data-focus")]) {
                const layers = routeLayers[item.getAttribute("data-focus")];

                if (layers.van) {
                    map.setView(layers.van.getLatLng(), 14);
                    layers.van.openPopup();
                } else if (layers.path) {
                    map.fitBounds(layers.path.getBounds());
                }
            }
        });
    }

    function poll() {
        navixApi.get("tracking/fleet").then(function (result) {
            if (result.success) {
                render(result.data);
            }
        });
    }

    poll();
    setInterval(poll, 5000);
});
