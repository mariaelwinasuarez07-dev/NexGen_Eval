const popupOverlay = document.getElementById("popupOverlay");
const popupBox = document.getElementById("popupBox");

document.addEventListener("DOMContentLoaded", function () {
    const overlay = document.getElementById("popupOverlay");
    const box = document.getElementById("popupBox");

    if (overlay && box) {
        overlay.style.display = "flex";
        overlay.style.opacity = "1";
        overlay.style.visibility = "visible";
        box.classList.add("show-popup");

        setTimeout(() => {
            box.classList.add("popup-hide");
            overlay.classList.add("popup-overlay-hide");

            setTimeout(() => {
                overlay.remove();
            }, 600);
        }, 2200);

        overlay.addEventListener("click", function (e) {
            if (e.target === overlay) {
                overlay.remove();
            }
        });
    }
});