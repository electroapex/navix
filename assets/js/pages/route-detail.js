/*
| Route detail (dispatcher + admin): live map + dispatch / cancel actions.
*/
document.addEventListener("DOMContentLoaded", function () {
    const config = NAVIX_CONFIG;
    const map = createNavixMap("route-map", 12);
    let layers = {};

    function poll() {
        navixApi.get("tracking/route", { id: config.routeId }).then(function (result) {
            if (!result.success) {
                return;
            }

            layers = drawLiveRoute(map, layers, result.data, { animateMs: 3000 });
            document.getElementById("live-badge").classList.toggle("hidden", !result.data.is_live);
        });
    }

    const buttons = document.querySelectorAll("[data-route-action]");

    for (let index = 0; index < buttons.length; index++) {
        buttons[index].addEventListener("click", function (event) {
            const action = event.currentTarget.getAttribute("data-route-action");
            const question = action === "cancel" ? "Cancel this route? Its parcels go back to the planning queue." : "Dispatch this route to the driver now?";

            if (!window.confirm(question)) {
                return;
            }

            navixApi.post("dispatch/" + action, { route_id: config.routeId }).then(function (result) {
                showToast(result.message, result.success ? "success" : "error");

                if (result.success) {
                    setTimeout(function () { window.location.reload(); }, 800);
                }
            });
        });
    }

    poll();
    setInterval(poll, 4000);
});
