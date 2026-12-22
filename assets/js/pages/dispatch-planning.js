/*
| Dispatcher route planner: preview (server optimiser) then create.
*/
document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("plan-form");
    const previewButton = document.getElementById("preview-btn");
    const createButton = document.getElementById("create-btn");
    const driverSelect = form.elements.driver_id;
    const vehicleSelect = form.elements.vehicle_id;
    const capacityNote = document.getElementById("capacity-note");
    const map = createNavixMap("plan-map", 12);
    let previewLayer = null;
    let networkLayer = null;
    let lastPreviewKey = "";
    let previewRequestId = 0;

    function checkedValues(name) {
        const values = [];
        const inputs = form.querySelectorAll('input[name="' + name + '"]:checked');

        for (let index = 0; index < inputs.length; index++) {
            values.push(inputs[index].value);
        }

        return values;
    }

    function radioValue(name) {
        const input = form.querySelector('input[name="' + name + '"]:checked');
        return input ? input.value : "";
    }

    function payload() {
        return {
            parcel_ids: checkedValues("parcel_ids"),
            algorithm: radioValue("algorithm"),
            optimize_by: radioValue("optimize_by"),
            driver_id: form.elements.driver_id.value,
            vehicle_id: form.elements.vehicle_id.value,
            dispatch_now: document.getElementById("dispatch_now").checked
        };
    }

    function previewKey() {
        const data = payload();
        return data.parcel_ids.join(",") + "|" + data.algorithm + "|" + data.optimize_by;
    }

    function formatLabel(value) {
        return String(value || "").replace(/_/g, " ").replace(/\b\w/g, function (letter) {
            return letter.toUpperCase();
        });
    }

    function optionCapacity(select) {
        const option = select.options[select.selectedIndex];

        if (!option || !option.dataset.capacity) {
            return 0;
        }

        return Number(option.dataset.capacity);
    }

    /*
     * The route can only carry as many parcels as the smaller of the driver
     * and vehicle capacities. Zero means "not chosen yet".
     */
    function capacityState() {
        const parcels = checkedValues("parcel_ids").length;
        const driverCapacity = optionCapacity(driverSelect);
        const vehicleCapacity = optionCapacity(vehicleSelect);
        let limit = 0;

        if (driverCapacity > 0 && vehicleCapacity > 0) {
            limit = Math.min(driverCapacity, vehicleCapacity);
        } else if (driverCapacity > 0) {
            limit = driverCapacity;
        } else if (vehicleCapacity > 0) {
            limit = vehicleCapacity;
        }

        return {
            parcels: parcels,
            driver: driverCapacity,
            vehicle: vehicleCapacity,
            limit: limit,
            overCapacity: limit > 0 && parcels > limit
        };
    }

    function updateCapacity() {
        const state = capacityState();
        let message = "Select parcels, a driver and a vehicle to see the available capacity.";
        let tone = "alert--info";

        if (state.parcels > 0 && state.driver === 0 && state.vehicle === 0) {
            message = state.parcels + " parcels selected. Choose a driver and a vehicle to check capacity.";
        } else if (state.parcels > 0 && state.driver === 0) {
            message = state.parcels + " parcels selected. Choose a driver to check capacity.";
        } else if (state.parcels > 0 && state.vehicle === 0) {
            message = state.parcels + " parcels selected. Choose a vehicle to check capacity.";
        } else if (state.limit > 0 && state.overCapacity) {
            message = "Over capacity: " + state.parcels + " parcels selected but this combination can carry only " + state.limit + ".";
            tone = "alert--error";
        } else if (state.limit > 0) {
            message = state.parcels + " of " + state.limit + " parcels · driver " + state.driver + " · vehicle " + state.vehicle + ".";
        }

        capacityNote.textContent = message;
        capacityNote.className = "alert " + tone;
        capacityNote.dataset.overCapacity = state.overCapacity ? "1" : "0";

        return state;
    }

    /* Pick the smallest free vehicle that fits, else the largest free one. */
    function pickVehicle() {
        let best = null;
        let largest = null;
        const parcels = checkedValues("parcel_ids").length;

        for (let index = 0; index < vehicleSelect.options.length; index++) {
            const option = vehicleSelect.options[index];

            if (option.value === "" || option.disabled) {
                continue;
            }

            const capacity = Number(option.dataset.capacity || 0);

            if (!largest || capacity > Number(largest.dataset.capacity || 0)) {
                largest = option;
            }

            if (capacity >= parcels && (!best || capacity < Number(best.dataset.capacity || 0))) {
                best = option;
            }
        }

        const choice = best || largest;

        if (choice) {
            vehicleSelect.value = choice.value;
        }

        return choice;
    }

    function updateCount() {
        document.getElementById("selected-count").textContent = checkedValues("parcel_ids").length;
        const state = updateCapacity();
        createButton.disabled = previewKey() !== lastPreviewKey || state.overCapacity;
    }

    // Faint road network in the background so the graph is visible.
    navixApi.get("network/graph").then(function (result) {
        if (!result.success || !map) {
            return;
        }

        networkLayer = L.layerGroup().addTo(map);
        const byId = {};

        for (let index = 0; index < result.data.hubs.length; index++) {
            const hub = result.data.hubs[index];
            byId[hub.id] = hub;

            if (!hub.is_depot) {
                L.marker([hub.lat, hub.lng], { icon: navixHubIcon() }).addTo(networkLayer).bindTooltip(hub.name);
            }
        }

        for (let index = 0; index < result.data.edges.length; index++) {
            const edge = result.data.edges[index];
            L.polyline([[byId[edge.from].lat, byId[edge.from].lng], [byId[edge.to].lat, byId[edge.to].lng]], {
                color: NAVIX_COLORS.slate, weight: 2, opacity: 0.4
            }).addTo(networkLayer);
        }

        if (!previewLayer) {
            map.fitBounds(L.featureGroup(networkLayer.getLayers()).getBounds(), { padding: [20, 20] });
        }
    });

    function renderPreview(plan) {
        if (previewLayer) {
            map.removeLayer(previewLayer);
        }

        previewLayer = L.layerGroup().addTo(map);
        const line = L.polyline(plan.path, { color: NAVIX_COLORS.primary, weight: 5, opacity: 0.9 }).addTo(previewLayer);
        L.marker(plan.path[0], { icon: navixDepotIcon() }).addTo(previewLayer).bindPopup("Navix Central Depot");

        let html = '<li class="stop"><span class="stop__num">HQ</span><div><strong>' + escapeHtml(plan.depot.name) + "</strong><small>Start</small></div><div></div></li>";

        for (let index = 0; index < plan.stop_list.length; index++) {
            const stop = plan.stop_list[index];
            L.marker([stop.lat, stop.lng], { icon: navixStopIcon(stop.order, "pending") }).addTo(previewLayer)
                .bindPopup("<b>Stop " + stop.order + "</b><br>" + escapeHtml(stop.hub_name) + "<br>" + escapeHtml(stop.tracking_number));

            const priorityPill = stop.priority
                ? '<span class="pill pill--' + escapeHtml(stop.priority) + '">' + escapeHtml(formatLabel(stop.priority)) + "</span>"
                : "";

            html += '<li class="stop"><span class="stop__num">' + stop.order + "</span><div><strong>" + escapeHtml(stop.hub_name) +
                "</strong><small>" + escapeHtml(stop.tracking_number) + " · " + escapeHtml(stop.receiver_name) + "</small></div>" +
                '<div class="stop__meta">' + priorityPill + "<b>+" + stop.leg_distance_km + " km</b></div></li>";
        }

        map.fitBounds(line.getBounds(), { padding: [40, 40] });
        document.getElementById("preview-stops").innerHTML = html;

        const saving = plan.greedy_cost > 0 ? Math.round(((plan.greedy_cost - plan.optimized_cost) / plan.greedy_cost) * 1000) / 10 : 0;

        // Vehicle utilization vs the selected vehicle's capacity (parcels).
        const vehicleSelect = form.elements.vehicle_id;
        const capLabel = vehicleSelect.options[vehicleSelect.selectedIndex] ? vehicleSelect.options[vehicleSelect.selectedIndex].text : "";
        const capMatch = capLabel.match(/cap (\d+)/);
        const capacity = capMatch ? Number(capMatch[1]) : 0;
        const utilPct = capacity > 0 ? Math.round((plan.parcel_count / capacity) * 100) : 0;
        const utilText = capacity > 0 ? utilPct + "% (" + plan.parcel_count + "/" + capacity + ")" : plan.parcel_count + " parcels (pick a vehicle)";

        const values = [
            plan.total_km + " km",
            formatMinutes(plan.estimated_minutes),
            plan.nodes_explored,
            plan.heap_operations,
            plan.searches_run + " × " + (plan.algorithm === "astar" ? "A*" : "Dijkstra"),
            plan.compute_ms + " ms",
            saving + "% vs greedy",
            plan.parcel_count + " · " + plan.total_weight + " kg",
            utilText,
            "Rs " + Number(plan.total_cod || 0).toLocaleString()
        ];
        const cells = document.querySelectorAll("#metrics dd");

        for (let index = 0; index < cells.length; index++) {
            if (values[index] !== undefined) {
                cells[index].textContent = values[index];
            }
        }

        // Colour the utilization cell if over capacity.
        const utilCell = document.getElementById("metric-util");
        if (utilCell) {
            utilCell.style.color = capacity > 0 && plan.parcel_count > capacity ? "var(--red)" : "";
        }

        document.getElementById("preview-caption").textContent =
            plan.stop_list.length + " stops · " + (plan.algorithm === "astar" ? "A* search" : "Dijkstra") + " · optimised by " + plan.optimize_by;
    }

    function requestPreview() {
        const data = payload();

        if (data.parcel_ids.length === 0) {
            showToast("Select at least one parcel.", "error");
            return;
        }

        // Only the newest request may paint the map: an older response that
        // arrives late must not overwrite the current algorithm's preview.
        const requestId = ++previewRequestId;
        previewButton.disabled = true;

        navixApi.post("dispatch/preview", data).then(function (plan) {
            if (requestId !== previewRequestId) {
                return;
            }

            previewButton.disabled = false;

            if (!plan.success) {
                showToast(plan.message, "error");
                return;
            }

            lastPreviewKey = previewKey();
            createButton.disabled = updateCapacity().overCapacity;
            renderPreview(plan);
        });
    }

    previewButton.addEventListener("click", requestPreview);

    /*
     * Switching algorithm (Dijkstra / A*) or "optimise by" must refresh the
     * live preview immediately, otherwise the map keeps showing the route
     * computed with the previous settings.
     */
    form.addEventListener("change", function (event) {
        const target = event.target;

        if (!target || (target.name !== "algorithm" && target.name !== "optimize_by")) {
            return;
        }

        if (lastPreviewKey !== "") {
            requestPreview();
        }
    });

    form.addEventListener("submit", function (event) {
        event.preventDefault();
        const data = payload();

        if (data.parcel_ids.length === 0) {
            showToast("Select at least one parcel.", "error");
            return;
        }

        if (!data.driver_id) {
            showToast("Choose a driver.", "error");
            return;
        }

        if (!data.vehicle_id) {
            showToast("Choose a vehicle.", "error");
            return;
        }

        const state = updateCapacity();

        if (state.overCapacity) {
            showToast("Too many parcels for this driver and vehicle (max " + state.limit + ").", "error");
            return;
        }

        createButton.disabled = true;

        navixApi.post("dispatch/create", data).then(function (result) {
            showToast(result.message, result.success ? "success" : "error");

            if (result.success) {
                setTimeout(function () { window.location.href = "routes.php?id=" + result.route_id; }, 900);
            } else {
                createButton.disabled = false;
            }
        });
    });

    form.addEventListener("change", updateCount);

    /*
     * Choosing a driver suggests a vehicle when none is selected yet, so the
     * dispatcher cannot end up with a driver but an empty vehicle value.
     */
    driverSelect.addEventListener("change", function () {
        if (vehicleSelect.value === "") {
            pickVehicle();
        }
    });

    const priorityButton = document.getElementById("select-priority");

    if (priorityButton) {
        priorityButton.addEventListener("click", function () {
            const items = form.querySelectorAll(".select-item");

            for (let index = 0; index < items.length; index++) {
                const priority = items[index].dataset.priority;
                const checkbox = items[index].querySelector('input[name="parcel_ids"]');

                if (checkbox && (priority === "urgent" || priority === "high")) {
                    checkbox.checked = true;
                }
            }

            updateCount();
        });
    }

    const selectAll = document.getElementById("select-all");

    if (selectAll) {
        selectAll.addEventListener("click", function () {
            const boxes = form.querySelectorAll('input[name="parcel_ids"]');
            let allChecked = true;

            for (let index = 0; index < boxes.length; index++) {
                if (!boxes[index].checked) {
                    allChecked = false;
                }
            }

            for (let index = 0; index < boxes.length; index++) {
                boxes[index].checked = !allChecked;
            }

            updateCount();
        });
    }
});
