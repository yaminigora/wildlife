<?php
// dashboard.php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get user data
$stmt = $db->prepare("
    SELECT id, full_name, email, role, created_at, last_login 
    FROM users WHERE id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    // Invalid user ID in session
    session_destroy();
    header("Location: login.php");
    exit();
}

// Get user statistics
$stats = [];

// Count observations (sightings)
$stmt = $db->prepare("SELECT COUNT(*) FROM sightings WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats['observations'] = $stmt->fetchColumn();

// Count favorite residents (if you have a favorites table)
// $stmt = $db->prepare("SELECT COUNT(*) FROM user_favorites WHERE user_id = ?");
// $stmt->execute([$_SESSION['user_id']]);
// $stats['favorites'] = $stmt->fetchColumn();
$stats['favorites'] = 8; // Placeholder

// Count journal reads (if you have a reading history)
$stats['reads'] = 23; // Placeholder

// Get recent observations
$stmt = $db->prepare("
    SELECT s.*, r.common_name as animal_name 
    FROM sightings s
    LEFT JOIN residents r ON s.resident_id = r.id
    WHERE s.user_id = ?
    ORDER BY s.created_at DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$recent_observations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get favorite animals (if you have a favorites table)
// $stmt = $db->prepare("
//     SELECT a.* FROM animals a
//     JOIN user_favorites f ON a.id = f.animal_id
//     WHERE f.user_id = ?
// ");
// $stmt->execute([$_SESSION['user_id']]);
// $favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);
$favorites = [
    ['name' => 'Tiger'],
    ['name' => 'Elephant'],
    ['name' => 'Hornbill'],
    ['name' => 'Leopard']
];

// Handle settings update
$settings_message = '';
if (isset($_POST['update_settings'])) {
    $new_password = $_POST['new_password'];
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
    
    if (!empty($new_password)) {
        // Validate password strength
        if (strlen($new_password) < 8) {
            $settings_message = "Password must be at least 8 characters";
        } elseif (!preg_match("/[A-Z]/", $new_password)) {
            $settings_message = "Password must contain at least one uppercase letter";
        } elseif (!preg_match("/[0-9]/", $new_password)) {
            $settings_message = "Password must contain at least one number";
        } else {
            // Update password
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$password_hash, $_SESSION['user_id']]);
            $settings_message = "Password updated successfully!";
        }
    }
    
    // Update notification preferences (if you have a user_settings table)
    // $stmt = $db->prepare("INSERT INTO user_settings (user_id, email_notifications) VALUES (?, ?) ON DUPLICATE KEY UPDATE email_notifications = ?");
    // $stmt->execute([$_SESSION['user_id'], $email_notifications, $email_notifications]);
    
    if (empty($settings_message)) {
        $settings_message = "Settings saved successfully!";
    }
}

// Format join date
$join_date = date('F Y', strtotime($user['created_at']));
$member_since = $join_date;

// Determine membership status
$days_member = floor((time() - strtotime($user['created_at'])) / (60 * 60 * 24));
if ($days_member > 365) {
    $account_status = "Long-term supporter";
} elseif ($days_member > 180) {
    $account_status = "Active member";
} elseif ($days_member > 30) {
    $account_status = "New member";
} else {
    $account_status = "Just joined";
}

// Add volunteer status if role is ranger or volunteer
if ($user['role'] == 'ranger') {
    $account_status = "Sanctuary ranger";
} elseif ($user['role'] == 'volunteer') {
    $account_status = "Active volunteer";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member dashboard · Wildlife Sanctuary</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        body {
            background-color: #f0f9f2;
            color: #1a3f29;
        }

        /* navigation – text only, no emoji */
        .navbar {
            background: #17673a;
            box-shadow: 0 6px 14px rgba(20, 70, 20, 0.25);
            position: sticky;
            top: 0;
            z-index: 100;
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
            border: 1px solid #7cc097;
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

        /* dashboard container */
        .dashboard-container {
            display: flex;
            min-height: calc(100vh - 80px);
            background: #eaf7ee;
        }

        /* sidebar – no icons, only text */
        .dashboard-sidebar {
            width: 280px;
            background: #1b6237;
            color: white;
            padding: 2rem 1rem;
            box-shadow: 4px 0 14px rgba(10, 50, 20, 0.2);
        }

        .dashboard-sidebar h3 {
            margin: 0 0 2rem 0;
            font-size: 1.6rem;
            font-weight: 500;
            border-bottom: 2px solid #91d2a7;
            padding-bottom: 0.8rem;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-menu li {
            margin: 0.5rem 0;
        }

        .sidebar-menu a {
            color: white;
            text-decoration: none;
            display: block;
            padding: 0.9rem 1.2rem;
            border-radius: 40px;
            transition: all 0.2s;
            font-weight: 500;
            font-size: 1.1rem;
            cursor: pointer;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.18);
            padding-left: 1.8rem;
        }

        /* main content area */
        .dashboard-main {
            flex: 1;
            padding: 2.5rem;
            overflow-y: auto;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .dashboard-header h1 {
            margin: 0;
            color: #1a6537;
            font-size: 2.5rem;
            font-weight: 600;
        }

        .alert {
            padding: 1rem 2rem;
            border-radius: 40px;
            margin-bottom: 1.5rem;
        }
        .alert-success {
            background: #dcf5e3;
            color: #136832;
            border: 2px solid #8fdcab;
        }
        .alert-error {
            background: #fce1db;
            color: #a53f2b;
            border: 2px solid #ffc9c9;
        }

        .dashboard-card {
            background: white;
            padding: 2rem 2.5rem;
            border-radius: 40px;
            box-shadow: 0 15px 30px -12px #9acfae;
            border: 1px solid #c6e7d2;
            margin-bottom: 2rem;
        }

        .dashboard-card h3 {
            color: #1d753e;
            margin-top: 0;
            border-bottom: 4px solid #c9e8c4;
            padding-bottom: 0.8rem;
            font-size: 1.9rem;
            font-weight: 600;
        }

        /* stats grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.8rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: white;
            padding: 1.8rem 1rem;
            border-radius: 40px;
            text-align: center;
            box-shadow: 0 12px 20px -8px #b0dec0;
            border: 1px solid #c2e5cd;
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            color: #1f7d42;
        }

        .stat-label {
            color: #306b47;
            margin-top: 0.6rem;
            font-size: 1.1rem;
            font-weight: 500;
        }

        /* user info grid */
        .user-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }

        .info-item {
            padding: 1.5rem 1.8rem;
            background: #f0fcf3;
            border-radius: 30px;
            border-left: 6px solid #258d4b;
        }

        .info-label {
            font-size: 0.85rem;
            color: #467a58;
            text-transform: uppercase;
            margin-bottom: 0.5rem;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 1.3rem;
            color: #1e562f;
            font-weight: 600;
        }

        .btn-logout {
            background: #c65a4b;
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 40px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: 0.15s;
            border: 1px solid #f0c0b6;
        }

        .btn-logout:hover {
            background: #b34738;
        }

        .btn-primary {
            background: #1f8246;
            color: white;
            border: none;
            padding: 0.9rem 2rem;
            border-radius: 40px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: 0.15s;
        }
        .btn-primary:hover {
            background: #2ca35b;
        }

        .section-hidden {
            display: none;
        }

        .form-group {
            margin-bottom: 1.8rem;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #1d6338;
            margin-bottom: 0.4rem;
        }
        .form-input {
            width: 100%;
            padding: 1rem 1.5rem;
            border: 2px solid #c7e9d3;
            border-radius: 60px;
            font-size: 1rem;
        }

        /* observations placeholder */
        .placeholder-text {
            color: #548764;
            font-style: italic;
            margin: 1rem 0;
        }

        .observation-item {
            background: #f0fcf3;
            border-radius: 30px;
            padding: 1.2rem 1.8rem;
            margin-bottom: 1rem;
            border-left: 6px solid #2e8b50;
        }

        @media (max-width: 900px) {
            .dashboard-container { flex-direction: column; }
            .dashboard-sidebar { width: 100%; padding: 1rem; }
            .sidebar-menu { display: flex; flex-wrap: wrap; gap: 0.5rem; }
            .sidebar-menu a { padding: 0.5rem 1.2rem; }
            .stats-grid { grid-template-columns: 1fr; }
            .user-info { grid-template-columns: 1fr; }
            .nav-menu { display: none; }
            .hamburger { display: flex; }
        }
    </style>
</head>
<body>
    <!-- navigation – text only -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">WILDLIFE SANCTUARY</div>
            <div class="nav-menu" id="navMenu">
                <a href="index.php" class="nav-link">Home</a>
                <a href="residents.php" class="nav-link">Residents</a>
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

    <div class="dashboard-container">
        <!-- sidebar – no icons, clean text -->
        <aside class="dashboard-sidebar">
            <h3>Member menu</h3>
            <ul class="sidebar-menu">
                <li><a onclick="showSection('profile'); return false;" class="active">Profile</a></li>
                <li><a onclick="showSection('observations'); return false;">My observations</a></li>
                <li><a onclick="showSection('favorites'); return false;">Favorite residents</a></li>
                <li><a onclick="showSection('settings'); return false;">Account settings</a></li>
                <li><a onclick="logout()" style="color:#ffd6cc;">Logout</a></li>
            </ul>
        </aside>

        <!-- main content -->
        <main class="dashboard-main">
            <div class="dashboard-header">
                <h1>Member dashboard</h1>
                <button class="btn-logout" onclick="logout()">Sign out</button>
            </div>

            <?php if($settings_message): ?>
                <div class="alert alert-success"><?php echo $settings_message; ?></div>
            <?php endif; ?>

            <!-- stats overview -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number" id="obsCount"><?php echo $stats['observations']; ?></div>
                    <div class="stat-label">Observations</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" id="favCount"><?php echo $stats['favorites']; ?></div>
                    <div class="stat-label">Favorite residents</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" id="readCount"><?php echo $stats['reads']; ?></div>
                    <div class="stat-label">Journal articles</div>
                </div>
            </div>

            <!-- profile section (visible by default) -->
            <div id="profile" class="dashboard-card">
                <h3>Member profile</h3>
                <div class="user-info">
                    <div class="info-item">
                        <div class="info-label">Full name</div>
                        <div class="info-value" id="userName"><?php echo htmlspecialchars($user['full_name']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email address</div>
                        <div class="info-value" id="userEmail"><?php echo htmlspecialchars($user['email']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Joined</div>
                        <div class="info-value" id="memberSince"><?php echo $member_since; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Membership</div>
                        <div class="info-value" id="accountStatus"><?php echo $account_status; ?></div>
                    </div>
                </div>
            </div>

            <!-- observations section (hidden initially) -->
            <div id="observations" class="dashboard-card section-hidden">
                <h3>My wildlife observations</h3>
                <p class="placeholder-text">Track and share your sightings within the sanctuary.</p>
                <button class="btn-primary" onclick="window.location.href='add-observation.php'">+ Record observation</button>
                <div id="observationsList" style="margin-top: 2rem;">
                    <?php if(empty($recent_observations)): ?>
                        <p class="placeholder-text">No observations yet. Start documenting!</p>
                    <?php else: ?>
                        <?php foreach($recent_observations as $obs): ?>
                            <div class="observation-item">
                                <strong><?php echo htmlspecialchars($obs['animal_name'] ?? 'Unknown'); ?></strong>
                                <span style="color: #2e6a42; margin-left: 1rem;"><?php echo date('M d, Y', strtotime($obs['sighting_date'] ?? $obs['created_at'])); ?></span>
                                <p style="margin-top: 0.5rem;"><?php echo htmlspecialchars($obs['location'] ?? 'Sanctuary'); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- favorites section -->
            <div id="favorites" class="dashboard-card section-hidden">
                <h3>Favorite residents</h3>
                <p class="placeholder-text">Your preferred sanctuary species.</p>
                <div id="favoritesList" style="margin-top: 2rem;">
                    <?php foreach($favorites as $fav): ?>
                        <span style="display: inline-block; background: #e0f5e0; padding: 0.5rem 1.5rem; border-radius: 40px; margin: 0.3rem;">
                            <?php echo htmlspecialchars($fav['name']); ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- settings section -->
            <div id="settings" class="dashboard-card section-hidden">
                <h3>Account settings</h3>
                <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <input type="hidden" name="update_settings" value="1">
                    <div class="form-group">
                        <label for="newPassword">Change password (optional)</label>
                        <input type="password" id="newPassword" name="new_password" class="form-input" placeholder="Leave blank to keep current">
                        <small style="color: #2e6a42;">Min. 8 chars, 1 uppercase, 1 number</small>
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="email_notifications" id="emailNotif" checked> Receive email updates about sanctuary events
                        </label>
                    </div>
                    <button type="submit" class="btn-primary">Save settings</button>
                </form>
            </div>
        </main>
    </div>

    <script>
        // tab switching
        function showSection(sectionId) {
            document.querySelectorAll('.dashboard-card').forEach(card => {
                card.classList.add('section-hidden');
            });
            const section = document.getElementById(sectionId);
            if (section) section.classList.remove('section-hidden');

            // update active menu
            document.querySelectorAll('.sidebar-menu a').forEach(link => link.classList.remove('active'));
            
            const activeLink = Array.from(document.querySelectorAll('.sidebar-menu a')).find(
                a => a.getAttribute('onclick')?.includes(sectionId)
            );
            if (activeLink) activeLink.classList.add('active');
        }

        // logout function
        function logout() {
            if (confirm('Sign out of your sanctuary account?')) {
                window.location.href = 'logout.php';
            }
        }

        // Check URL hash for direct section access
        document.addEventListener('DOMContentLoaded', function() {
            const hash = window.location.hash.substring(1);
            if (hash && ['profile', 'observations', 'favorites', 'settings'].includes(hash)) {
                showSection(hash);
            }
        });

        // hamburger placeholder
        document.getElementById('hamburger')?.addEventListener('click', ()=>{
            alert('Navigation menu – responsive demo.');
        });
    </script>
</body>
</html>