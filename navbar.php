<?php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style/navbar.css">
    <link rel="stylesheet" href="style/auth-modal.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Document</title>
    <!-- Session Manager for persistent login -->
    <script src="js/session_manager.js"></script>
</head>
<body>
    <header class="main-header">
        <nav class="navbar">
            <a href="index.php" class="logo">Energix</a>
            <ul class="nav-links">
                <li><a href="index.php#home">Home</a></li>
                <li><a href="index.php#about">About</a></li>
                <li><a href="index.php#services">Services</a></li>
                <li><a href="index.php#contact">Contact</a></li>
                <?php
                    session_start();
                    if (isset($_SESSION['user_id'])) {
                        echo '<li><a href="dashboard.php">Dashboard</a></li>';
                        echo '<li><a href="#" id="logoutBtn" onclick="handleLogout(event)">Logout</a></li>';
                    } else {
                        echo '<li><a href="" id="joinBtn">Join Us</a></li>';
                    }
                ?>
            </ul>
        </nav>
    </header>

    <!-- Auth Modal -->
    <div id="authOverlay" class="auth-overlay" aria-hidden="true">
        <div class="auth-modal" role="dialog" aria-modal="true" aria-labelledby="authTitle">
            <button class="auth-close" id="authCloseBtn" aria-label="Close">&times;</button>

            <div class="auth-tabs">
                <button class="auth-tab active" data-mode="login" id="tabLogin">Login</button>
                <button class="auth-tab" data-mode="register" id="tabRegister">Register</button>
            </div>

            <div class="auth-body">
                <!-- LOGIN FORM -->
                <form id="loginForm" class="auth-form" method="POST" action="index.php">
                    <h2 id="authTitle">Login</h2>

                    <label class="auth-label">
                        <div class="lable-content">Email :</div>
                        <input id="loginEmail" name="login_email" class="auth-input" type="email" placeholder="your@email.com" required>
                    </label>

                    <label class="auth-label">
                        <div class="lable-content">Password :</div>
                        <input id="loginPassword" name="login_password" class="auth-input" type="password" placeholder="Password" required>
                    </label>

                    <!-- OTP Section for Login (Hidden initially) -->
                    <div id="loginOtpSection" class="otp-section hidden">
                        <div class="otp-container">
                            <label class="auth-label" style="flex: 1; margin-bottom: 0;">
                                <div class="lable-content">Enter OTP :</div>
                                <input id="loginOtp" class="auth-input" type="text" placeholder="Enter otp here" maxlength="6" inputmode="numeric">
                            </label>
                            <button id="verifyLoginOtpBtn" type="button" class="otp-btn">Verify OTP</button>
                        </div>

                        <div class="timer-container">
                            <div style="position: relative; width: 80px; height: 80px;">
                                <svg class="timer-circle" viewBox="0 0 100 100">
                                    <circle class="timer-bg" cx="50" cy="50" r="45"/>
                                    <circle class="timer-progress" cx="50" cy="50" r="45"/>
                                </svg>
                                <div class="timer-text" id="loginTimerText">60</div>
                            </div>
                            <p id="loginTimerStatus" style="margin-top: 10px; font-size: 0.9rem; color: #666;">Time remaining for OTP verification</p>
                        </div>
                    </div>
                </form>

                <!-- REGISTER FORM -->
                <form id="registerForm" class="auth-form hidden" method="POST" action="index.php">
                    <h2>Create Account</h2>

                    <label class="auth-label">
                        <div class="lable-content">Full Name :</div>
                        <input id="regName" name="reg_name" class="auth-input" type="text" placeholder="Your name" required>
                    </label>

                    <label class="auth-label">
                        <div class="lable-content">Phone Number :</div>
                        <input id="regPhone" name="reg_phone" class="auth-input" type="text" inputmode="numeric" pattern="\d{10}" maxlength="10" placeholder="Your phone number" required oninput="this.value = this.value.replace(/\D/g, '').slice(0,10);">
                    </label>

                    <label class="auth-label">
                        <div class="lable-content">Email :</div>
                        <input id="regEmail" name="reg_email" class="auth-input" type="email" placeholder="name@example.com" required>
                    </label>

                    <label class="auth-label">
                        <div class="lable-content">Password :</div>
                        <input id="regPassword" name="reg_password" class="auth-input" type="password" placeholder="Password" required>
                        <div id="passwordError" class="password-error hidden"></div>
                    </label>

                    <label class="auth-label">
                        <div class="lable-content">Confirm Password :</div>
                        <input id="regConfirmPassword" name="reg_confirm_password" class="auth-input" type="password" placeholder="Confirm password" required>
                        <div id="confirmPasswordError" class="password-error hidden"></div>
                    </label>

                    <!-- OTP Section (Hidden initially) -->
                    <div id="otpSection" class="otp-section hidden">
                        <div class="otp-container">
                            <label class="auth-label" style="flex: 1; margin-bottom: 0;">
                                <div class="lable-content">Enter OTP :</div>
                                <input id="regOtp" class="auth-input" type="text" placeholder="Enter otp here" maxlength="6" inputmode="numeric">
                            </label>
                            <button id="verifyOtpBtn" type="button" class="otp-btn">Verify OTP</button>
                        </div>

                        <div class="timer-container">
                            <div style="position: relative; width: 80px; height: 80px;">
                                <svg class="timer-circle" viewBox="0 0 100 100">
                                    <circle class="timer-bg" cx="50" cy="50" r="45"/>
                                    <circle class="timer-progress" cx="50" cy="50" r="45"/>
                                </svg>
                                <div class="timer-text" id="timerText">60</div>
                            </div>
                            <p id="timerStatus" style="margin-top: 10px; font-size: 0.9rem; color: #666;">Time remaining for OTP verification</p>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Footer section - Not scrollable, stays at bottom -->
            <div class="auth-footer-section">
                <div id="loginFooter" class="auth-action">
                    <button type="submit" form="loginForm" class="auth-submit" id="loginSubmitBtn">Login</button>
                    <div class="auth-footer">
                        <p>Not registered? <button type="button" id="gotoRegister" class="auth-link-btn">Register here</button></p>
                    </div>
                </div>

                <div id="registerFooter" class="auth-action hidden">
                    <button type="submit" form="registerForm" class="auth-submit" id="registerSubmitBtn">Register</button>
                    <p class="auth-footer">Already have an account? <button type="button" id="gotoLogin" class="auth-link-btn">Login</button></p>
                </div>
            </div>
        </div>
    </div>

    <style>
        .hidden { display: none; }
        
        .password-error {
            font-size: 0.75rem;
            color: #ef4444;
            margin-top: 4px;
            margin-left: 15px;
            display: block;
        }
        
        .password-error.hidden {
            display: none;
        }

        .otp-section {
            margin-top: 15px;
            padding: 15px;
            background: #f0f7fa;
            border-radius: 8px;
            border-left: 4px solid #00bcd4;
        }

        .otp-container {
            display: flex;
            gap: 10px;
            align-items: flex-end;
            margin-bottom: 15px;
        }

        .otp-container label {
            flex: 1;
            margin-bottom: 0;
        }

        .otp-container label .auth-input {
            margin-top: 6px;
            width: 100%;
        }

        .otp-btn {
            padding: 10px 20px;
            background: #00bcd4;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 0.9rem;
            min-width: 120px;
            margin-top: 6px;
        }

        .otp-btn:hover {
            background: #00838f;
            transform: translateY(-2px);
        }

        .otp-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        .timer-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-top: 10px;
        }

        .timer-circle {
            width: 80px;
            height: 80px;
            transform: rotate(-90deg);
            margin-bottom: 10px;
        }

        .timer-bg {
            fill: none;
            stroke: #e0e0e0;
            stroke-width: 3;
        }

        .timer-progress {
            fill: none;
            stroke: #00bcd4;
            stroke-width: 3;
            stroke-dasharray: 282.7;
            stroke-dashoffset: 0;
            transition: stroke-dashoffset 1s linear;
        }

        .timer-text {
            font-size: 1.5rem;
            font-weight: bold;
            color: #00bcd4;
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            width: 100%;
            text-align: center;
        }

        .otp-section.hidden {
            display: none;
        }
    </style>

    <script>
        // ============== VARIABLES ==============
        const passwordPattern = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[a-zA-Z\d@$!%*?&]{6,}$/;
        
        // Registration form elements
        const regName = document.getElementById('regName');
        const regEmail = document.getElementById('regEmail');
        const regPhone = document.getElementById('regPhone');
        const regPassword = document.getElementById('regPassword');
        const regConfirmPassword = document.getElementById('regConfirmPassword');
        const passwordError = document.getElementById('passwordError');
        const confirmPasswordError = document.getElementById('confirmPasswordError');
        const registerSubmitBtn = document.getElementById('registerSubmitBtn');
        const registerForm = document.getElementById('registerForm');
        const otpSection = document.getElementById('otpSection');
        const regOtp = document.getElementById('regOtp');
        const verifyOtpBtn = document.getElementById('verifyOtpBtn');
        const timerText = document.getElementById('timerText');
        const timerStatus = document.getElementById('timerStatus');

        // Login form elements
        const loginForm = document.getElementById('loginForm');
        const loginEmail = document.getElementById('loginEmail');
        const loginPassword = document.getElementById('loginPassword');
        const loginOtp = document.getElementById('loginOtp');
        const verifyLoginOtpBtn = document.getElementById('verifyLoginOtpBtn');
        const loginTimerText = document.getElementById('loginTimerText');
        const loginOtpSection = document.getElementById('loginOtpSection');
        const loginTimerStatus = document.getElementById('loginTimerStatus');
        const loginSubmitBtn = document.getElementById('loginSubmitBtn');

        // Modal elements
        const authOverlay = document.getElementById('authOverlay');
        const authCloseBtn = document.getElementById('authCloseBtn');
        const joinBtn = document.getElementById('joinBtn');
        const tabLogin = document.getElementById('tabLogin');
        const tabRegister = document.getElementById('tabRegister');
        const gotoLogin = document.getElementById('gotoLogin');
        const gotoRegister = document.getElementById('gotoRegister');

        // Timer variables
        let timerInterval = null;
        let timeRemaining = 60;
        let otpVerified = false;

        let loginTimerInterval = null;
        let loginTimeRemaining = 60;
        let loginOtpVerified = false;

        // ============== REGISTRATION FUNCTIONS ==============

        function validatePasswordFormat(password) {
            return passwordPattern.test(password);
        }

        function validatePasswordMatch() {
            if (regPassword.value !== regConfirmPassword.value && regConfirmPassword.value !== '') {
                confirmPasswordError.textContent = 'Password and Confirm Password are not same';
                confirmPasswordError.classList.remove('hidden');
                return false;
            } else {
                confirmPasswordError.classList.add('hidden');
                confirmPasswordError.textContent = '';
                return true;
            }
        }

        function startOtpTimer() {
            timeRemaining = 60;
            otpVerified = false;
            verifyOtpBtn.textContent = 'Verify OTP';
            verifyOtpBtn.disabled = false;
            regOtp.value = '';

            if (timerInterval) clearInterval(timerInterval);

            const timerProgress = document.querySelectorAll('.timer-progress')[0];

            timerInterval = setInterval(() => {
                timeRemaining--;
                timerText.textContent = timeRemaining;

                const circumference = 282.7;
                const offset = (circumference * timeRemaining) / 60;
                timerProgress.style.strokeDashoffset = offset;

                if (timeRemaining <= 0) {
                    clearInterval(timerInterval);
                    verifyOtpBtn.textContent = 'Resend OTP';
                    verifyOtpBtn.disabled = false;
                    timerStatus.textContent = 'OTP expired. Click "Resend OTP" to get a new one';
                    timerStatus.style.color = '#ef4444';
                }
            }, 1000);
        }

        function sendOtp() {
            const name = regName.value.trim();
            const email = regEmail.value.trim();
            const phone = regPhone.value.trim();
            const password = regPassword.value;
            const confirmPassword = regConfirmPassword.value;

            if (!name || !phone || !email || !password) {
                alert('Please fill all fields first');
                return;
            }

            if (password !== confirmPassword) {
                alert('Passwords do not match');
                return;
            }

            if (!validatePasswordFormat(password)) {
                alert('Invalid password format');
                return;
            }

            const formData = new FormData();
            formData.append('send_otp', 1);
            formData.append('name', name);
            formData.append('email', email);
            formData.append('phone', phone);
            formData.append('password', password);

            fetch('send_otp.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('OTP has been sent to your Email.');
                    otpSection.classList.remove('hidden');
                    startOtpTimer();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error sending OTP');
            });
        }

        verifyOtpBtn.addEventListener('click', () => {
            const otp = regOtp.value.trim();
            const email = regEmail.value.trim();

            if (!otp) {
                alert('Please enter OTP');
                return;
            }

            if (otp.length !== 6) {
                alert('OTP must be 6 digits');
                return;
            }

            const formData = new FormData();
            formData.append('verify_otp', 1);
            formData.append('otp', otp);
            formData.append('email', email);

            fetch('verify_otp.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    otpVerified = true;
                    clearInterval(timerInterval);
                    alert('OTP verified successfully! Redirecting to dashboard...');
                    window.location.href = 'dashboard.php';
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error verifying OTP');
            });
        });

        regPassword.addEventListener('blur', () => {
            if (regPassword.value !== '' && !validatePasswordFormat(regPassword.value)) {
                passwordError.textContent = 'Password must be at least 6 characters with uppercase, lowercase, number, and special character';
                passwordError.classList.remove('hidden');
                registerSubmitBtn.disabled = true;
            } else if (regPassword.value === '') {
                passwordError.classList.add('hidden');
                passwordError.textContent = '';
                registerSubmitBtn.disabled = false;
            } else {
                passwordError.classList.add('hidden');
                passwordError.textContent = '';
                registerSubmitBtn.disabled = false;
            }
        });

        regPassword.addEventListener('input', () => {
            if (regPassword.value !== '') {
                if (validatePasswordFormat(regPassword.value)) {
                    passwordError.classList.add('hidden');
                    passwordError.textContent = '';
                    registerSubmitBtn.disabled = false;
                }
            } else {
                registerSubmitBtn.disabled = false;
            }
            validatePasswordMatch();
        });

        regConfirmPassword.addEventListener('blur', () => {
            validatePasswordMatch();
        });

        regConfirmPassword.addEventListener('input', () => {
            validatePasswordMatch();
        });

        function checkUserExists() {
            const email = regEmail.value.trim();
            const phone = regPhone.value.trim();

            if (email === '' || phone === '') {
                otpSection.classList.add('hidden');
                return;
            }

            const formData = new FormData();
            formData.append('check_user', 1);
            formData.append('email', email);
            formData.append('phone', phone);

            fetch('check_user_exists.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.exists) {
                    alert('User already exists. Please try again.');
                    registerForm.reset();
                    otpSection.classList.add('hidden');
                    registerSubmitBtn.disabled = true;
                } else {
                    registerSubmitBtn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error checking user:', error);
            });
        }

        regEmail.addEventListener('blur', checkUserExists);
        regPhone.addEventListener('blur', checkUserExists);
        regEmail.addEventListener('change', checkUserExists);
        regPhone.addEventListener('change', checkUserExists);

        registerForm.addEventListener('submit', (e) => {
            e.preventDefault();
            if (!otpVerified) {
                sendOtp();
            }
        });

        // ============== LOGIN OTP FUNCTIONS ==============

        function startLoginOtpTimer() {
            loginTimeRemaining = 60;
            loginOtpVerified = false;
            verifyLoginOtpBtn.textContent = 'Verify OTP';
            verifyLoginOtpBtn.disabled = false;
            loginOtp.value = '';

            if (loginTimerInterval) clearInterval(loginTimerInterval);

            const loginTimerProgress = document.querySelectorAll('.timer-progress')[1];

            loginTimerInterval = setInterval(() => {
                loginTimeRemaining--;
                loginTimerText.textContent = loginTimeRemaining;

                const circumference = 282.7;
                const offset = (circumference * loginTimeRemaining) / 60;
                loginTimerProgress.style.strokeDashoffset = offset;

                if (loginTimeRemaining <= 0) {
                    clearInterval(loginTimerInterval);
                    verifyLoginOtpBtn.textContent = 'Resend OTP';
                    verifyLoginOtpBtn.disabled = false;
                    loginTimerStatus.textContent = 'OTP expired. Click "Resend OTP" to get a new one';
                    loginTimerStatus.style.color = '#ef4444';
                }
            }, 1000);
        }

        function sendLoginOtp() {
            const email = loginEmail.value.trim();
            const password = loginPassword.value;

            if (!email || !password) {
                alert('Please fill all fields first');
                return;
            }

            // First check credentials
            const checkData = new FormData();
            checkData.append('check_login', 1);
            checkData.append('email', email);
            checkData.append('password', password);

            fetch('check_login_credentials.php', {
                method: 'POST',
                body: checkData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Credentials valid, send OTP
                    const otpData = new FormData();
                    otpData.append('send_login_otp', 1);
                    otpData.append('email', email);
                    otpData.append('password', password);

                    return fetch('send_login_otp.php', {
                        method: 'POST',
                        body: otpData
                    }).then(response => response.json());
                } else {
                    // Credentials invalid
                    if (data.message === 'user_not_found') {
                        const confirmRegister = confirm('User not found, please create a new account');
                        if (confirmRegister) {
                            tabRegister.click();
                        }
                        // Clear login form
                        loginForm.reset();
                    } else if (data.message === 'invalid_password') {
                        alert('Invalid Email or Password, please try again!');
                        // Clear login form
                        loginForm.reset();
                    }
                    throw new Error('Credentials invalid');
                }
            })
            .then(data => {
                if (data && data.success) {
                    alert('OTP has been sent to your Email.');
                    loginOtpSection.classList.remove('hidden');
                    startLoginOtpTimer();
                } else if (data) {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        verifyLoginOtpBtn.addEventListener('click', () => {
            const otp = loginOtp.value.trim();
            const email = loginEmail.value.trim();

            if (!otp) {
                alert('Please enter OTP');
                return;
            }

            if (otp.length !== 6) {
                alert('OTP must be 6 digits');
                return;
            }

            const formData = new FormData();
            formData.append('verify_login_otp', 1);
            formData.append('otp', otp);
            formData.append('email', email);
            // Get browser ID from session manager
            formData.append('browser_id', window.sessionManager ? window.sessionManager.getBrowserId() : '');

            fetch('verify_login_otp.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loginOtpVerified = true;
                    clearInterval(loginTimerInterval);

                    // Store session token in frontend
                    if (window.sessionManager && data.token && data.expires_in) {
                        window.sessionManager.storeSessionToken(data.token, data.expires_in, data.browser_id);
                    }

                    alert('Login successful! Redirecting to dashboard...');
                    window.location.href = 'dashboard.php';
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error verifying OTP');
            });
        });

        loginForm.addEventListener('submit', (e) => {
            e.preventDefault();
            if (!loginOtpVerified) {
                sendLoginOtp();
            }
        });

        // ============== MODAL CONTROLS ==============

        if (joinBtn) {
            joinBtn.addEventListener('click', (e) => {
                e.preventDefault();
                authOverlay.classList.add('visible');
                authOverlay.setAttribute('aria-hidden', 'false');
            });
        }

        authCloseBtn.addEventListener('click', () => {
            authOverlay.classList.remove('visible');
            authOverlay.setAttribute('aria-hidden', 'true');
            loginOtpSection.classList.add('hidden');
            otpSection.classList.add('hidden');
            loginEmail.value = '';
            loginPassword.value = '';
            regName.value = '';
            regEmail.value = '';
            regPhone.value = '';
            regPassword.value = '';
            regConfirmPassword.value = '';
        });

        tabLogin.addEventListener('click', () => {
            tabLogin.classList.add('active');
            tabRegister.classList.remove('active');
            loginForm.classList.remove('hidden');
            registerForm.classList.add('hidden');
            document.getElementById('loginFooter').classList.remove('hidden');
            document.getElementById('registerFooter').classList.add('hidden');
            loginOtpSection.classList.add('hidden');
            otpSection.classList.add('hidden');
        });

        tabRegister.addEventListener('click', () => {
            tabRegister.classList.add('active');
            tabLogin.classList.remove('active');
            registerForm.classList.remove('hidden');
            loginForm.classList.add('hidden');
            document.getElementById('registerFooter').classList.remove('hidden');
            document.getElementById('loginFooter').classList.add('hidden');
            otpSection.classList.add('hidden');
            loginOtpSection.classList.add('hidden');
        });

        gotoLogin.addEventListener('click', (e) => {
            e.preventDefault();
            tabLogin.click();
        });

        gotoRegister.addEventListener('click', (e) => {
            e.preventDefault();
            tabRegister.click();
        });

        authOverlay.addEventListener('click', (e) => {
            if (e.target === authOverlay) {
                authOverlay.classList.remove('visible');
                authOverlay.setAttribute('aria-hidden', 'true');
                loginOtpSection.classList.add('hidden');
                otpSection.classList.add('hidden');
            }
        });

        // Handle logout with session manager
        function handleLogout(e) {
            e.preventDefault();
            if (window.sessionManager) {
                if (confirm('Are you sure you want to logout?')) {
                    window.sessionManager.logout();
                }
            } else {
                // Fallback if session manager not loaded
                window.location.href = 'logout.php';
            }
        }
    </script>

</body>
</html>