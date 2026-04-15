<?php
session_start();

$popupMessage = "";
$popupType = "";
$openLoginAfterLoad = false;
$openSignupAfterLoad = false;

if (isset($_SESSION['success'])) {
    $popupMessage = $_SESSION['success'];
    $popupType = "success";
    unset($_SESSION['success']);
}

if (isset($_SESSION['error'])) {
    $popupMessage = $_SESSION['error'];
    $popupType = "error";

    if (isset($_SESSION['form_type']) && $_SESSION['form_type'] === 'login') {
        $openLoginAfterLoad = true;
    }

    if (isset($_SESSION['form_type']) && $_SESSION['form_type'] === 'signup') {
        $openSignupAfterLoad = true;
    }

    unset($_SESSION['error']);
    unset($_SESSION['form_type']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Next Gen Micro-Enterprise</title>
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/style.css">
</head>
<body>

<?php if (!empty($popupMessage)): ?>
    <div class="popup-overlay" id="popupOverlay">
        <div class="popup-box <?php echo $popupType; ?>" id="popupBox">
            <div class="popup-icon">
                <?php echo $popupType === "success" ? "✓" : "!"; ?>
            </div>
            <h3><?php echo $popupType === "success" ? "Success" : "Error"; ?></h3>
            <p><?php echo htmlspecialchars($popupMessage); ?></p>
        </div>
    </div>
<?php endif; ?>

<div class="landing-page">

    <div class="bg-carousel">
        <div class="bg-slide active" style="background-image: url('/NexGen_Eval/IMAGES/store1.jpg');"></div>
        <div class="bg-slide" style="background-image: url('/NexGen_Eval/IMAGES/store2.jpg');"></div>
        <div class="bg-slide" style="background-image: url('/NexGen_Eval/IMAGES/store3.jpg');"></div>
        <div class="bg-slide" style="background-image: url('/NexGen_Eval/IMAGES/store4.jpg');"></div>
        <div class="bg-slide" style="background-image: url('/NexGen_Eval/IMAGES/store5.png');"></div>
        <div class="bg-slide" style="background-image: url('/NexGen_Eval/IMAGES/store6.png');"></div>
        <div class="bg-slide" style="background-image: url('/NexGen_Eval/IMAGES/store7.png');"></div>
    </div>

    <div class="carousel-dots" id="carouselDots">
        <span class="dot active" data-slide="0"></span>
        <span class="dot" data-slide="1"></span>
        <span class="dot" data-slide="2"></span>
        <span class="dot" data-slide="3"></span>
        <span class="dot" data-slide="4"></span>
        <span class="dot" data-slide="5"></span>
        <span class="dot" data-slide="6"></span>
    </div>

    <header class="topbar">
        <div class="menu-btn" id="openLoginFromMenu">
            <span></span>
            <span></span>
            <span></span>
        </div>

        <div class="top-logo">
            <img src="/NexGen_Eval/IMAGES/NGlogo.png" alt="Logo">
        </div>
    </header>

    <section class="hero clickable-area" id="openLoginArea">
        <div class="hero-left">
            <h1>NEXT GEN<br>MICRO-ENTERPRISE</h1>
            <p>Run your business the Next Gen way.</p>
            <button class="hero-btn" id="openLoginBtn" type="button">Our next gen way</button>
        </div>

        <div class="hero-right">
            <img src="/NexGen_Eval/IMAGES/NGlogo.png" alt="Main Logo" class="hero-logo">
        </div>
    </section>

    <div class="chatbot-icon" id="openLoginFromBot">
        <img src="/NexGen_Eval/IMAGES/chatbot.png" alt="Chatbot">
    </div>

    <!-- LOGIN MODAL -->
    <div class="modal" id="loginModal">
        <div class="modal-box">
            <button class="close-modal" id="closeLogin" type="button">&times;</button>

            <div class="modal-mini-logo">
                <img src="/NexGen_Eval/IMAGES/NGlogo.png" alt="Logo">
            </div>

            <h2>LOG IN YOUR NEXT GEN ACCOUNT</h2>

            <form action="/NexGen_Eval/CODE/PHP/login_process.php" method="POST">
                <label>User Name</label>
                <input type="text" name="username" required>

                <label>Password</label>
                <div class="password-wrap">
                    <input type="password" name="password" id="login_password" required>
                    <button type="button" class="toggle-password" data-target="login_password" aria-label="Show password">
                        <span class="eye-icon closed"></span>
                    </button>
                </div>

                <button type="submit" class="silver-btn">Log in</button>

                <p class="modal-text">
                    <a href="/NexGen_Eval/CODE/PHP/forgot_password.php">Forgot Password?</a>
                </p>

                <p class="modal-text">
                    Don’t have an account?
                    <a href="#" id="goToSignup">Sign Up</a>
                </p>
            </form>
        </div>
    </div>

    <!-- SIGNUP MODAL -->
    <div class="modal" id="signupModal">
        <div class="modal-box signup-box">
            <button class="close-modal" id="closeSignup" type="button">&times;</button>

            <div class="modal-mini-logo">
                <img src="/NexGen_Eval/IMAGES/NGlogo.png" alt="Logo">
            </div>

            <h2>SUBMIT ACCOUNT REQUEST</h2>

            <form action="/NexGen_Eval/CODE/PHP/signup_process.php" method="POST" enctype="multipart/form-data">

                <label>Requested Role</label>
                <select name="requested_role" id="requested_role" required>
                    <option value="">Select Role</option>
                    <option value="employee">Employee</option>
                    <option value="owner">Owner</option>
                    <option value="customer">Customer</option>
                </select>

                <div id="customerTypeGroup" style="display:none;">
                    <label>Customer Type</label>
                    <select name="customer_type" id="customer_type">
                        <option value="">Select Customer Type</option>
                        <option value="regular">Regular Customer</option>
                        <option value="senior">Senior Citizen</option>
                        <option value="pwd">PWD</option>
                    </select>
                </div>

                <div id="employeeNumberGroup">
                    <label>Employee Number</label>
                    <input type="text" name="employee_no" id="employee_no">
                </div>

                <label>User Name</label>
                <input type="text" name="signup_username" required>

                <label>Full Name</label>
                <input type="text" name="fullname" required>

                <label>Email Account</label>
                <input type="email" name="email" required>

                <label>Phone Number</label>
                <input type="text" name="phone" required>

                <label>Address</label>
                <input type="text" name="address" required>

                <label>Password</label>
                <div class="password-wrap">
                    <input type="password" name="signup_password" id="signup_password" required>
                    <button type="button" class="toggle-password" data-target="signup_password" aria-label="Show password">
                        <span class="eye-icon closed"></span>
                    </button>
                </div>

                <label>Confirm Password</label>
                <div class="password-wrap">
                    <input type="password" name="confirm_password" id="confirm_password" required>
                    <button type="button" class="toggle-password" data-target="confirm_password" aria-label="Show password">
                        <span class="eye-icon closed"></span>
                    </button>
                </div>

                <div id="validIdGroup">
                    <label>Valid ID</label>
                    <input type="file" name="valid_id" id="valid_id" accept="image/*,.pdf">
                </div>

                <button type="submit" class="silver-btn">Submit for Approval</button>

                <p class="modal-text">
                    Have an account?
                    <a href="#" id="goToLogin">Sign in</a>
                </p>
            </form>
        </div>
    </div>

</div>

<script>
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

    const roleSelect = document.getElementById("requested_role");
    const customerType = document.getElementById("customer_type");
    const customerTypeGroup = document.getElementById("customerTypeGroup");
    const employeeNumberGroup = document.getElementById("employeeNumberGroup");
    const employeeNo = document.getElementById("employee_no");
    const validIdGroup = document.getElementById("validIdGroup");
    const validId = document.getElementById("valid_id");

    const slides = document.querySelectorAll(".bg-slide");
    const dots = document.querySelectorAll(".dot");

    const popupOverlay = document.getElementById("popupOverlay");
    const popupBox = document.getElementById("popupBox");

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

    function updateSignupFields() {
        const role = roleSelect ? roleSelect.value : "";
        const type = customerType ? customerType.value : "";

        if (role === "customer") {
            customerTypeGroup.style.display = "block";
            employeeNumberGroup.style.display = "none";
            employeeNo.value = "";
            employeeNo.removeAttribute("required");

            if (type === "senior" || type === "pwd") {
                validIdGroup.style.display = "block";
                validId.setAttribute("required", "required");
            } else {
                validIdGroup.style.display = "none";
                validId.value = "";
                validId.removeAttribute("required");
            }
        } else if (role === "employee" || role === "owner") {
            customerTypeGroup.style.display = "none";
            customerType.value = "";
            employeeNumberGroup.style.display = "block";
            employeeNo.setAttribute("required", "required");
            validIdGroup.style.display = "block";
            validId.setAttribute("required", "required");
        } else {
            customerTypeGroup.style.display = "none";
            customerType.value = "";
            employeeNumberGroup.style.display = "block";
            employeeNo.removeAttribute("required");
            validIdGroup.style.display = "block";
            validId.removeAttribute("required");
        }
    }

    function hidePopup() {
        if (!popupOverlay || !popupBox) return;

        popupBox.classList.add("popup-hide");
        popupOverlay.classList.add("popup-overlay-hide");

        setTimeout(function () {
            if (popupOverlay) {
                popupOverlay.remove();
            }
        }, 550);
    }

    if (popupOverlay && popupBox) {
        setTimeout(hidePopup, 2500);

        popupOverlay.addEventListener("click", function (e) {
            if (e.target === popupOverlay) {
                hidePopup();
            }
        });

        popupBox.addEventListener("click", function (e) {
            e.stopPropagation();
            hidePopup();
        });
    }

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

    if (roleSelect) roleSelect.addEventListener("change", updateSignupFields);
    if (customerType) customerType.addEventListener("change", updateSignupFields);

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
            hidePopup();
        }
    });

    document.querySelectorAll(".toggle-password").forEach(function(btn) {
        btn.addEventListener("click", function() {
            const targetId = this.getAttribute("data-target");
            const input = document.getElementById(targetId);
            const icon = this.querySelector(".eye-icon");

            if (!input || !icon) return;

            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove("closed");
                icon.classList.add("open");
                this.setAttribute("aria-label", "Hide password");
            } else {
                input.type = "password";
                icon.classList.remove("open");
                icon.classList.add("closed");
                this.setAttribute("aria-label", "Show password");
            }
        });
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

    updateSignupFields();
    showSlide(0);
    startCarousel();

    <?php if ($openLoginAfterLoad): ?>
        openLoginModal();
    <?php endif; ?>

    <?php if ($openSignupAfterLoad): ?>
        openSignupModal();
    <?php endif; ?>
});
</script>
</body>
</html>