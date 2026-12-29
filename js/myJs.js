$(document).ready(function () {
    $('[data-toggle="tooltip"]').tooltip();
    $(".rightAccount").click(function () {
        $(".account").fadeToggle(150);
    });
});

// Safe preloader auto-hide fallback (prevents stuck spinners)
(function () {
    function hidePreloader() {
        var el = document.getElementById("preloader");
        if (el) {
            el.style.display = "none";
        }
    }
    document.addEventListener("DOMContentLoaded", hidePreloader);
    window.addEventListener("load", hidePreloader);
    setTimeout(hidePreloader, 2500);
})();
