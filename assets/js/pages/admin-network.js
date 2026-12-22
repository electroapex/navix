/*
| Admin road network: draw the graph and save traffic / closed roads.
*/
document.addEventListener("DOMContentLoaded", function () {
    const map = createNavixMap("network-map", 11);

    navixApi.get("network/graph").then(function (result) {
        if (!result.success) {
            return;
        }

        const byId = {};
        const group = L.featureGroup().addTo(map);

        for (let index = 0; index < result.data.hubs.length; index++) {
            const hub = result.data.hubs[index];
            byId[hub.id] = hub;
            L.marker([hub.lat, hub.lng], { icon: hub.is_depot ? navixDepotIcon() : navixHubIcon() }).addTo(group).bindTooltip(hub.code + " · " + hub.name);
        }

        for (let index = 0; index < result.data.edges.length; index++) {
            const edge = result.data.edges[index];
            const color = edge.traffic === "high" ? NAVIX_COLORS.danger : (edge.traffic === "medium" ? NAVIX_COLORS.slate : NAVIX_COLORS.success);
            L.polyline([[byId[edge.from].lat, byId[edge.from].lng], [byId[edge.to].lat, byId[edge.to].lng]], {
                color: color, weight: 4, opacity: edge.active ? 0.75 : 0.25, dashArray: edge.active ? null : "6 8"
            }).addTo(group).bindTooltip(edge.from_name + " ↔ " + edge.to_name + " · " + edge.distance_km + " km · " + edge.speed_kmh + " km/h");
        }

        map.fitBounds(group.getBounds(), { padding: [20, 20] });
    });

    document.addEventListener("click", function (event) {
        const button = event.target.closest("[data-edge-save]");

        if (!button) {
            return;
        }

        const row = button.closest("[data-edge]");

        navixApi.post("network/edge", {
            edge_id: row.getAttribute("data-edge"),
            traffic: row.querySelector("[data-edge-traffic]").value,
            active: row.querySelector("[data-edge-active]").checked
        }).then(function (result) {
            showToast(result.message, result.success ? "success" : "error");
        });
    });
});
