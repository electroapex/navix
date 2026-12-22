/*
| Customer "Book a Parcel": live quote (price + Dijkstra road path) and booking.
*/
document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("book-form");
    const alertBox = document.getElementById("book-alert");
    const submitButton = document.getElementById("book-submit");
    const map = createNavixMap("quote-map", 11);
    let quoteLayer = null;
    let quoteTimer = null;

    function value(name) {
        return form.elements[name].value;
    }

    function drawQuotePath(path) {
        if (!map) {
            return;
        }

        if (quoteLayer) {
            map.removeLayer(quoteLayer);
        }

        quoteLayer = L.layerGroup().addTo(map);

        if (path.length === 0) {
            return;
        }

        L.marker(path[0], { icon: navixStopIcon("A", "pending") }).addTo(quoteLayer).bindPopup("Pickup");
        L.marker(path[path.length - 1], { icon: navixStopIcon("B", "completed") }).addTo(quoteLayer).bindPopup("Delivery");

        if (path.length > 1) {
            const line = L.polyline(path, { color: NAVIX_COLORS.primary, weight: 4 }).addTo(quoteLayer);
            map.fitBounds(line.getBounds(), { padding: [30, 30] });
        } else {
            map.setView(path[0], 13);
        }
    }

    function refreshQuote() {
        if (!value("pickup_hub_id") || !value("delivery_hub_id")) {
            return;
        }

        navixApi.get("parcels/quote", {
            pickup_hub_id: value("pickup_hub_id"),
            delivery_hub_id: value("delivery_hub_id"),
            package_type: value("package_type"),
            weight: value("weight") || 1,
            priority: value("priority")
        }).then(function (quote) {
            if (!quote.success) {
                return;
            }

            document.getElementById("quote-price").textContent = "Rs " + Math.round(quote.cost).toLocaleString();
            document.getElementById("quote-meta").textContent = "Includes weight, speed and distance";
            document.getElementById("quote-distance").textContent = quote.distance_km + " km by road";
            document.getElementById("quote-eta").textContent = quote.eta_label;
            drawQuotePath(quote.path);
        });
    }

    function scheduleQuote() {
        clearTimeout(quoteTimer);
        quoteTimer = setTimeout(refreshQuote, 300);
    }

    const quoteFields = ["pickup_hub_id", "delivery_hub_id", "package_type", "weight", "priority"];

    for (let index = 0; index < quoteFields.length; index++) {
        form.elements[quoteFields[index]].addEventListener("input", scheduleQuote);
        form.elements[quoteFields[index]].addEventListener("change", scheduleQuote);
    }

    form.addEventListener("submit", function (event) {
        event.preventDefault();
        alertBox.classList.add("hidden");

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        const payload = {};
        const data = new FormData(form);
        data.forEach(function (fieldValue, key) {
            payload[key] = fieldValue;
        });

        submitButton.disabled = true;
        submitButton.textContent = "Booking…";

        navixApi.post("parcels/book", payload).then(function (result) {
            submitButton.disabled = false;
            submitButton.textContent = "Confirm booking";

            if (!result.success) {
                alertBox.textContent = result.message;
                alertBox.classList.remove("hidden");
                alertBox.scrollIntoView({ behavior: "smooth", block: "center" });
                return;
            }

            document.getElementById("success-tracking").textContent = result.tracking_number;
            document.getElementById("success-otp").textContent = result.delivery_otp || "——————";
            if (Number(result.cod_amount) > 0) {
                const cod = document.getElementById("success-cod");
                cod.hidden = false;
                cod.textContent = "Cash on delivery: Rs " + Number(result.cod_amount).toLocaleString() + " — the rider will collect this.";
            }
            document.getElementById("success-link").href = "track.php?tracking_number=" + encodeURIComponent(result.tracking_number);
            const successCard = document.getElementById("book-success");
            successCard.classList.remove("hidden");
            successCard.classList.add("is-visible");
            successCard.scrollIntoView({ behavior: "smooth", block: "center" });
            showToast("Parcel " + result.tracking_number + " booked.", "success");
            form.reset();
        });
    });
});
