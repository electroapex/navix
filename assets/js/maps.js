/*
|--------------------------------------------------------------------------
| NAVIX MAP HELPERS (Leaflet 1.9, vendored)
|--------------------------------------------------------------------------
| createNavixMap(elementId)                 -> L.Map centred on Lahore
| navixDepotIcon() / navixStopIcon(n, st)   -> L.divIcon markers
| navixVanIcon()                            -> pulsing van marker
| drawLiveRoute(map, layers, live)          -> draws path/trail/stops/van
| animateMarker(marker, toLatLng, ms)       -> smooth van movement
*/

const NAVIX_LAHORE = [31.5, 74.32];
const NAVIX_VAN_SVG = '<svg viewBox="0 0 24 24"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/></svg>';

function createNavixMap(elementId, zoom) {
    const element = document.getElementById(elementId);

    if (!element || typeof L === "undefined") {
        return null;
    }

    const map = L.map(element, { zoomControl: true, scrollWheelZoom: false }).setView(NAVIX_LAHORE, zoom || 12);

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 18,
        attribution: "&copy; OpenStreetMap contributors"
    }).addTo(map);

    element.addEventListener("click", function () {
        map.scrollWheelZoom.enable();
    });

    return map;
}

function navixDepotIcon() {
    return L.divIcon({ className: "", html: '<div class="map-depot">HQ</div>', iconSize: [34, 34], iconAnchor: [17, 17] });
}

function navixHubIcon() {
    return L.divIcon({ className: "", html: '<div class="map-hub"></div>', iconSize: [12, 12], iconAnchor: [6, 6] });
}

function navixStopIcon(number, status, isMine) {
    const css = isMine ? "mine" : status;
    const size = isMine ? 36 : 30;
    return L.divIcon({
        className: "",
        html: '<div class="map-pin map-pin--' + css + '"><span>' + number + "</span></div>",
        iconSize: [size, size],
        iconAnchor: [size / 2, size]
    });
}

function navixVanIcon() {
    return L.divIcon({ className: "", html: '<div class="map-van">' + NAVIX_VAN_SVG + "</div>", iconSize: [42, 42], iconAnchor: [21, 21] });
}

/*
| Smoothly slide a marker to a new position (ease in/out).
*/
function animateMarker(marker, target, duration) {
    const start = marker.getLatLng();
    const end = L.latLng(target);
    const startTime = performance.now();

    function step(now) {
        const progress = Math.min(1, (now - startTime) / duration);
        const eased = progress < 0.5 ? 2 * progress * progress : 1 - Math.pow(-2 * progress + 2, 2) / 2;
        marker.setLatLng([
            start.lat + (end.lat - start.lat) * eased,
            start.lng + (end.lng - start.lng) * eased
        ]);

        if (progress < 1) {
            requestAnimationFrame(step);
        }
    }

    requestAnimationFrame(step);
}

/*
| Draw (or update) a live route. `layers` keeps the Leaflet objects between
| polls so only the van marker and statuses change on refresh.
*/
function drawLiveRoute(map, layers, live, options) {
    const settings = options || {};

    if (!map || !live) {
        return layers;
    }

    if (!layers.path && live.path.length > 1) {
        layers.path = L.polyline(live.path, { color: settings.color || "#176BFF", weight: 5, opacity: 0.85 }).addTo(map);
        layers.pathGlow = L.polyline(live.path, { color: settings.color || "#176BFF", weight: 12, opacity: 0.15 }).addTo(map);
        layers.depot = L.marker(live.path[0], { icon: navixDepotIcon() }).addTo(map).bindPopup("<b>Navix Central Depot</b>");

        if (settings.fit !== false) {
            map.fitBounds(layers.path.getBounds(), { padding: [40, 40] });
        }
    }

    if (layers.trail) {
        layers.trail.setLatLngs(live.trail);
    } else {
        layers.trail = L.polyline(live.trail, { color: "#10B981", weight: 4, opacity: 0.9, dashArray: "2 8" }).addTo(map);
    }

    if (!layers.stops) {
        layers.stops = {};
    }

    for (let index = 0; index < live.stops.length; index++) {
        const stop = live.stops[index];
        const icon = navixStopIcon(stop.order, stop.status, stop.is_mine);
        let popup = "<b>Stop " + stop.order + "</b><br>" + escapeHtml(stop.hub_name);

        if (stop.receiver_name) {
            popup += "<br>" + escapeHtml(stop.receiver_name) + " · " + escapeHtml(stop.tracking_number);
        }

        if (stop.is_mine) {
            popup = "<b>Your parcel</b><br>" + escapeHtml(stop.hub_name);
        }

        if (layers.stops[stop.id]) {
            layers.stops[stop.id].setIcon(icon);
        } else {
            layers.stops[stop.id] = L.marker([stop.lat, stop.lng], { icon: icon }).addTo(map).bindPopup(popup);
        }
    }

    if (live.position && !settings.skipVan) {
        const latLng = [live.position.lat, live.position.lng];

        if (layers.van) {
            animateMarker(layers.van, latLng, settings.animateMs || 1800);
        } else {
            layers.van = L.marker(latLng, { icon: navixVanIcon(), zIndexOffset: 1000 }).addTo(map)
                .bindPopup("<b>" + escapeHtml(live.route.driver_name || "Driver") + "</b><br>" + escapeHtml(live.route.vehicle));
        }
    }

    return layers;
}

function clearLiveRoute(map, layers) {
    const keys = ["path", "pathGlow", "depot", "trail", "van"];

    for (let index = 0; index < keys.length; index++) {
        if (layers[keys[index]]) {
            map.removeLayer(layers[keys[index]]);
        }
    }

    if (layers.stops) {
        for (const id in layers.stops) {
            map.removeLayer(layers.stops[id]);
        }
    }

    return {};
}

function formatMinutes(minutes) {
    if (minutes === null || minutes === undefined) {
        return "—";
    }

    if (minutes < 60) {
        return minutes + " min";
    }

    return Math.floor(minutes / 60) + " h " + (minutes % 60) + " min";
}
