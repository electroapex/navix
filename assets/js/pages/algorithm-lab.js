/*
| Algorithm Lab: draws the hub graph, runs Dijkstra + A* on the server and
| animates the order in which each algorithm popped hubs from its Min-Heap.
*/
document.addEventListener("DOMContentLoaded", function () {
    const map = createNavixMap("lab-map", 11);
    const form = document.getElementById("lab-form");
    const colors = { dijkstra: NAVIX_COLORS.primary, astar: NAVIX_COLORS.accent };
    let hubsById = {};
    let lastResult = null;
    let animationLayer = null;
    let animationTimer = null;

    navixApi.get("network/graph").then(function (result) {
        if (!result.success) {
            return;
        }

        const group = L.layerGroup().addTo(map);

        for (let index = 0; index < result.data.hubs.length; index++) {
            const hub = result.data.hubs[index];
            hubsById[hub.id] = hub;
            const marker = hub.is_depot ? L.marker([hub.lat, hub.lng], { icon: navixDepotIcon() }) : L.marker([hub.lat, hub.lng], { icon: navixHubIcon() });
            marker.addTo(group).bindTooltip(hub.name);
        }

        for (let index = 0; index < result.data.edges.length; index++) {
            const edge = result.data.edges[index];
            const from = hubsById[edge.from];
            const to = hubsById[edge.to];
            const weight = edge.traffic === "high" ? NAVIX_COLORS.danger : (edge.traffic === "medium" ? NAVIX_COLORS.slate : NAVIX_COLORS.success);
            L.polyline([[from.lat, from.lng], [to.lat, to.lng]], { color: weight, weight: 3, opacity: edge.active ? 0.45 : 0.12, dashArray: edge.active ? null : "4 6" })
                .addTo(group).bindTooltip(edge.from_name + " ↔ " + edge.to_name + ": " + edge.distance_km + " km, " + edge.traffic + " traffic");
        }

        map.fitBounds(group.getLayers().length ? L.featureGroup(group.getLayers()).getBounds() : map.getBounds(), { padding: [20, 20] });
    });

    function hubPath(ids) {
        const points = [];

        for (let index = 0; index < ids.length; index++) {
            points.push([hubsById[ids[index]].lat, hubsById[ids[index]].lng]);
        }

        return points;
    }

    function fillCard(name, result, winnerName) {
        const card = document.getElementById("card-" + name);
        const names = [];

        for (let index = 0; index < result.path.length; index++) {
            names.push(hubsById[result.path[index]].code);
        }

        card.classList.toggle("is-winner", winnerName === name);
        card.querySelector("dl").innerHTML =
            "<dt>Path</dt><dd>" + escapeHtml(names.join(" → ")) + "</dd>" +
            "<dt>Road distance</dt><dd>" + result.distance_km + " km</dd>" +
            "<dt>Drive time</dt><dd>" + result.minutes + " min</dd>" +
            "<dt>Hubs explored</dt><dd><b>" + result.explored.length + "</b></dd>" +
            "<dt>Heap push / pop</dt><dd>" + result.heap_pushes + " / " + result.heap_pops + "</dd>" +
            "<dt>Compute time</dt><dd>" + result.compute_ms + " ms</dd>";
    }

    function animate(name) {
        if (!lastResult) {
            return;
        }

        clearInterval(animationTimer);

        if (animationLayer) {
            map.removeLayer(animationLayer);
        }

        animationLayer = L.layerGroup().addTo(map);
        const result = lastResult.results[name];
        let step = 0;

        animationTimer = setInterval(function () {
            if (step < result.explored.length) {
                const hub = hubsById[result.explored[step]];
                L.circleMarker([hub.lat, hub.lng], { radius: 13, color: colors[name], fillColor: colors[name], fillOpacity: 0.35, weight: 2 })
                    .addTo(animationLayer).bindTooltip("#" + (step + 1) + " " + hub.name, { permanent: false });
                document.getElementById("lab-caption").textContent = (name === "astar" ? "A*" : "Dijkstra") + " popped hub " + (step + 1) + " of " + result.explored.length + ": " + hub.name;
                step++;
                return;
            }

            clearInterval(animationTimer);
            L.polyline(hubPath(result.path), { color: colors[name], weight: 7, opacity: 0.95 }).addTo(animationLayer);
            document.getElementById("lab-caption").textContent = (name === "astar" ? "A*" : "Dijkstra") + " found " + result.distance_km + " km after exploring " + result.explored.length + " hubs.";
        }, 260);
    }

    form.addEventListener("submit", function (event) {
        event.preventDefault();
        const from = document.getElementById("lab-from").value;
        const to = document.getElementById("lab-to").value;
        const mode = form.querySelector('input[name="lab-mode"]:checked').value;

        if (!from || !to || from === to) {
            showToast("Choose two different hubs.", "error");
            return;
        }

        navixApi.get("network/compare", { from: from, to: to, mode: mode }).then(function (result) {
            if (!result.success) {
                showToast(result.message, "error");
                return;
            }

            lastResult = result;
            const dijkstra = result.results.dijkstra;
            const astar = result.results.astar;
            const winner = astar.explored.length < dijkstra.explored.length ? "astar" : (astar.explored.length > dijkstra.explored.length ? "dijkstra" : "");

            fillCard("dijkstra", dijkstra, winner);
            fillCard("astar", astar, winner);
            animate(document.querySelector('input[name="lab-show"]:checked').value);
        });
    });

    const showInputs = document.querySelectorAll('input[name="lab-show"]');

    for (let index = 0; index < showInputs.length; index++) {
        showInputs[index].addEventListener("change", function (event) {
            animate(event.target.value);
        });
    }
});
