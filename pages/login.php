<?php
/**
 * Login Page
 * School Management System
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect to dashboard if already logged in
requireGuest();

// Get flash message if any
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Login - School Management System</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#137fec",
                        "background-light": "#f6f7f8",
                        "background-dark": "#101922",
                    },
                    fontFamily: {
                        "display": ["Lexend", "sans-serif"]
                    },
                    borderRadius: {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                },
            },
        }
    </script>
    <style>
        body {
            font-family: 'Lexend', sans-serif;
        }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
    </style>
</head>
<body class="bg-background-light dark:bg-background-dark min-h-screen flex flex-col">
    <!-- Top Navigation Bar -->
    <header class="flex items-center justify-between whitespace-nowrap border-b border-solid border-[#dbe0e6] dark:border-[#2d3a4a] bg-white dark:bg-[#1a2633] px-10 py-3">
        <div class="flex items-center gap-4 text-[#111418] dark:text-white">
            <div class="size-8 text-primary">
                <svg fill="none" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                    <path d="M13.8261 30.5736C16.7203 29.8826 20.2244 29.4783 24 29.4783C27.7756 29.4783 31.2797 29.8826 34.1739 30.5736C36.9144 31.2278 39.9967 32.7669 41.3563 33.8352L24.8486 7.36089C24.4571 6.73303 23.5429 6.73303 23.1514 7.36089L6.64374 33.8352C8.00331 32.7669 11.0856 31.2278 13.8261 30.5736Z" fill="currentColor"></path>
                    <path clip-rule="evenodd" d="M39.998 35.764C39.9944 35.7463 39.9875 35.7155 39.9748 35.6706C39.9436 35.5601 39.8949 35.4259 39.8346 35.2825C39.8168 35.2403 39.7989 35.1993 39.7813 35.1602C38.5103 34.2887 35.9788 33.0607 33.7095 32.5189C30.9875 31.8691 27.6413 31.4783 24 31.4783C20.3587 31.4783 17.0125 31.8691 14.2905 32.5189C12.0012 33.0654 9.44505 34.3104 8.18538 35.1832C8.17384 35.2075 8.16216 35.233 8.15052 35.2592C8.09919 35.3751 8.05721 35.4886 8.02977 35.589C8.00356 35.6848 8.00039 35.7333 8.00004 35.7388C8.00004 35.739 8 35.7393 8.00004 35.7388C8.00004 35.7641 8.0104 36.0767 8.68485 36.6314C9.34546 37.1746 10.4222 37.7531 11.9291 38.2772C14.9242 39.319 19.1919 40 24 40C28.8081 40 33.0758 39.319 36.0709 38.2772C37.5778 37.7531 38.6545 37.1746 39.3151 36.6314C39.9006 36.1499 39.9857 35.8511 39.998 35.764ZM4.95178 32.7688L21.4543 6.30267C22.6288 4.4191 25.3712 4.41909 26.5457 6.30267L43.0534 32.777C43.0709 32.8052 43.0878 32.8338 43.104 32.8629L41.3563 33.8352C43.104 32.8629 43.1038 32.8626 43.104 32.8629L43.1051 32.865L43.1065 32.8675L43.1101 32.8739L43.1199 32.8918C43.1276 32.906 43.1377 32.9246 43.1497 32.9473C43.1738 32.9925 43.2062 33.0545 43.244 33.1299C43.319 33.2792 43.4196 33.489 43.5217 33.7317C43.6901 34.1321 44 34.9311 44 35.7391C44 37.4427 43.003 38.7775 41.8558 39.7209C40.6947 40.6757 39.1354 41.4464 37.385 42.0552C33.8654 43.2794 29.133 44 24 44C18.867 44 14.1346 43.2794 10.615 42.0552C8.86463 41.4464 7.30529 40.6757 6.14419 39.7209C4.99695 38.7775 3.99999 37.4427 3.99999 35.7391C3.99999 34.8725 4.29264 34.0922 4.49321 33.6393C4.60375 33.3898 4.71348 33.1804 4.79687 33.0311C4.83898 32.9556 4.87547 32.8935 4.9035 32.8471C4.91754 32.8238 4.92954 32.8043 4.93916 32.7889L4.94662 32.777L4.95178 32.7688ZM35.9868 29.004L24 9.77997L12.0131 29.004C12.4661 28.8609 12.9179 28.7342 13.3617 28.6282C16.4281 27.8961 20.0901 27.4783 24 27.4783C27.9099 27.4783 31.5719 27.8961 34.6383 28.6282C35.082 28.7342 35.5339 28.8609 35.9868 29.004Z" fill="currentColor" fill-rule="evenodd"></path>
                </svg>
            </div>
            <h2 class="text-[#111418] dark:text-white text-lg font-bold leading-tight tracking-[-0.015em]">Bright Path Academy</h2>
        </div>
        <button class="flex min-w-[84px] cursor-pointer items-center justify-center rounded-lg h-10 px-4 bg-primary text-white text-sm font-bold leading-normal tracking-[0.015em] hover:bg-primary/90 transition-colors">
            <span class="truncate">Contact Support</span>
        </button>
    </header>

    <!-- Main Content Area -->
    <main class="flex-1 flex items-center justify-center p-6 bg-primary/5">
        <div class="w-full max-w-[440px]">
            <!-- Login Card -->
            <div class="bg-white dark:bg-[#1a2633] shadow-xl rounded-xl overflow-hidden border border-[#dbe0e6] dark:border-[#2d3a4a]">
                <!-- School Header Section -->
                <div class="pt-8 pb-4 flex flex-col items-center">
                    <div class="w-20 h-20 bg-primary/10 rounded-full flex items-center justify-center mb-4">
                        <span class="material-symbols-outlined text-primary text-4xl">school</span>
                    </div>
                    <h1 class="text-[#111418] dark:text-white text-2xl font-bold leading-tight px-4 text-center">Staff Login</h1>
                    <p class="text-[#617589] dark:text-[#a0b0c0] text-sm mt-1">Access the School Management Portal</p>
                </div>

                <!-- Flash Message -->
                <?php if ($flash): ?>
                <div id="flash-message" class="mx-8 mb-4 p-4 rounded-lg <?php echo $flash['type'] === 'error' ? 'bg-red-100 text-red-700 border border-red-200' : 'bg-green-100 text-green-700 border border-green-200'; ?>">
                    <?php echo htmlspecialchars($flash['message']); ?>
                </div>
                <?php endif; ?>

                <!-- Error Message Container (for JS errors) -->
                <div id="error-message" class="mx-8 mb-4 p-4 rounded-lg bg-red-100 text-red-700 border border-red-200 hidden"></div>

                <!-- Form Section -->
                <div class="px-8 pb-8 pt-4">
                    <form id="login-form" class="space-y-5">
                        <!-- Username Field -->
                        <div class="flex flex-col gap-2">
                            <label class="text-[#111418] dark:text-white text-base font-semibold leading-normal" for="username">
                                Username or Email Address
                            </label>
                            <input 
                                class="form-input w-full rounded-lg text-[#111418] dark:text-white focus:ring-2 focus:ring-primary/50 border border-[#dbe0e6] dark:border-[#2d3a4a] bg-white dark:bg-[#101922] h-14 placeholder:text-[#617589] px-4 text-base font-normal transition-all" 
                                placeholder="Enter your username or email" 
                                type="text"
                                id="username"
                                name="username"
                                required
                                autofocus
                            />
                        </div>

                        <!-- Password Field -->
                        <div class="flex flex-col gap-2">
                            <div class="flex justify-between items-center">
                                <label class="text-[#111418] dark:text-white text-base font-semibold leading-normal" for="password">
                                    Password
                                </label>
                                <a class="text-primary text-sm font-semibold hover:underline decoration-2" href="#">Forgot password?</a>
                            </div>
                            <div class="relative">
                                <input 
                                    class="form-input w-full rounded-lg text-[#111418] dark:text-white focus:ring-2 focus:ring-primary/50 border border-[#dbe0e6] dark:border-[#2d3a4a] bg-white dark:bg-[#101922] h-14 placeholder:text-[#617589] px-4 pr-12 text-base font-normal transition-all" 
                                    placeholder="Enter your password" 
                                    type="password"
                                    id="password"
                                    name="password"
                                    required
                                />
                                <div id="toggle-password" class="absolute right-4 top-1/2 -translate-y-1/2 text-[#617589] cursor-pointer hover:text-primary transition-colors">
                                    <span class="material-symbols-outlined">visibility</span>
                                </div>
                            </div>
                        </div>

                        <!-- Login Button -->
                        <div class="pt-2">
                            <button 
                                type="submit" 
                                id="login-btn"
                                class="w-full flex items-center justify-center rounded-lg h-14 bg-primary text-white text-lg font-bold hover:bg-primary/90 transition-all shadow-lg shadow-primary/20 active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <span id="btn-text">Login to Dashboard</span>
                                <span id="btn-loading" class="hidden">
                                    <svg class="animate-spin h-6 w-6 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                </span>
                            </button>
                        </div>
                    </form>

                    <!-- Help Text -->
                <div class="mt-8 pt-6 border-t border-[#f0f2f4] dark:border-[#2d3a4a] text-center">
                    <p class="text-[#617589] dark:text-[#a0b0c0] text-sm">
                        New staff member? <a class="text-primary font-semibold hover:underline" href="#">Request account</a>
                    </p>
                    <p class="text-[#617589] dark:text-[#a0b0c0] text-sm mt-2">
                        Student or parent? <a class="text-primary font-semibold hover:underline" href="/ghschool/pages/student-login.php">Student login</a> or <a class="text-primary font-semibold hover:underline" href="/ghschool/pages/parent-login.php">Parent login</a>
                    </p>
                </div>
                </div>
            </div>

            <!-- Footer Meta -->
            <div class="mt-6 text-center space-y-2">
                <p class="text-[#617589] dark:text-[#617589] text-xs">
                    &copy; <?php echo date('Y'); ?> Bright Path Academy Ghana. All Rights Reserved.
                </p>
                <div class="flex justify-center gap-4 text-xs font-medium text-primary/60">
                    <a class="hover:text-primary" href="#">Privacy Policy</a>
                    <a class="hover:text-primary" href="#">Terms of Service</a>
                </div>
            </div>
        </div>
    </main>

    <!-- Visual Decoration -->
    <div class="fixed top-0 left-0 w-full h-full pointer-events-none -z-10 overflow-hidden opacity-10">
        <div class="absolute top-[-10%] right-[-5%] w-[40%] h-[40%] bg-primary rounded-full blur-[120px]"></div>
        <div class="absolute bottom-[-10%] left-[-5%] w-[40%] h-[40%] bg-primary rounded-full blur-[120px]"></div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('login-form');
            const errorMessage = document.getElementById('error-message');
            const loginBtn = document.getElementById('login-btn');
            const btnText = document.getElementById('btn-text');
            const btnLoading = document.getElementById('btn-loading');
            const togglePassword = document.getElementById('toggle-password');
            const passwordInput = document.getElementById('password');

            // Toggle password visibility
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                this.querySelector('.material-symbols-outlined').textContent = type === 'password' ? 'visibility' : 'visibility_off';
            });

            // Form submission
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                // Show loading state
                loginBtn.disabled = true;
                btnText.classList.add('hidden');
                btnLoading.classList.remove('hidden');
                errorMessage.classList.add('hidden');

                const formData = {
                    username: document.getElementById('username').value,
                    password: document.getElementById('password').value
                };

                try {
                    const response = await fetch('/ghschool/api/auth/login.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(formData)
                    });

                    const data = await response.json();

                    if (data.success) {
                        // Redirect to dashboard
                        window.location.href = data.data.redirect || '/ghschool/pages/dashboard.php';
                    } else {
                        // Show error message
                        errorMessage.textContent = data.message || 'Login failed. Please try again.';
                        errorMessage.classList.remove('hidden');
                        
                        // Reset button state
                        loginBtn.disabled = false;
                        btnText.classList.remove('hidden');
                        btnLoading.classList.add('hidden');
                    }
                } catch (error) {
                    errorMessage.textContent = 'An error occurred. Please try again.';
                    errorMessage.classList.remove('hidden');
                    
                    // Reset button state
                    loginBtn.disabled = false;
                    btnText.classList.remove('hidden');
                    btnLoading.classList.add('hidden');
                }
            });

            // Auto-hide flash message after 5 seconds
            const flashMessage = document.getElementById('flash-message');
            if (flashMessage) {
                setTimeout(() => {
                    flashMessage.style.opacity = '0';
                    flashMessage.style.transition = 'opacity 0.5s';
                    setTimeout(() => flashMessage.remove(), 500);
                }, 5000);
            }
        });
    </script>
</body>
</html>
