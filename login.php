<?php
// login.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once 'config/database.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    // Redirect based on role
    if ($_SESSION['user_role'] == 'admin') {
        header("Location: admin-dashboard.php");
    } else {
        header("Location: user-dashboard.php");
    }
    exit();
}

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

// Handle Login
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    // Validate input
    if (empty($email) || empty($password)) {
        $error = "Please enter email and password";
    } else {
        try {
            // Check login attempts (prevent brute force)
            $ip = $_SERVER['REMOTE_ADDR'];
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM login_attempts 
                WHERE ip_address = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE) 
                AND was_successful = FALSE
            ");
            $stmt->execute([$ip]);
            $attempts = $stmt->fetchColumn();
            
            if ($attempts >= 5) {
                $error = "Too many failed attempts. Please try again later.";
            } else {
                // Find user by email
                $stmt = $db->prepare("
                    SELECT id, full_name, email, password_hash, role 
                    FROM users WHERE email = ?
                ");
                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user && password_verify($password, $user['password_hash'])) {
                        // Successful login
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['full_name'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_role'] = $user['role'];
                        
                        // Update last login
                        $update = $db->prepare("
                            UPDATE users SET last_login = NOW() WHERE id = ?
                        ");
                        $update->execute([$user['id']]);
                        
                        // Log successful attempt
                        $log = $db->prepare("
                            INSERT INTO login_attempts (email, ip_address, was_successful) VALUES (?, ?, TRUE)
                        ");
                        $log->execute([$email, $ip]);
                        
                        // Redirect based on role
                        if ($user['role'] == 'admin') {
                            header("Location: admin-dashboard.php");
                        } else {
                            header("Location: user-dashboard.php");
                        }
                        exit();
                } else {
                    // Failed login
                    $error = "Invalid email or password";
                    
                    // Log failed attempt
                    $log = $db->prepare("
                        INSERT INTO login_attempts (email, ip_address, was_successful) VALUES (?, ?, FALSE)
                    ");
                    $log->execute([$email, $ip]);
                }
            }
        } catch(PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $error = "System error. Please try again later.";
        }
    }
}

// Handle Registration
if (isset($_POST['register'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $terms = isset($_POST['terms']);
    
    // Validation
    $errors = [];
    
    if (empty($full_name) || strlen($full_name) < 2) {
        $errors[] = "Please enter your full name";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address";
    }
    
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters";
    }
    
    if (!preg_match("/[A-Z]/", $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    
    if (!preg_match("/[0-9]/", $password)) {
        $errors[] = "Password must contain at least one number";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    if (!$terms) {
        $errors[] = "You must agree to the terms of use";
    }
    
    if (empty($errors)) {
        try {
            // Check if email exists
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = "Email already registered";
            } else {
                // Generate username from email
                // Create user
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                
                $stmt = $db->prepare("
                    INSERT INTO users (full_name, email, password_hash, role) 
                    VALUES (?, ?, ?, 'volunteer')
                ");
                
                if ($stmt->execute([$full_name, $email, $password_hash])) {
                    $success = "Registration successful! You can now log in.";
                    
                    // Auto-redirect to login after 3 seconds
                    header("refresh:3;url=login.php");
                }
            }
        } catch(PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            $errors[] = "Registration failed. Please try again.";
        }
    }
    
    if (!empty($errors)) {
        $error = implode("<br>", $errors);
    }
}

// Handle Password Reset Request
if (isset($_POST['reset_password'])) {
    $email = trim($_POST['email']);
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address";
    } else {
        try {
            // Check if user exists
            $stmt = $db->prepare("SELECT id, full_name FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Generate reset token
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Delete old tokens
                $stmt = $db->prepare("DELETE FROM password_resets WHERE user_id = ?");
                $stmt->execute([$user['id']]);
                
                // Insert new token
                $stmt = $db->prepare("
                    INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)
                ");
                $stmt->execute([$user['id'], $token, $expires]);
                
                // In production, send email with reset link
                // $reset_link = "https://yourdomain.com/reset-password.php?token=$token";
                
                $success = "Password reset link has been sent to your email (demo).";
            } else {
                // Don't reveal if email exists
                $success = "If the email exists, a reset link has been sent.";
            }
        } catch(PDOException $e) {
            error_log("Password reset error: " . $e->getMessage());
            $error = "System error. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in · Wildlife Sanctuary</title>
    <!-- professional, no emoji, nature imagery -->
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        body {
            background-color: #ecf7f1;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* navigation – text only */
        .navbar {
            background: #166a39;
            box-shadow: 0 6px 14px rgba(20, 70, 20, 0.3);
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0.8rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .nav-logo {
            font-weight: 600;
            font-size: 1.8rem;
            letter-spacing: 1px;
            color: white;
            background: rgba(255,255,255,0.07);
            padding: 0.3rem 1.5rem;
            border-radius: 40px;
            border: 1px solid #7ec09b;
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 2rem;
            flex-wrap: wrap;
        }

        .nav-link {
            color: #e2f5e6;
            font-weight: 500;
            font-size: 1.05rem;
            padding: 0.5rem 0.2rem;
            border-bottom: 2px solid transparent;
            transition: 0.2s;
            text-decoration: none;
        }

        .nav-link:hover {
            border-bottom-color: #bef5cf;
            color: white;
        }

        .hamburger {
            display: none;
            flex-direction: column;
            gap: 5px;
        }
        .hamburger span { width: 28px; height: 3px; background: white; border-radius: 3px; }

        /* auth container – two column layout (form + nature image) */
        .auth-container {
            max-width: 1300px;
            margin: 3rem auto;
            padding: 0 2rem;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            align-items: stretch;
            flex: 1;
        }

        /* left side forms */
        .auth-wrapper {
            background: white;
            border-radius: 60px;
            box-shadow: 0 25px 40px -12px #1a6f37;
            padding: 2.8rem 2.5rem;
            border: 1px solid #caecce;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .auth-form-box h2 {
            font-size: 2.6rem;
            color: #1f693d;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .auth-subtitle {
            font-size: 1.1rem;
            color: #3f7153;
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #1b5e35;
            margin-bottom: 0.4rem;
        }

        .form-input {
            width: 100%;
            padding: 1rem 1.5rem;
            border: 2px solid #c7e9d3;
            border-radius: 60px;
            font-size: 1rem;
            background: #fafffc;
            transition: 0.15s;
        }

        .form-input:focus {
            border-color: #2f9b57;
            outline: none;
        }

        .form-group.checkbox {
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }
        .form-group.checkbox label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 400;
        }

        .btn-primary {
            background: #1d8143;
            color: white;
            border: none;
            padding: 1.1rem;
            border-radius: 60px;
            font-size: 1.3rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.15s;
            width: 100%;
            border: 1px solid #8ccba7;
        }

        .btn-primary:hover {
            background: #2aa558;
        }

        .form-message {
            margin-top: 1rem;
            padding: 0.8rem;
            border-radius: 30px;
            text-align: center;
            font-weight: 500;
        }
        .form-message.success {
            background: #dcf5e3;
            color: #136832;
        }
        .form-message.error {
            background: #fce1db;
            color: #a53f2b;
        }

        .auth-links {
            margin-top: 2rem;
            text-align: center;
        }
        .auth-links a {
            color: #1f7a42;
            text-decoration: none;
            font-weight: 600;
        }
        .auth-links a:hover {
            text-decoration: underline;
        }
        .auth-links p {
            margin-top: 1rem;
            color: #2c543c;
        }

        .hidden {
            display: none;
        }

        /* right side – professional nature image with text overlay (no emoji) */
        .auth-illustration {
            background: linear-gradient( rgba(20, 80, 40, 0.6), rgba(6, 60, 25, 0.7) ), 
            url('https://images.pexels.com/photos/457882/pexels-photo-457882.jpeg?auto=compress&cs=tinysrgb&w=1260&h=900&dpr=2') center/cover no-repeat;
            border-radius: 60px;
            box-shadow: 0 25px 35px -12px #146535;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2.5rem;
            color: white;
            text-align: center;
            border: 3px solid #b3e3c2;
        }

        .illustration-content {
            max-width: 450px;
            background: rgba(0, 35, 15, 0.5);
            backdrop-filter: blur(5px);
            padding: 3rem 2rem;
            border-radius: 70px;
            border: 1px solid rgba(255,255,255,0.25);
        }

        .illustration-content h3 {
            font-size: 2.6rem;
            font-weight: 600;
            margin-bottom: 1.2rem;
            line-height: 1.3;
        }

        .illustration-content p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            opacity: 0.95;
        }

        .illustration-features p {
            text-align: left;
            font-size: 1.2rem;
            margin: 1rem 0;
            border-bottom: 1px solid #94d8a9;
            padding-bottom: 0.5rem;
        }

        /* footer */
        .footer {
            background: #155e34;
            color: #dcf5e0;
            text-align: center;
            padding: 1.5rem;
            margin-top: 2rem;
        }

        @media (max-width: 900px) {
            .auth-container { grid-template-columns: 1fr; }
            .nav-menu { display: none; }
            .hamburger { display: flex; }
        }
    </style>
</head>
<body>
    <!-- navigation – no emoji -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">WILDLIFE SANCTUARY</div>
            <div class="nav-menu" id="navMenu">
                <a href="index.php" class="nav-link">Home</a>
                <a href="animals.php" class="nav-link">Residents</a>
                <a href="about.php" class="nav-link">About</a>
                <a href="awareness.php" class="nav-link">Awareness</a>
                <a href="gallery.php" class="nav-link">Gallery</a>
                <a href="contact.php" class="nav-link">Contact</a>
            </div>
            <div class="hamburger" id="hamburger">
                <span></span><span></span><span></span>
            </div>
        </div>
    </nav>

    <!-- auth container: forms (no emoji) + nature imagery -->
    <div class="auth-container">
        <!-- left side: forms (login / register / reset) -->
        <div class="auth-wrapper">
            <!-- Display messages -->
            <?php if($error): ?>
                <div class="form-message error"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if($success): ?>
                <div class="form-message success"><?php echo $success; ?></div>
            <?php endif; ?>

            <!-- login form -->
            <div class="auth-form-box" id="loginBox" <?php echo (isset($_POST['register']) || isset($_POST['reset_password'])) ? 'style="display:none;"' : ''; ?>>
                <h2>Welcome back</h2>
                <p class="auth-subtitle">Sign in to your sanctuary account</p>

                <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <input type="hidden" name="login" value="1">
                    <div class="form-group">
                        <label for="loginEmail">Email or username</label>
                        <input type="text" id="loginEmail" name="email" class="form-input" placeholder="your@email.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="loginPassword">Password</label>
                        <input type="password" id="loginPassword" name="password" class="form-input" placeholder="••••••••" required>
                    </div>
                    <div class="form-group checkbox">
                        <label><input type="checkbox" name="remember"> Keep me signed in</label>
                    </div>
                    <button type="submit" class="btn-primary">Sign in</button>
                </form>

                <div class="auth-links">
                    <a href="#" onclick="showPasswordReset(); return false;">Forgot password?</a>
                    <p>New to the sanctuary? <a href="#" onclick="toggleForms(); return false;">Create account</a></p>
                </div>
            </div>

            <!-- register form (hidden by default) -->
            <div class="auth-form-box hidden" id="registerBox">
                <h2>Join the sanctuary</h2>
                <p class="auth-subtitle">Become part of our conservation community</p>

                <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <input type="hidden" name="register" value="1">
                    <div class="form-group">
                        <label for="regName">Full name</label>
                        <input type="text" id="regName" name="full_name" class="form-input" placeholder="Alex Rivera" value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="regEmail">Email address</label>
                        <input type="email" id="regEmail" name="email" class="form-input" placeholder="alex@example.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="regPassword">Password</label>
                        <input type="password" id="regPassword" name="password" class="form-input" placeholder="Min. 8 characters" required>
                        <small style="color:#2e6a42;">At least 8 chars, 1 uppercase, 1 number</small>
                    </div>
                    <div class="form-group">
                        <label for="regConfirmPassword">Confirm password</label>
                        <input type="password" id="regConfirmPassword" name="confirm_password" class="form-input" placeholder="••••••••" required>
                    </div>
                    <div class="form-group checkbox">
                        <label><input type="checkbox" name="terms" <?php echo isset($_POST['terms']) ? 'checked' : ''; ?> required> I agree to the terms of use</label>
                    </div>
                    <button type="submit" class="btn-primary">Create account</button>
                </form>

                <div class="auth-links">
                    <p>Already a member? <a href="#" onclick="toggleForms(); return false;">Sign in</a></p>
                </div>
            </div>

            <!-- password reset form (hidden) -->
            <div class="auth-form-box hidden" id="resetBox">
                <h2>Reset password</h2>
                <p class="auth-subtitle">We'll send a reset link to your email</p>

                <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <input type="hidden" name="reset_password" value="1">
                    <div class="form-group">
                        <label for="resetEmail">Email address</label>
                        <input type="email" id="resetEmail" name="email" class="form-input" placeholder="your@email.com" required>
                    </div>
                    <button type="submit" class="btn-primary">Send reset link</button>
                </form>

                <div class="auth-links">
                    <p><a href="#" onclick="showLoginForm(); return false;">← Back to sign in</a></p>
                </div>
            </div>
        </div>

        <!-- right side: professional nature imagery & text (no emoji) -->
        <div class="auth-illustration">
            <div class="illustration-content">
                <h3>Wildlife sanctuary</h3>
                <p>Join our mission to protect native habitats and endangered species.</p>
                <div class="illustration-features">
                    <p>✓ Track sanctuary residents</p>
                    <p>✓ Volunteer opportunities</p>
                    <p>✓ Exclusive conservation news</p>
                    <p>✓ Support habitat restoration</p>
                </div>
            </div>
        </div>
    </div>

    <!-- footer -->
    <footer class="footer">
        <p>© 2026 Wildlife Sanctuary – protecting nature since 1998</p>
    </footer>

    <script>
        // form toggling functions
        function toggleForms() {
            const loginBox = document.getElementById('loginBox');
            const registerBox = document.getElementById('registerBox');
            
            if (loginBox.style.display === 'none') {
                loginBox.style.display = 'block';
                registerBox.style.display = 'none';
            } else {
                loginBox.style.display = 'none';
                registerBox.style.display = 'block';
            }
        }

        function showPasswordReset() {
            document.getElementById('loginBox').style.display = 'none';
            document.getElementById('resetBox').style.display = 'block';
        }

        function showLoginForm() {
            document.getElementById('resetBox').style.display = 'none';
            document.getElementById('loginBox').style.display = 'block';
        }

        // Show register form if there were registration errors
        <?php if(isset($_POST['register']) && !empty($errors)): ?>
        document.getElementById('loginBox').style.display = 'none';
        document.getElementById('registerBox').style.display = 'block';
        <?php endif; ?>

        // Show reset form if reset was attempted
        <?php if(isset($_POST['reset_password'])): ?>
        document.getElementById('loginBox').style.display = 'none';
        document.getElementById('resetBox').style.display = 'block';
        <?php endif; ?>

        // hamburger placeholder
        document.getElementById('hamburger')?.addEventListener('click', ()=>{
            alert('Navigation menu – fully responsive in production.');
        });
    </script>
</body>
</html>