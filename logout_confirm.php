<?php
require_once 'config.php';
requireLogin();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Confirm Logout</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <h2>Confirm Logout</h2>
            <p>Are you sure you want to logout?</p>
            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button onclick="window.location.href='dashboard.php'" class="btn-secondary" style="flex: 1;">
                    Cancel
                </button>
                <button onclick="confirmLogout()" class="btn-danger" style="flex: 1;">
                    Yes, Logout
                </button>
            </div>
        </div>
    </div>
    <script>
        async function confirmLogout() {
            const response = await fetch('logout.php');
            const data = await response.json();
            if (data.success) {
                window.location.href = 'index.html';
            }
        }
    </script>
</body>
</html>