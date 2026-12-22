/*
| Customer "My Shipments": cancel a pending parcel.
*/
document.addEventListener("DOMContentLoaded", function () {
    const buttons = document.querySelectorAll("[data-cancel-parcel]");

    function onCancel(event) {
        const button = event.currentTarget;
        const trackingNumber = button.getAttribute("data-tracking");

        if (!window.confirm("Cancel parcel " + trackingNumber + "?")) {
            return;
        }

        button.disabled = true;

        navixApi.post("parcels/cancel", { parcel_id: button.getAttribute("data-cancel-parcel") }).then(function (result) {
            showToast(result.message, result.success ? "success" : "error");

            if (result.success) {
                setTimeout(function () { window.location.reload(); }, 700);
            } else {
                button.disabled = false;
            }
        });
    }

    for (let index = 0; index < buttons.length; index++) {
        buttons[index].addEventListener("click", onCancel);
    }
});
