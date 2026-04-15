document.addEventListener("DOMContentLoaded", function () {
    const loginModal = document.getElementById("loginModal");
    const signupModal = document.getElementById("signupModal");

    const openLoginBtn = document.getElementById("openLoginBtn");
    const openLoginArea = document.getElementById("openLoginArea");
    const openLoginFromMenu = document.getElementById("openLoginFromMenu");
    const openLoginFromBot = document.getElementById("openLoginFromBot");

    const closeLogin = document.getElementById("closeLogin");
    const closeSignup = document.getElementById("closeSignup");

    const goToSignup = document.getElementById("goToSignup");
    const goToLogin = document.getElementById("goToLogin");

    const slides = document.querySelectorAll(".bg-slide");
    const dots = document.querySelectorAll(".dot");

    let currentSlide = 0;
    let slideInterval = null;

    function openLoginModal() {
        if (loginModal) {
            loginModal.classList.add("show");
            document.body.style.overflow = "hidden";
        }
    }

    function closeLoginModal() {
        if (loginModal) {
            loginModal.classList.remove("show");
            if (!signupModal || !signupModal.classList.contains("show")) {
                document.body.style.overflow = "";
            }
        }
    }

    function openSignupModal() {
        if (signupModal) {
            signupModal.classList.add("show");
            document.body.style.overflow = "hidden";
        }
    }

    function closeSignupModal() {
        if (signupModal) {
            signupModal.classList.remove("show");
            if (!loginModal || !loginModal.classList.contains("show")) {
                document.body.style.overflow = "";
            }
        }
    }

    window.openLoginModal = openLoginModal;
    window.openSignupModal = openSignupModal;

    if (openLoginBtn) {
        openLoginBtn.addEventListener("click", function (e) {
            e.preventDefault();
            e.stopPropagation();
            openLoginModal();
        });
    }

    if (openLoginArea) {
        openLoginArea.addEventListener("click", function () {
            openLoginModal();
        });
    }

    if (openLoginFromMenu) {
        openLoginFromMenu.addEventListener("click", function (e) {
            e.preventDefault();
            e.stopPropagation();
            openLoginModal();
        });
    }

    if (openLoginFromBot) {
        openLoginFromBot.addEventListener("click", function (e) {
            e.preventDefault();
            e.stopPropagation();
            openLoginModal();
        });
    }

    if (closeLogin) {
        closeLogin.addEventListener("click", function () {
            closeLoginModal();
        });
    }

    if (closeSignup) {
        closeSignup.addEventListener("click", function () {
            closeSignupModal();
        });
    }

    if (goToSignup) {
        goToSignup.addEventListener("click", function (e) {
            e.preventDefault();
            closeLoginModal();
            openSignupModal();
        });
    }

    if (goToLogin) {
        goToLogin.addEventListener("click", function (e) {
            e.preventDefault();
            closeSignupModal();
            openLoginModal();
        });
    }

    if (loginModal) {
        loginModal.addEventListener("click", function (e) {
            if (e.target === loginModal) {
                closeLoginModal();
            }
        });
    }

    if (signupModal) {
        signupModal.addEventListener("click", function (e) {
            if (e.target === signupModal) {
                closeSignupModal();
            }
        });
    }

    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") {
            closeLoginModal();
            closeSignupModal();
        }
    });

    function showSlide(index) {
        if (!slides.length) return;

        slides.forEach((slide, i) => {
            slide.classList.toggle("active", i === index);
        });

        dots.forEach((dot, i) => {
            dot.classList.toggle("active", i === index);
        });

        currentSlide = index;
    }

    function nextSlide() {
        if (!slides.length) return;
        currentSlide = (currentSlide + 1) % slides.length;
        showSlide(currentSlide);
    }

    function startCarousel() {
        if (!slides.length) return;
        if (slideInterval) clearInterval(slideInterval);
        slideInterval = setInterval(nextSlide, 4000);
    }

    dots.forEach((dot, index) => {
        dot.addEventListener("click", function () {
            showSlide(index);
            startCarousel();
        });
    });

    showSlide(0);
    startCarousel();
});