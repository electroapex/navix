/*
| Admin COD settlement: confirm in a modal, then settle a rider's collected
| cash into one batch.
*/
document.addEventListener("DOMContentLoaded", function () {
    const modal = document.getElementById("settle-modal");
    const message = document.getElementById("settle-message");
    const confirmButton = document.getElementById("settle-confirm");
    let pending = null;

    modal.addEventListener("close", function () {
        pending = null;
    });

    document.addEventListener("click", function (event) {
        const button = event.target.closest("[data-settle]");
        if (!button) {
            return;
        }

        pending = {
            button: button,
            driverId: button.getAttribute("data-settle")
        };

        message.textContent = "Settle " + button.getAttribute("data-amount") + " collected by "
            + button.getAttribute("data-name") + "? This marks the cash as handed in.";
        modal.showModal();
    });

    confirmButton.addEventListener("click", function () {
        if (!pending) {
            return;
        }

        const job = pending;
        pending = null;
        modal.close();
        job.button.disabled = true;

        navixApi.post("reports/settle", { driver_id: job.driverId }).then(function (result) {
            showToast(result.message, result.success ? "success" : "error");
            if (result.success) {
                const row = document.querySelector('[data-settle-row="' + job.driverId + '"]');
                if (row) { row.remove(); }
            } else {
                job.button.disabled = false;
            }
        });
    });
});
