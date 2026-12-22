/*
|--------------------------------------------------------------------------
| DRIVER - today's route, live location pings, stop actions
|--------------------------------------------------------------------------
| Two location sources:
|   "sim"  drives a virtual van along the optimised road path (demo / lab)
|   "gps"  uses navigator.geolocation from the driver's phone
| Either way the position is POSTed to the driver/ping API route so the
| customer, dispatcher and admin maps update live.
*/

document.addEventListener("DOMContentLoaded", function () {
    const config = NAVIX_CONFIG;

    /* |---- No route: only the availability buttons ----| */
    const availabilityButtons = document.querySelectorAll("[data-availability]");

    for (let index = 0; index < availabilityButtons.length; index++) {
        availabilityButtons[index].addEventListener("click", function (event) {
            const value = event.currentTarget.getAttribute("data-availability");

            navixApi.post("driver/availability", { availability: value }).then(function (result) {
                showToast(result.message, result.success ? "success" : "error");

                if (result.success) {
                    setTimeout(function () { window.location.reload(); }, 600);
                }
            });
        });
    }

    if (!config.current) {
        return;
    }

    const map = createNavixMap("driver-map", 12);
    const stopList = document.getElementById("stop-list");
    const startButton = document.getElementById("start-route");
    const driveControls = document.getElementById("drive-controls");
    const driveToggle = document.getElementById("drive-toggle");
    const speedInput = document.getElementById("sim-speed");
    const liveBadge = document.getElementById("live-badge");

    let live = config.current;
    let layers = {};
    let dense = [];            // densified path points [[lat,lng], ...]
    let vertexToDense = [];    // path vertex index -> dense index
    let simIndex = 0;          // where the virtual van is on `dense`
    let simTimer = null;
    let pingTimer = null;
    let gpsWatch = null;
    let currentPosition = null;
    let activeStopId = null;

    /* |---- GEOMETRY ----| */
    function distanceKm(a, b) {
        const rad = Math.PI / 180;
        const dLat = (b[0] - a[0]) * rad;
        const dLng = (b[1] - a[1]) * rad;
        const h = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(a[0] * rad) * Math.cos(b[0] * rad) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return 2 * 6371 * Math.asin(Math.sqrt(h));
    }

    // Split each road segment into ~40 m steps so the van moves smoothly.
    function densify(path) {
        dense = [];
        vertexToDense = [];

        for (let index = 0; index < path.length; index++) {
            if (index === 0) {
                vertexToDense.push(0);
                dense.push(path[0]);
                continue;
            }

            const from = path[index - 1];
            const to = path[index];
            const steps = Math.max(1, Math.ceil(distanceKm(from, to) / 0.04));

            for (let step = 1; step <= steps; step++) {
                const t = step / steps;
                dense.push([from[0] + (to[0] - from[0]) * t, from[1] + (to[1] - from[1]) * t]);
            }

            vertexToDense.push(dense.length - 1);
        }
    }

    function nearestDenseIndex(position) {
        let best = 0;
        let bestDistance = Infinity;

        for (let index = 0; index < dense.length; index++) {
            const d = distanceKm(dense[index], position);

            if (d < bestDistance) {
                bestDistance = d;
                best = index;
            }
        }

        return best;
    }

    function nextOpenStop() {
        for (let index = 0; index < live.stops.length; index++) {
            const stop = live.stops[index];

            if (stop.status === "pending" || stop.status === "arrived") {
                return stop;
            }
        }

        return null;
    }

    /* |---- RENDER ----| */
    function renderStops() {
        const next = nextOpenStop();
        let html = "";

        for (let index = 0; index < live.stops.length; index++) {
            const stop = live.stops[index];
            const isNext = next && next.id === stop.id;
            const done = stop.status === "completed" || stop.status === "failed";
            let meta = "";

            if (done) {
                meta = '<span class="pill pill--' + stop.status + '">' + (stop.status === "completed" ? "Delivered" : "Failed") + "</span>";
            } else if (stop.remaining_km !== null) {
                meta = "<b>" + stop.remaining_km + " km</b>" + formatMinutes(stop.eta_minutes);
            }

            html += '<li class="stop is-' + stop.status + (isNext ? " is-next" : "") + '">' +
                '<span class="stop__num">' + stop.order + "</span>" +
                "<div><strong>" + escapeHtml(stop.receiver_name) + " · " + escapeHtml(stop.tracking_number) + "</strong>" +
                "<small>" + escapeHtml(stop.address) + "</small>" +
                "<small>" + escapeHtml(stop.hub_name) + (stop.priority !== "normal" ? " · " + escapeHtml(stop.priority.toUpperCase()) : "") +
                (Number(stop.cod_amount) > 0 ? ' · <b style="color:var(--amber)">COD Rs ' + Number(stop.cod_amount).toLocaleString() + "</b>" : "") + "</small></div>" +
                '<div class="stop__meta">' + meta + "</div>";

            if (isNext && live.route.status === "in_progress") {
                html += '<div class="stop__actions">' +
                    '<button class="btn btn--success btn--sm" type="button" data-deliver="' + stop.id + '">Delivered</button>' +
                    '<button class="btn btn--danger btn--sm" type="button" data-fail="' + stop.id + '">Failed</button>' +
                    '<a class="btn btn--ghost btn--sm" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=' + stop.lat + "," + stop.lng + '">Open in Maps</a>' +
                    "</div>";
            }

            html += "</li>";
        }

        stopList.innerHTML = html;

        const nextStat = document.getElementById("stat-next");
        const nextHint = document.getElementById("stat-next-hint");

        if (next && next.remaining_km !== null) {
            nextStat.textContent = next.remaining_km + " km";
            nextHint.textContent = "Stop " + next.order + " · ~" + formatMinutes(next.eta_minutes);
        } else if (!next) {
            nextStat.textContent = "Done";
            nextHint.textContent = "All stops closed";
        }

        document.getElementById("stat-done").textContent = live.done_count + " / " + live.stops.length;
        const percent = live.stops.length > 0 ? Math.round((live.done_count / live.stops.length) * 100) : 0;
        document.getElementById("route-progress").style.width = percent + "%";
        liveBadge.classList.toggle("hidden", live.route.status !== "in_progress");
    }

    function render() {
        // The van marker is driven locally (simulation / GPS), not by the server echo.
        layers = drawLiveRoute(map, layers, live, { skipVan: true });

        renderStops();
        startButton.classList.toggle("hidden", live.route.status !== "dispatched");
        driveControls.classList.toggle("hidden", live.route.status !== "in_progress");
        document.getElementById("drive-status").textContent = "Route is " + live.route.status.replace("_", " ");
    }

    function refresh() {
        return navixApi.get("driver/current").then(function (result) {
            if (!result.success) {
                return;
            }

            if (!result.data) {
                stopSimulation();
                showToast("Route completed. Great job!", "success");
                setTimeout(function () { window.location.reload(); }, 1500);
                return;
            }

            live = result.data;
            render();
        });
    }

    /* |---- LOCATION PINGS ----| */
    function sendPing(source) {
        if (!currentPosition) {
            return;
        }

        navixApi.post("driver/ping", {
            lat: currentPosition[0],
            lng: currentPosition[1],
            speed: source === "simulation" ? 28 * Number(speedInput.value) : 0,
            source: source
        }).then(function (result) {
            if (result.success && result.arrived_stop_id) {
                showToast("You have arrived at the next stop.", "success");
                refresh();
            }
        });
    }

    function moveVan(position) {
        currentPosition = position;

        if (layers.van) {
            layers.van.setLatLng(position);
        } else {
            layers.van = L.marker(position, { icon: navixVanIcon(), zIndexOffset: 1000 }).addTo(map);
        }
    }

    /* |---- SIMULATION ----| */
    function simulationTick() {
        const next = nextOpenStop();

        if (!next) {
            stopSimulation();
            return;
        }

        const target = vertexToDense[next.path_index];

        if (simIndex >= target) {
            moveVan(dense[target]);
            sendPing("simulation");
            pauseSimulation("Arrived at stop " + next.order + ". Mark it delivered or failed to continue.");
            return;
        }

        simIndex = Math.min(target, simIndex + Number(speedInput.value));
        moveVan(dense[simIndex]);
    }

    function startSimulation() {
        if (simTimer) {
            return;
        }

        simTimer = setInterval(simulationTick, 400);
        pingTimer = setInterval(function () { sendPing("simulation"); }, 2000);
        driveToggle.innerHTML = "Pause";
    }

    function pauseSimulation(message) {
        clearInterval(simTimer);
        clearInterval(pingTimer);
        simTimer = null;
        pingTimer = null;
        driveToggle.innerHTML = "Drive";

        if (message) {
            showToast(message, "info");
        }
    }

    function stopSimulation() {
        pauseSimulation(null);

        if (gpsWatch !== null) {
            navigator.geolocation.clearWatch(gpsWatch);
            gpsWatch = null;
        }
    }

    /* |---- REAL GPS ----| */
    function startGps() {
        if (!("geolocation" in navigator)) {
            showToast("This device has no GPS access.", "error");
            return;
        }

        let lastSent = 0;

        gpsWatch = navigator.geolocation.watchPosition(function (position) {
            moveVan([position.coords.latitude, position.coords.longitude]);

            if (Date.now() - lastSent > 3000) {
                lastSent = Date.now();
                sendPing("gps");
            }
        }, function () {
            showToast("Location permission denied. Switch to simulation.", "error");
        }, { enableHighAccuracy: true, maximumAge: 2000 });

        showToast("Sharing your phone location live.", "success");
    }

    function currentMode() {
        return document.querySelector('input[name="drive-mode"]:checked').value;
    }

    driveToggle.addEventListener("click", function () {
        if (currentMode() === "gps") {
            if (gpsWatch === null) {
                startGps();
                driveToggle.innerHTML = "Stop GPS";
            } else {
                stopSimulation();
                driveToggle.innerHTML = "Drive";
            }
            return;
        }

        if (simTimer) {
            pauseSimulation(null);
        } else {
            startSimulation();
        }
    });

    const modeInputs = document.querySelectorAll('input[name="drive-mode"]');

    for (let index = 0; index < modeInputs.length; index++) {
        modeInputs[index].addEventListener("change", function () {
            stopSimulation();
            driveToggle.innerHTML = currentMode() === "gps" ? "Share GPS" : "Drive";
        });
    }

    speedInput.addEventListener("input", function () {
        document.getElementById("speed-label").textContent = speedInput.value + "x";
    });

    /* |---- ACTIONS ----| */
    startButton.addEventListener("click", function () {
        startButton.disabled = true;

        navixApi.post("driver/start", { route_id: live.route.id }).then(function (result) {
            startButton.disabled = false;
            showToast(result.message, result.success ? "success" : "error");

            if (result.success) {
                refresh().then(function () {
                    simIndex = 0;
                    moveVan(dense[0]);
                    startSimulation();
                });
            }
        });
    });

    stopList.addEventListener("click", function (event) {
        const deliverButton = event.target.closest("[data-deliver]");
        const failButton = event.target.closest("[data-fail]");

        if (deliverButton) {
            activeStopId = Number(deliverButton.getAttribute("data-deliver"));
            const stop = live.stops.find(function (item) { return item.id === activeStopId; });
            document.getElementById("deliver-summary").textContent = stop.tracking_number + " for " + stop.receiver_name;
            document.getElementById("recipient_name").value = stop.receiver_name;

            // Delivery code field (hide if the parcel has no OTP).
            document.getElementById("deliver-otp-field").style.display = stop.otp_required ? "" : "none";
            document.getElementById("deliver_otp").value = "";

            // COD confirmation (show only when cash is due).
            const codField = document.getElementById("deliver-cod-field");
            const codBox = document.getElementById("cod_collected");
            if (Number(stop.cod_amount) > 0) {
                codField.style.display = "";
                codBox.checked = false;
                document.getElementById("deliver-cod-amount").textContent = "Rs " + Number(stop.cod_amount).toLocaleString();
            } else {
                codField.style.display = "none";
                codBox.checked = false;
            }

            document.getElementById("deliver-modal").showModal();
        }

        if (failButton) {
            activeStopId = Number(failButton.getAttribute("data-fail"));
            document.getElementById("fail-modal").showModal();
        }
    });

    function afterStopClosed(result) {
        showToast(result.message, result.success ? "success" : "error");

        if (result.success) {
            refresh().then(function () {
                if (currentMode() === "sim" && nextOpenStop()) {
                    startSimulation();
                }
            });
        }
    }

    document.getElementById("deliver-form").addEventListener("submit", function () {
        navixApi.post("driver/complete", {
            stop_id: activeStopId,
            recipient_name: document.getElementById("recipient_name").value,
            otp: document.getElementById("deliver_otp").value,
            cod_collected: document.getElementById("cod_collected").checked
        }).then(function (result) {
            if (result.success) {
                document.getElementById("deliver-modal").close();
            }
            afterStopClosed(result);
        });
    });

    document.getElementById("fail-form").addEventListener("submit", function () {
        navixApi.post("driver/fail", {
            stop_id: activeStopId,
            reason: document.getElementById("fail_reason").value
        }).then(afterStopClosed);
    });

    /* |---- BOOT ----| */
    densify(live.path);
    render();

    if (live.position && live.route.status === "in_progress") {
        simIndex = nearestDenseIndex([live.position.lat, live.position.lng]);
        moveVan(dense[simIndex]);
    } else if (dense.length > 0) {
        currentPosition = dense[0];
    }

    setInterval(refresh, 6000);

    window.addEventListener("beforeunload", stopSimulation);
});
