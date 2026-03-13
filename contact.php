<?php
// contact.php
session_start();
require_once 'config/database.php';

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $name = trim(htmlspecialchars($_POST['name']));
    $email = trim(filter_var($_POST['email'], FILTER_SANITIZE_EMAIL));
    $reason = $_POST['reason'];
    $message = trim(htmlspecialchars($_POST['message']));
    
    // Validation
    $errors = [];
    
    if (empty($name) || strlen($name) < 2) {
        $errors[] = "Please enter your full name";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address";
    }
    
    if (empty($message) || strlen($message) < 10) {
        $errors[] = "Message must be at least 10 characters";
    }
    
    if (empty($errors)) {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // Insert into database
            $stmt = $db->prepare("
                INSERT INTO contact_messages (name, email, reason, message, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $name,
                $email,
                $reason,
                $message,
                $_SERVER['REMOTE_ADDR'],
                $_SERVER['HTTP_USER_AGENT']
            ]);
            
            $message_id = $db->lastInsertId();
            
            // Send email notification to sanctuary staff
            $to = "contact@wildlifesanctuary.org"; // Change to your email
            $subject = "New Contact Form Submission - Wildlife Sanctuary";
            
            $email_message = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; }
                    .message-container { background: #f0f8f2; padding: 20px; border-radius: 10px; }
                    .field { margin: 10px 0; }
                    .label { font-weight: bold; color: #1d6539; }
                </style>
            </head>
            <body>
                <h2>New Contact Form Submission</h2>
                <div class='message-container'>
                    <div class='field'><span class='label'>Name:</span> $name</div>
                    <div class='field'><span class='label'>Email:</span> $email</div>
                    <div class='field'><span class='label'>Reason:</span> " . ucfirst($reason) . "</div>
                    <div class='field'><span class='label'>Message:</span><br>" . nl2br($message) . "</div>
                    <div class='field'><span class='label'>IP Address:</span> {$_SERVER['REMOTE_ADDR']}</div>
                </div>
            </body>
            </html>
            ";
            
            $headers = "MIME-Version: 1.0" . "\r\n";
            $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
            $headers .= "From: $email" . "\r\n";
            $headers .= "Reply-To: $email" . "\r\n";
            
            // Uncomment in production
            // mail($to, $subject, $email_message, $headers);
            
            // Send auto-reply to user
            $user_subject = "Thank you for contacting Wildlife Sanctuary";
            $user_message = "
            <html>
            <body style='font-family: Arial, sans-serif;'>
                <div style='background: #f0f8f2; padding: 20px; border-radius: 10px;'>
                    <h2 style='color: #1d6539;'>Thank you for reaching out, $name!</h2>
                    <p>We have received your inquiry regarding <strong>" . ucfirst($reason) . "</strong>.</p>
                    <p>Our team will respond within 2 business days.</p>
                    <div style='margin: 20px 0; padding: 15px; background: white; border-left: 4px solid #1d7542;'>
                        <p><strong>Your message:</strong></p>
                        <p>" . nl2br($message) . "</p>
                    </div>
                    <p>In the meantime, you can explore our <a href='https://yourdomain.com/visit.php' style='color: #1d7542;'>visitor information</a>.</p>
                    <p style='margin-top: 30px;'>Warm regards,<br>Wildlife Sanctuary Team</p>
                </div>
            </body>
            </html>
            ";
            
            $user_headers = "MIME-Version: 1.0" . "\r\n";
            $user_headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
            $user_headers .= "From: Wildlife Sanctuary <noreply@wildlifesanctuary.org>" . "\r\n";
            
            // Uncomment in production
            // mail($email, $user_subject, $user_message, $user_headers);
            
            $success_message = "Thank you for contacting us! We'll respond within 2 business days.";
            
            // Optional: Store in session for display
            $_SESSION['contact_success'] = $success_message;
            
        } catch(PDOException $e) {
            error_log("Contact form error: " . $e->getMessage());
            $error_message = "Sorry, we couldn't process your message. Please try again later.";
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}

// Check if user is logged in (for prefilling form)
$logged_in_user = null;
if (isset($_SESSION['user_id'])) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        $stmt = $db->prepare("SELECT full_name, email FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $logged_in_user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error fetching user: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Contact Wildlife Sanctuary – Reach our conservation team, plan your visit, or ask about programs.">
    <title>Contact us | Wildlife Sanctuary</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        body {
            background-color: #f5fbf7;
            color: #1c402c;
            line-height: 1.5;
        }

        /* navigation – clean, text-only, no emoji */
        .navbar {
            background: #104d30;
            box-shadow: 0 6px 14px rgba(20, 60, 20, 0.3);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0.9rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .nav-logo {
            font-weight: 600;
            font-size: 1.8rem;
            letter-spacing: 1px;
            color: white;
            background: rgba(255, 255, 255, 0.06);
            padding: 0.3rem 1.4rem;
            border-radius: 40px;
            border: 1px solid #6ca383;
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 2rem;
            flex-wrap: wrap;
        }

        .nav-link {
            color: #e0f0e2;
            font-weight: 500;
            font-size: 1.05rem;
            padding: 0.5rem 0.2rem;
            border-bottom: 2px solid transparent;
            transition: 0.2s;
            text-decoration: none;
        }

        .nav-link:hover,
        .nav-link.active {
            border-bottom-color: #c2f0cc;
            color: white;
        }

        .logout-btn {
            background: transparent;
            border: 1px solid #85ba9b;
            border-radius: 40px;
            padding: 0.4rem 1.5rem;
            cursor: pointer;
        }

        .hamburger {
            display: none;
            flex-direction: column;
            gap: 5px;
        }
        .hamburger span { width: 28px; height: 3px; background: white; border-radius: 3px; }

        /* page header (nature background) */
        .page-header {
            background: linear-gradient( rgba(20, 70, 35, 0.8), rgba(8, 50, 22, 0.85) ), 
            url('https://images.pexels.com/photos/457882/pexels-photo-457882.jpeg?auto=compress&cs=tinysrgb&w=1260&h=400&dpr=2') center/cover no-repeat;
            padding: 4.5rem 2rem;
            text-align: center;
            color: white;
        }
        .page-header h1 {
            font-size: 3.5rem;
            font-weight: 600;
            letter-spacing: -0.02em;
        }
        .page-header p {
            font-size: 1.4rem;
            max-width: 750px;
            margin: 1rem auto 0;
            font-weight: 300;
            opacity: 0.95;
        }

        /* main container */
        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 4rem 2rem;
        }

        /* Alert messages */
        .alert {
            padding: 1.2rem 2rem;
            border-radius: 50px;
            margin-bottom: 2rem;
            font-weight: 500;
        }
        .alert-success {
            background: #e1f7e5;
            color: #0d5e2d;
            border: 2px solid #8fdcab;
        }
        .alert-error {
            background: #ffe8e8;
            color: #b34141;
            border: 2px solid #ffc9c9;
        }

        /* contact intro + two column layout */
        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 3rem;
            align-items: start;
        }

        /* sanctuary info cards – no icons, clean text */
        .info-card {
            background: white;
            border-radius: 32px;
            padding: 2rem 2.2rem;
            box-shadow: 0 20px 35px -10px #bdd8c5;
            border: 1px solid #d3ead9;
            margin-bottom: 2rem;
        }
        .info-card h2 {
            font-size: 2rem;
            color: #1d6539;
            margin-bottom: 0.8rem;
            font-weight: 600;
            border-left: 8px solid #1f7540;
            padding-left: 1.2rem;
        }
        .info-detail {
            margin: 1.8rem 0;
        }
        .info-line {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin: 1.2rem 0;
            font-size: 1.18rem;
        }
        .info-line strong {
            min-width: 110px;
            color: #1b5434;
        }
        .info-line span, .info-line a {
            color: #2f4d37;
            text-decoration: none;
            font-weight: 400;
        }
        .info-line a:hover {
            text-decoration: underline;
            color: #0a5c2a;
        }
        .visit-note {
            background: #e3f3e8;
            border-radius: 30px;
            padding: 1.5rem;
            font-size: 1.1rem;
            border: 1px solid #a9ceb5;
            margin-top: 1.8rem;
        }

        /* contact form – professional, no icons */
        .form-card {
            background: white;
            border-radius: 40px;
            padding: 2.6rem;
            box-shadow: 0 25px 40px -14px #a8cfb7;
            border: 1px solid #c6e2cf;
        }
        .form-card h2 {
            font-size: 2.3rem;
            color: #1a6037;
            margin-bottom: 2rem;
            font-weight: 600;
        }
        .form-group {
            margin-bottom: 1.8rem;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #1a4f30;
            margin-bottom: 0.4rem;
            font-size: 1.1rem;
        }
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 1rem 1.5rem;
            border: 2px solid #cfead9;
            border-radius: 60px;
            font-size: 1.1rem;
            background: #fafffc;
            transition: 0.2s;
        }
        .form-group textarea {
            border-radius: 30px;
            resize: vertical;
            min-height: 150px;
        }
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: #287a48;
            outline: none;
            background: white;
        }
        .btn-submit {
            background: #1d7542;
            color: white;
            border: none;
            padding: 1.2rem 2.5rem;
            font-size: 1.3rem;
            font-weight: 600;
            border-radius: 60px;
            cursor: pointer;
            transition: all 0.2s;
            width: 100%;
            box-shadow: 0 10px 20px -8px #155a32;
        }
        .btn-submit:hover {
            background: #279854;
            transform: translateY(-3px);
            box-shadow: 0 16px 25px -10px #0a4d25;
        }

        /* map + visit section (pure imagery) */
        .map-section {
            margin-top: 5rem;
        }
        .map-title {
            font-size: 2.3rem;
            color: #1a5632;
            margin-bottom: 1.8rem;
            font-weight: 600;
            border-left: 10px solid #266d3e;
            padding-left: 1.5rem;
        }
        .map-container {
            border-radius: 48px;
            overflow: hidden;
            box-shadow: 0 25px 35px -12px #1f5f38;
            border: 3px solid #bbddc4;
            height: 450px;
            background: #aacbb6;
        }
        .map-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        /* footer */
        .footer {
            background: #12412b;
            color: #dfefdf;
            padding: 3.5rem 2rem 1rem;
            margin-top: 4rem;
        }
        .footer-content {
            max-width: 1300px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 2.5rem;
        }
        .footer-section h3 {
            color: white;
            font-weight: 600;
            margin-bottom: 1.2rem;
        }
        .footer-section ul {
            list-style: none;
        }
        .footer-section li {
            margin: 0.6rem 0;
        }
        .footer-section a {
            color: #c2e6cd;
            text-decoration: none;
        }
        .footer-bottom {
            text-align: center;
            padding-top: 2.8rem;
            font-size: 1rem;
            border-top: 1px solid #3c7b57;
        }

        @media (max-width: 850px) {
            .nav-menu { display: none; }
            .hamburger { display: flex; }
            .contact-grid { grid-template-columns: 1fr; }
            .page-header h1 { font-size: 2.6rem; }
        }
    </style>
</head>
<body>
    <!-- navigation – strictly text, no emoji -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">WILDLIFE SANCTUARY</div>
            <div class="nav-menu" id="navMenu">
                <a href="index.php" class="nav-link">Home</a>
                <a href="animals.php" class="nav-link">Species</a>
                <a href="about.php" class="nav-link">About</a>
                <a href="awareness.php" class="nav-link">Programs</a>
                <a href="gallery.php" class="nav-link">Gallery</a>
                <a href="contact.php" class="nav-link active">Contact</a>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="dashboard.php" class="nav-link">Dashboard</a>
                    <?php if($_SESSION['user_role'] == 'admin' || $_SESSION['user_role'] == 'sanctuary_manager'): ?>
                        <a href="admin-dashboard.php" class="nav-link">Admin</a>
                    <?php endif; ?>
                    <a href="logout.php" class="nav-link logout-btn">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="nav-link auth-link">Sign in</a>
                <?php endif; ?>
            </div>
            <div class="hamburger" id="hamburger">
                <span></span><span></span><span></span>
            </div>
        </div>
    </nav>

    <!-- page header (professional sanctuary image) -->
    <div class="page-header">
        <h1>Contact the sanctuary</h1>
        <p>Reach our rangers, plan your visit, or support conservation</p>
    </div>

    <div class="container">
        <!-- Display success/error messages -->
        <?php if($success_message): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php elseif($error_message): ?>
            <div class="alert alert-error"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <!-- two column grid: info + form -->
        <div class="contact-grid">
            <!-- left side: sanctuary details (text only, professional) -->
            <div>
                <div class="info-card">
                    <h2>Visitor information</h2>
                    <div class="info-detail">
                        <div class="info-line">
                            <strong>Address:</strong>
                            <span>3082 Forest Ridge, Sanctuary Valley, CA 95428</span>
                        </div>
                        <div class="info-line">
                            <strong>Phone:</strong>
                            <a href="tel:+15597864213">+1 (559) 786-4213</a>
                        </div>
                        <div class="info-line">
                            <strong>Email:</strong>
                            <a href="mailto:visit@wildlifesanctuary.org">visit@wildlifesanctuary.org</a>
                        </div>
                        <div class="info-line">
                            <strong>Hours:</strong>
                            <span>Wednesday – Sunday, 9:00 AM – 5:00 PM</span>
                        </div>
                    </div>
                    <div class="visit-note">
                        <p style="font-weight:600; font-size:1.25rem; margin-bottom:0.5rem;">Guided tours & group visits</p>
                        <p>Please book at least 3 days in advance. School and research groups welcome.</p>
                    </div>
                </div>

                <div class="info-card">
                    <h2>Conservation contact</h2>
                    <div class="info-line">
                        <strong>Programs:</strong>
                        <a href="mailto:education@wildlifesanctuary.org">education@wildlifesanctuary.org</a>
                    </div>
                    <div class="info-line">
                        <strong>Volunteer:</strong>
                        <a href="mailto:volunteer@wildlifesanctuary.org">volunteer@wildlifesanctuary.org</a>
                    </div>
                    <div class="info-line">
                        <strong>Media:</strong>
                        <a href="mailto:press@wildlifesanctuary.org">press@wildlifesanctuary.org</a>
                    </div>
                </div>
            </div>

            <!-- right side: contact form (no icons) -->
            <div class="form-card">
                <h2>Send a message</h2>
                <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <div class="form-group">
                        <label for="name">Full name</label>
                        <input type="text" id="name" name="name" 
                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : (isset($logged_in_user['full_name']) ? htmlspecialchars($logged_in_user['full_name']) : ''); ?>" 
                               placeholder="e.g., Alex Rivera" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email address</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : (isset($logged_in_user['email']) ? htmlspecialchars($logged_in_user['email']) : ''); ?>" 
                               placeholder="alex@example.com" required>
                    </div>
                    <div class="form-group">
                        <label for="reason">Inquiry type</label>
                        <select id="reason" name="reason">
                            <option value="visit" <?php echo (isset($_POST['reason']) && $_POST['reason'] == 'visit') ? 'selected' : ''; ?>>Planning a visit</option>
                            <option value="volunteer" <?php echo (isset($_POST['reason']) && $_POST['reason'] == 'volunteer') ? 'selected' : ''; ?>>Volunteer / internship</option>
                            <option value="program" <?php echo (isset($_POST['reason']) && $_POST['reason'] == 'program') ? 'selected' : ''; ?>>Education program</option>
                            <option value="other" <?php echo (isset($_POST['reason']) && $_POST['reason'] == 'other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="message">Message</label>
                        <textarea id="message" name="message" placeholder="Your questions, date of visit, or feedback..." required><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                    </div>
                    <button type="submit" class="btn-submit">Submit inquiry</button>
                </form>
                <p style="margin-top: 1.5rem; color: #1f623c; font-size: 0.95rem; text-align:center;">We reply within 2 business days.</p>
            </div>
        </div>

        <!-- map / sanctuary image section (professional nature imagery) -->
        <div class="map-section">
            <h2 class="map-title">Find us — sanctuary entrance</h2>
            <div class="map-container">
                <!-- high‑res nature landscape, acts as map placeholder (professional) -->
                <img src="https://images.pexels.com/photos/417102/pexels-photo-417102.jpeg?auto=compress&cs=tinysrgb&w=1260&h=600&dpr=2" 
                     alt="Aerial view of wildlife sanctuary forest and hills">
            </div>
            <p style="margin-top:1.2rem; font-size:1.1rem; color:#2b623f;">From highway 41, follow Sanctuary Road east for 3 miles. Parking available at the visitor center.</p>
        </div>
    </div>

    <!-- footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>Wildlife Sanctuary</h3>
                <p>Non‑profit protecting native habitats since 1994. Your visit supports conservation.</p>
            </div>
            <div class="footer-section">
                <h3>Information</h3>
                <ul>
                    <li><a href="about.php">About us</a></li>
                    <li><a href="awareness.php">Programs</a></li>
                    <li><a href="contact.php">Contact & visits</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Contact stats</h3>
                <p>Messages in queue: 
                <?php
                // Show unread message count (admin only)
                if (isset($_SESSION['user_role']) && ($_SESSION['user_role'] == 'admin' || $_SESSION['user_role'] == 'sanctuary_manager')) {
                    try {
                        $db = (new Database())->getConnection();
                        $stmt = $db->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'");
                        $count = $stmt->fetchColumn();
                        echo $count;
                    } catch(Exception $e) {
                        echo "0";
                    }
                } else {
                    echo "—";
                }
                ?>
                </p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© 2026 Wildlife Sanctuary Portal – all photographs accredited to Pexels / sanctuary archive</p>
        </div>
    </footer>

    <script>
        // simple hamburger placeholder
        document.getElementById('hamburger')?.addEventListener('click', ()=>{
            alert('Navigation menu – would open in full responsive build.');
        });
    </script>
</body>
</html>