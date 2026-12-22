/*
| Admin parcels: create / edit through the parcels/* API routes, soft cancel.
*/
document.addEventListener("DOMContentLoaded", function () {
    const modal = document.getElementById("parcel-modal");
    const form = document.getElementById("parcel-form");
    const title = document.getElementById("parcel-modal-title");
    const customerField = document.getElementById("customer-field");
    const fields = ["sender_name", "sender_phone", "sender_address", "pickup_hub_id", "receiver_name", "receiver_phone",
        "receiver_address", "delivery_hub_id", "package_type", "weight", "priority", "description"];

    function openForm(parcel) {
        form.reset();
        form.elements.parcel_id.value = parcel ? parcel.id : "";
        title.textContent = parcel ? "Edit " + parcel.tracking_number : "New parcel";
        customerField.classList.toggle("hidden", Boolean(parcel));

        if (parcel) {
            for (let index = 0; index < fields.length; index++) {
                const name = fields[index];
                form.elements[name].value = parcel[name] === null ? "" : parcel[name];
            }
        }

        modal.showModal();
    }

    document.addEventListener("click", function (event) {
        if (event.target.closest("[data-parcel-new]")) {
            openForm(null);
        }

        const editButton = event.target.closest("[data-parcel-edit]");

        if (editButton) {
            openForm(JSON.parse(editButton.getAttribute("data-parcel-edit")));
        }

        const cancelButton = event.target.closest("[data-parcel-cancel]");

        if (cancelButton && window.confirm("Cancel parcel " + cancelButton.getAttribute("data-tracking") + "?")) {
            navixApi.post("parcels/cancel", { parcel_id: cancelButton.getAttribute("data-parcel-cancel") }).then(function (result) {
                showToast(result.message, result.success ? "success" : "error");

                if (result.success) {
                    setTimeout(function () { window.location.reload(); }, 700);
                }
            });
        }
    });

    // Manual status/stage change (the automatic flow still runs through
    // dispatcher planning and driver delivery actions).
    document.addEventListener("change", function (event) {
        const statusSelect = event.target.closest("[data-parcel-status]");

        if (!statusSelect) {
            return;
        }

        const current = statusSelect.getAttribute("data-current");
        const status = statusSelect.value;
        const tracking = statusSelect.getAttribute("data-tracking");
        const label = status.replace(/_/g, " ").replace(/\b\w/g, function (letter) { return letter.toUpperCase(); });

        if (!window.confirm("Move " + tracking + " from " + statusSelect.getAttribute("data-current-label") + " to " + label + "? This overrides the normal route flow.")) {
            statusSelect.value = current;
            return;
        }

        navixApi.post("parcels/status", { parcel_id: statusSelect.getAttribute("data-parcel-status"), status: status }).then(function (result) {
            showToast(result.message, result.success ? "success" : "error");

            if (result.success) {
                setTimeout(function () { window.location.reload(); }, 700);
            } else {
                statusSelect.value = current;
            }
        });
    });

    form.addEventListener("submit", function (event) {
        event.preventDefault();
        const payload = {};
        new FormData(form).forEach(function (value, key) {
            payload[key] = value;
        });

        const action = payload.parcel_id ? "update" : "create";

        navixApi.post("parcels/" + action, payload).then(function (result) {
            showToast(result.message, result.success ? "success" : "error");

            if (result.success) {
                modal.close();
                setTimeout(function () { window.location.reload(); }, 700);
            }
        });
    });
});
