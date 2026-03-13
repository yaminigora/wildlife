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
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent wildlife sightings
$sightings = $db->prepare("
    SELECT s.*, r.common_name as animal_name 
    FROM sightings s 
    LEFT JOIN residents r ON s.resident_id = r.id 
    ORDER BY s.created_at DESC LIMIT 5
");
$sightings->execute();
$recent_sightings = $sightings->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard · Wildlife Sanctuary</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }
        body {
            background: #ecf7f1;
            min-height: 100vh;
        }
        .navbar {
            background: #166a39;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
        }
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        .welcome-card {
            background: white;
            border-radius: 40px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: white;
            border-radius: 30px;
            padding: 1.5rem;
            text-align: center;
        }
        .btn {
            background: #1d8143;
            color: white;
            padding: 0.8rem 2rem;
            border-radius: 40px;
            text-decoration: none;
            display: inline-block;
        }
        table {
            width: 100%;
            background: white;
            border-radius: 30px;
            padding: 1rem;
        }
        td, th {
            padding: 1rem;
            text-align: left;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-logo">WILDLIFE SANCTUARY</div>
        <div>
            <span>Welcome, <?php echo htmlspecialchars($user['full_name']); ?></span>
            <a href="logout.php" style="color: white; margin-left: 1rem;">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="welcome-card">
            <h1>Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>!</h1>
            <p>Member since <?php echo date('F Y', strtotime($user['created_at'])); ?></p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>My Sightings</h3>
                <p style="font-size: 2rem;">12</p>
            </div>
            <div class="stat-card">
                <h3>Favorite Species</h3>
                <p style="font-size: 2rem;">8</p>
            </div>
            <div class="stat-card">
                <h3>Contributions</h3>
                <p style="font-size: 2rem;">24</p>
            </div>
        </div>

        <h2>Recent Sightings</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Animal</th>
                    <th>Location</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($recent_sightings as $sighting): ?>
                <tr>
                    <td><?php echo date('M d', strtotime($sighting['created_at'])); ?></td>
                    <td><?php echo htmlspecialchars($sighting['animal_name'] ?? 'Unknown'); ?></td>
                    <td><?php echo htmlspecialchars($sighting['location'] ?? 'Sanctuary'); ?></td>
                    <td><span style="background: #e0f5e0; padding: 0.2rem 1rem; border-radius: 30px;">Pending</span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>