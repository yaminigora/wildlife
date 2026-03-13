<?php
// admin-dashboard.php
session_start();
require_once 'config/database.php';

// Check if user is logged in and has admin access
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || 
    ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'sanctuary_manager')) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get dashboard statistics
$stats = [];

// Total animals
$stmt = $db->query("SELECT COUNT(*) FROM animals");
$stats['total_animals'] = $stmt->fetchColumn();

// Animals added this month
$stmt = $db->query("SELECT COUNT(*) FROM animals WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$stats['new_animals'] = $stmt->fetchColumn();

// Total users
$stmt = $db->query("SELECT COUNT(*) FROM users WHERE role != 'admin'");
$stats['total_users'] = $stmt->fetchColumn();

// New users this month
$stmt = $db->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$stats['new_users'] = $stmt->fetchColumn();

// Unread messages
$stmt = $db->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'");
$stats['unread_messages'] = $stmt->fetchColumn();

// Total messages
$stmt = $db->query("SELECT COUNT(*) FROM contact_messages");
$stats['total_messages'] = $stmt->fetchColumn();

// Published news
$stmt = $db->query("SELECT COUNT(*) FROM sanctuary_news WHERE status = 'published'");
$stats['published_news'] = $stmt->fetchColumn();

// Get recent activity
$stmt = $db->query("
    SELECT a.*, u.username 
    FROM activity_log a 
    LEFT JOIN users u ON a.user_id = u.id 
    ORDER BY a.created_at DESC 
    LIMIT 10
");
$recent_activity = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get animals for management table
$stmt = $db->query("SELECT * FROM animals ORDER BY created_at DESC LIMIT 10");
$animals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get users for management
$stmt = $db->query("SELECT id, username, email, full_name, role, created_at FROM users ORDER BY created_at DESC LIMIT 10");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent messages
$stmt = $db->query("
    SELECT id, name, email, reason, message, status, created_at 
    FROM contact_messages 
    ORDER BY created_at DESC 
    LIMIT 5
");
$recent_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get sanctuary news
$stmt = $db->query("
    SELECT n.*, u.username as author_name 
    FROM sanctuary_news n 
    LEFT JOIN users u ON n.author_id = u.id 
    ORDER BY n.created_at DESC 
    LIMIT 5
");
$news_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get site settings
$stmt = $db->query("SELECT setting_key, setting_value FROM site_settings");
$settings = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Handle AJAX requests
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'add_animal':
            // Add animal logic
            $name = $_POST['name'];
            $scientific = $_POST['scientific_name'];
            $category = $_POST['category'];
            $status = $_POST['conservation_status'];
            $description = $_POST['description'];
            
            $stmt = $db->prepare("
                INSERT INTO animals (name, scientific_name, category, conservation_status, description, created_by)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $result = $stmt->execute([$name, $scientific, $category, $status, $description, $_SESSION['user_id']]);
            
            // Log activity
            $log = $db->prepare("INSERT INTO activity_log (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
            $log->execute([$_SESSION['user_id'], 'add_animal', "Added animal: $name", $_SERVER['REMOTE_ADDR']]);
            
            echo json_encode(['success' => $result, 'message' => 'Animal added successfully']);
            break;
            
        case 'delete_animal':
            $id = $_POST['id'];
            $stmt = $db->prepare("DELETE FROM animals WHERE id = ?");
            $result = $stmt->execute([$id]);
            echo json_encode(['success' => $result]);
            break;
            
        case 'update_settings':
            foreach ($_POST['settings'] as $key => $value) {
                $stmt = $db->prepare("UPDATE site_settings SET setting_value = ?, updated_by = ? WHERE setting_key = ?");
                $stmt->execute([$value, $_SESSION['user_id'], $key]);
            }
            echo json_encode(['success' => true, 'message' => 'Settings updated']);
            break;
    }
    exit();
}

// Get current user info
$stmt = $db->prepare("SELECT full_name, username, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$current_user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sanctuary Admin · Wildlife Sanctuary</title>
    <!-- professional, no emoji, clean dashboard style -->
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        body {
            background: #eaf3ec;
            color: #1b412b;
        }

        /* admin navbar – no emoji */
        .admin-navbar {
            background: #0f4028;
            box-shadow: 0 4px 14px #1f5933;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .admin-nav-container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 0.7rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .admin-logo {
            font-weight: 700;
            font-size: 1.7rem;
            color: white;
            background: rgba(255,255,255,0.08);
            padding: 0.3rem 1.5rem;
            border-radius: 50px;
            border: 1px solid #82ba96;
            letter-spacing: 1px;
        }
        .admin-user-menu {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        #adminUser {
            color: #eaf7ea;
            font-weight: 500;
            font-size: 1.1rem;
        }
        .btn-small {
            background: #246b41;
            color: white;
            border: none;
            padding: 0.5rem 1.5rem;
            border-radius: 40px;
            font-weight: 500;
            cursor: pointer;
            font-size: 0.95rem;
            border: 1px solid #6cab83;
            transition: 0.15s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-small:hover {
            background: #318f51;
        }

        /* admin container (sidebar + main) */
        .admin-container {
            display: flex;
            max-width: 1600px;
            margin: 2rem auto;
            gap: 2rem;
            padding: 0 2rem;
        }

        /* sidebar – menu items text only (no icons) */
        .admin-sidebar {
            width: 260px;
            background: white;
            border-radius: 40px;
            box-shadow: 0 20px 30px -10px #a7cfb3;
            padding: 2rem 0.5rem;
            border: 1px solid #c5e2ce;
            height: fit-content;
        }
        .sidebar-menu {
            display: flex;
            flex-direction: column;
        }
        .menu-item {
            padding: 1rem 1.8rem;
            margin: 0.2rem 0.8rem;
            border-radius: 60px;
            color: #1b5431;
            font-weight: 500;
            font-size: 1.1rem;
            text-decoration: none;
            transition: 0.15s;
            border-left: 4px solid transparent;
            cursor: pointer;
            display: block;
        }
        .menu-item.active {
            background: #d7f0de;
            color: #0f502c;
            font-weight: 600;
            border-left: 6px solid #2c8f4b;
        }
        .menu-item:hover {
            background: #e2f8e8;
            border-left: 6px solid #479f60;
        }

        /* main content area */
        .admin-content {
            flex: 1;
            background: white;
            border-radius: 48px;
            box-shadow: 0 20px 35px -10px #9ac2a8;
            padding: 2.5rem;
            border: 1px solid #d1ead7;
        }

        /* tabs */
        .admin-tab {
            display: none;
        }
        .admin-tab.active {
            display: block;
        }
        .admin-tab h1 {
            font-size: 2.5rem;
            color: #185a32;
            margin-bottom: 2rem;
            font-weight: 600;
            border-left: 12px solid #1e8644;
            padding-left: 1.5rem;
        }

        /* stats grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4,1fr);
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }
        .stat-box {
            background: #ecf9f0;
            border-radius: 32px;
            padding: 1.8rem 1.2rem;
            border: 1px solid #b2ddc0;
            box-shadow: 0 8px 16px #b8ddc3;
        }
        .stat-box h3 {
            font-size: 1.2rem;
            font-weight: 500;
            color: #175a31;
            margin-bottom: 0.8rem;
        }
        .stat-number {
            font-size: 2.7rem;
            font-weight: 700;
            color: #1b7840;
            line-height: 1.2;
        }
        .stat-box small {
            color: #2d6742;
        }

        /* cards */
        .admin-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        .admin-card {
            background: #f3fcf7;
            border-radius: 36px;
            padding: 2rem;
            border: 1px solid #c9e8d2;
            box-shadow: 0 10px 20px #c9e2cf;
        }
        .admin-card h3 {
            font-size: 1.8rem;
            margin-bottom: 1.5rem;
            color: #1a6236;
        }
        .activity-list {
            list-style: none;
        }
        .activity-list li {
            padding: 0.8rem 0;
            border-bottom: 1px solid #bee0c7;
            font-size: 1.05rem;
            color: #1f4d2f;
        }
        .btn-primary {
            background: #1c7a41;
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 60px;
            font-size: 1.1rem;
            font-weight: 600;
            margin-right: 1rem;
            margin-bottom: 1rem;
            cursor: pointer;
            border: 1px solid #7fb492;
            transition: 0.15s;
        }
        .btn-primary:hover {
            background: #289e51;
        }

        /* tables */
        .table-responsive {
            overflow-x: auto;
            margin: 2rem 0;
        }
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            background: #f8fff9;
            border-radius: 36px;
            overflow: hidden;
            box-shadow: 0 6px 18px #badac5;
        }
        .admin-table th {
            background: #277245;
            color: white;
            font-weight: 600;
            padding: 1.2rem 1rem;
            font-size: 1rem;
        }
        .admin-table td {
            padding: 1.2rem 1rem;
            border-bottom: 1px solid #c3e5cd;
        }
        .badge {
            background: #f1c40f;
            color: #1a4a2c;
            padding: 0.3rem 1rem;
            border-radius: 40px;
            font-weight: 600;
            display: inline-block;
        }
        .badge.endangered { background: #e74c3c; color: white; }
        .badge.vulnerable { background: #f39c12; color: white; }
        .badge.new { background: #3498db; color: white; }
        .badge.read { background: #95a5a6; color: white; }
        .badge.replied { background: #2ecc71; color: white; }

        /* modal (animal form) */
        .admin-modal {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(10, 50, 25, 0.8);
            backdrop-filter: blur(5px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        .admin-modal.hidden {
            display: none;
        }
        .modal-content {
            background: white;
            max-width: 600px;
            width: 90%;
            padding: 2.5rem;
            border-radius: 60px;
            box-shadow: 0 30px 40px #0b4221;
            border: 3px solid #a7dbb6;
            position: relative;
        }
        .close {
            position: absolute;
            top: 1.8rem;
            right: 2rem;
            font-size: 2.8rem;
            cursor: pointer;
            color: #15522d;
        }
        .form-group {
            margin-bottom: 1.8rem;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #1f643a;
            margin-bottom: 0.4rem;
        }
        .form-input {
            width: 100%;
            padding: 0.9rem 1.5rem;
            border: 2px solid #bee0c9;
            border-radius: 60px;
            font-size: 1rem;
        }
        textarea.form-input {
            border-radius: 30px;
            resize: vertical;
        }

        /* content list, messages */
        .content-list, .messages-list {
            margin-top: 2rem;
        }
        .content-item, .message-item {
            background: #f2fcf5;
            padding: 1.5rem 2rem;
            border-radius: 40px;
            margin-bottom: 1rem;
            border: 1px solid #bde0c8;
        }

        /* analytics */
        .analytics-container {
            display: grid;
            grid-template-columns: repeat(3,1fr);
            gap: 2rem;
        }
        .analytics-card {
            background: #e2f6e8;
            border-radius: 40px;
            padding: 2rem;
            text-align: center;
        }
        .large-number {
            font-size: 3.2rem;
            font-weight: 700;
            color: #136635;
        }
        .trend {
            color: #266e3d;
        }

        /* footer (simple) */
        .footer-placeholder {
            margin-top: 3rem;
            background: #0f4028;
            color: #deedd9;
            text-align: center;
            padding: 1.8rem;
            border-radius: 60px 60px 0 0;
        }

        /* loading spinner */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- admin navigation – no emoji -->
    <nav class="admin-navbar">
        <div class="admin-nav-container">
            <div class="admin-logo">SANCTUARY ADMIN</div>
            <div class="admin-user-menu">
                <span id="adminUser"><?php echo htmlspecialchars($current_user['full_name'] ?: $current_user['username']); ?> · <?php echo ucfirst($current_user['role']); ?></span>
                <a href="index.php" class="btn-small">Public site</a>
                <a href="logout.php" class="btn-small">Logout</a>
            </div>
        </div>
    </nav>

    <div class="admin-container">
        <!-- sidebar – text only, no icons -->
        <aside class="admin-sidebar">
            <div class="sidebar-menu">
                <a href="#" class="menu-item active" onclick="showTab('dashboard'); return false;">Dashboard</a>
                <a href="#" class="menu-item" onclick="showTab('animals'); return false;">Manage animals</a>
                <a href="#" class="menu-item" onclick="showTab('users'); return false;">Manage users</a>
                <a href="#" class="menu-item" onclick="showTab('content'); return false;">Content</a>
                <a href="#" class="menu-item" onclick="showTab('messages'); return false;">Messages</a>
                <a href="#" class="menu-item" onclick="showTab('analytics'); return false;">Analytics</a>
                <a href="#" class="menu-item" onclick="showTab('settings'); return false;">Settings</a>
                <a href="index.php" class="menu-item">Home (public)</a>
            </div>
        </aside>

        <main class="admin-content">
            <!-- dashboard tab -->
            <div id="dashboard" class="admin-tab active">
                <h1>Sanctuary overview</h1>
                <div class="stats-grid">
                    <div class="stat-box"><h3>Protected animals</h3><div class="stat-number"><?php echo $stats['total_animals']; ?></div><small>+<?php echo $stats['new_animals']; ?> this month</small></div>
                    <div class="stat-box"><h3>Members & staff</h3><div class="stat-number"><?php echo $stats['total_users']; ?></div><small>+<?php echo $stats['new_users']; ?> new</small></div>
                    <div class="stat-box"><h3>Monthly visitors</h3><div class="stat-number">3,290</div><small>↑ 8%</small></div>
                    <div class="stat-box"><h3>Unread messages</h3><div class="stat-number"><?php echo $stats['unread_messages']; ?></div><small><?php echo $stats['total_messages']; ?> total</small></div>
                </div>
                <div class="admin-grid">
                    <section class="admin-card">
                        <h3>Recent activity</h3>
                        <ul class="activity-list">
                            <?php foreach($recent_activity as $activity): ?>
                            <li><?php echo htmlspecialchars($activity['username'] ?? 'System'); ?> · <?php echo htmlspecialchars($activity['action']); ?></li>
                            <?php endforeach; ?>
                            <?php if(empty($recent_activity)): ?>
                            <li>No recent activity</li>
                            <?php endif; ?>
                        </ul>
                    </section>
                    <section class="admin-card">
                        <h3>Quick actions</h3>
                        <button class="btn-primary" onclick="showTab('animals'); openAnimalForm();">Add new animal</button>
                        <button class="btn-primary" onclick="showTab('content');">Write update</button>
                        <button class="btn-primary" onclick="showTab('messages');">View messages</button>
                    </section>
                </div>
            </div>

            <!-- animals tab -->
            <div id="animals" class="admin-tab">
                <h1>Manage sanctuary animals</h1>
                <button class="btn-primary" onclick="openAnimalForm()">+ Register new animal</button>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead><tr><th>ID</th><th>Name</th><th>Scientific name</th><th>Group</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody id="animalsTable">
                            <?php foreach($animals as $animal): ?>
                            <tr>
                                <td><?php echo $animal['id']; ?></td>
                                <td><?php echo htmlspecialchars($animal['name']); ?></td>
                                <td><em><?php echo htmlspecialchars($animal['scientific_name']); ?></em></td>
                                <td><?php echo $animal['category']; ?></td>
                                <td><span class="badge <?php echo strtolower(str_replace(' ', '-', $animal['conservation_status'])); ?>"><?php echo $animal['conservation_status']; ?></span></td>
                                <td>
                                    <button class="btn-small" onclick="editAnimal(<?php echo $animal['id']; ?>)">Edit</button> 
                                    <button class="btn-small" onclick="deleteAnimal(<?php echo $animal['id']; ?>)">Delete</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($animals)): ?>
                            <tr><td colspan="6" style="text-align: center;">No animals registered yet</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <!-- animal modal -->
                <div id="animalFormModal" class="admin-modal hidden">
                    <div class="modal-content">
                        <span class="close" onclick="closeAnimalForm()">&times;</span>
                        <h2>Animal record</h2>
                        <form id="animalForm" onsubmit="saveAnimal(event)">
                            <input type="hidden" id="animalId" value="">
                            <div class="form-group"><label>Common name</label><input type="text" class="form-input" id="animalName" required></div>
                            <div class="form-group"><label>Scientific name</label><input type="text" class="form-input" id="sciName" required></div>
                            <div class="form-group"><label>Category</label>
                                <select class="form-input" id="animalCategory">
                                    <option>Mammals</option>
                                    <option>Birds</option>
                                    <option>Reptiles</option>
                                    <option>Amphibians</option>
                                    <option>Fish</option>
                                </select>
                            </div>
                            <div class="form-group"><label>Conservation status</label>
                                <select class="form-input" id="animalStatus">
                                    <option>Endangered</option>
                                    <option>Vulnerable</option>
                                    <option>Near Threatened</option>
                                    <option>Least Concern</option>
                                    <option>Critically Endangered</option>
                                </select>
                            </div>
                            <div class="form-group"><label>Description</label><textarea class="form-input" rows="4" id="animalDesc"></textarea></div>
                            <button type="submit" class="btn-primary">Save animal</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- users tab -->
            <div id="users" class="admin-tab">
                <h1>Users & members</h1>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Joined</th><th>Role</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                                <td><?php echo ucfirst($user['role']); ?></td>
                                <td>
                                    <button class="btn-small" onclick="editUser(<?php echo $user['id']; ?>)">Edit</button> 
                                    <button class="btn-small" onclick="deleteUser(<?php echo $user['id']; ?>)">Delete</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- content tab -->
            <div id="content" class="admin-tab">
                <h1>Sanctuary news & updates</h1>
                <button class="btn-primary" onclick="alert('New post form would open')">+ Write new post</button>
                <div class="content-list">
                    <?php foreach($news_items as $news): ?>
                    <div class="content-item">
                        <h3><?php echo htmlspecialchars($news['title']); ?></h3>
                        <p>Author: <?php echo htmlspecialchars($news['author_name'] ?? 'Unknown'); ?> | <?php echo date('M j, Y', strtotime($news['created_at'])); ?></p>
                        <p><?php echo substr(htmlspecialchars($news['content']), 0, 100); ?>...</p>
                        <button class="btn-small">Edit</button> 
                        <button class="btn-small">Delete</button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- messages tab -->
            <div id="messages" class="admin-tab">
                <h1>Contact messages</h1>
                <div class="messages-list">
                    <?php foreach($recent_messages as $msg): ?>
                    <div class="message-item">
                        <h3><?php echo htmlspecialchars($msg['name']); ?></h3>
                        <p><?php echo htmlspecialchars($msg['message']); ?></p>
                        <small><?php echo date('Y-m-d', strtotime($msg['created_at'])); ?> · <?php echo ucfirst($msg['reason']); ?></small>
                        <span class="badge <?php echo $msg['status']; ?>"><?php echo $msg['status']; ?></span>
                        <div style="margin-top: 1rem;">
                            <button class="btn-small" onclick="readMessage(<?php echo $msg['id']; ?>)">Read</button> 
                            <button class="btn-small" onclick="deleteMessage(<?php echo $msg['id']; ?>)">Delete</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- analytics tab -->
            <div id="analytics" class="admin-tab">
                <h1>Analytics snapshot</h1>
                <div class="analytics-container">
                    <div class="analytics-card"><h3>Page views</h3><div class="large-number">23.4k</div><p class="trend">↑ 11% vs last month</p></div>
                    <div class="analytics-card"><h3>Top species</h3><div class="large-number">Tiger</div><p class="trend">1,420 views</p></div>
                    <div class="analytics-card"><h3>New members</h3><div class="large-number"><?php echo $stats['new_users']; ?></div><p class="trend">this quarter</p></div>
                </div>
            </div>

            <!-- settings tab -->
            <div id="settings" class="admin-tab">
                <h1>Sanctuary settings</h1>
                <div class="settings-form" style="max-width:600px">
                    <div class="form-group"><label>Sanctuary name</label><input class="form-input" id="setting_sanctuary_name" value="<?php echo htmlspecialchars($settings['sanctuary_name'] ?? 'Wildwood Wildlife Sanctuary'); ?>"></div>
                    <div class="form-group"><label>Admin email</label><input class="form-input" id="setting_admin_email" value="<?php echo htmlspecialchars($settings['admin_email'] ?? 'admin@wildwood.org'); ?>"></div>
                    <div class="form-group"><label>Contact phone</label><input class="form-input" id="setting_contact_phone" value="<?php echo htmlspecialchars($settings['contact_phone'] ?? '+1 (559) 786-4213'); ?>"></div>
                    <div class="form-group"><label>Visitor hours</label><input class="form-input" id="setting_visitor_hours" value="<?php echo htmlspecialchars($settings['visitor_hours'] ?? 'Wednesday – Sunday, 9:00 AM – 5:00 PM'); ?>"></div>
                    <div class="form-group"><label>Description</label><textarea class="form-input" rows="4" id="setting_description"><?php echo htmlspecialchars($settings['sanctuary_description'] ?? 'Protected habitat since 1998'); ?></textarea></div>
                    <button class="btn-primary" onclick="saveSettings()">Update settings</button>
                </div>
            </div>
        </main>
    </div>

    <!-- simple footer (no emoji) -->
    <div class="footer-placeholder">
        <p>© 2026 Wildlife Sanctuary – admin interface v2.0</p>
    </div>

    <script>
        // tab switching
        function showTab(tabId) {
            document.querySelectorAll('.admin-tab').forEach(t => t.classList.remove('active'));
            document.getElementById(tabId).classList.add('active');
            
            document.querySelectorAll('.menu-item').forEach(i => i.classList.remove('active'));
            const menuItems = document.querySelectorAll('.menu-item');
            menuItems.forEach(item => {
                if (item.getAttribute('onclick')?.includes(tabId)) {
                    item.classList.add('active');
                }
            });
        }

        // animal modal
        function openAnimalForm() {
            document.getElementById('animalFormModal').classList.remove('hidden');
            document.getElementById('animalId').value = '';
            document.getElementById('animalForm').reset();
        }
        
        function closeAnimalForm() {
            document.getElementById('animalFormModal').classList.add('hidden');
        }

        // save animal via AJAX
        function saveAnimal(e) {
            e.preventDefault();
            
            const formData = new FormData();
            formData.append('action', 'add_animal');
            formData.append('name', document.getElementById('animalName').value);
            formData.append('scientific_name', document.getElementById('sciName').value);
            formData.append('category', document.getElementById('animalCategory').value);
            formData.append('conservation_status', document.getElementById('animalStatus').value);
            formData.append('description', document.getElementById('animalDesc').value);

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Animal saved successfully');
                    closeAnimalForm();
                    location.reload();
                } else {
                    alert('Error saving animal');
                }
            });
        }

        function editAnimal(id) {
            alert('Edit functionality would load animal data for ID: ' + id);
            openAnimalForm();
        }

        function deleteAnimal(id) {
            if (confirm('Are you sure you want to delete this animal?')) {
                const formData = new FormData();
                formData.append('action', 'delete_animal');
                formData.append('id', id);

                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Animal deleted');
                        location.reload();
                    }
                });
            }
        }

        function editUser(id) {
            alert('Edit user: ' + id);
        }

        function deleteUser(id) {
            if (confirm('Delete user?')) alert('User deleted (demo)');
        }

        function readMessage(id) {
            alert('Opening message: ' + id);
        }

        function deleteMessage(id) {
            if (confirm('Delete message?')) alert