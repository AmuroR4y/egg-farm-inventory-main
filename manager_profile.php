<?php
/**
 * Manager Profile Management
 * Egg Farm Management System
 */

// Start session to safely manage state across pages
if (!isset($_SESSION)) {
    session_start();
}

// Security Enforcement: Kick back to logging panel if user identifier isn't tracked
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Make sure only managers can access this page
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'manager') {
    header("Location: login.php");
    exit();
}

// Include database configuration
include 'db.php';

$user_id = $_SESSION['user_id'];
$manager_name = isset($_SESSION['fullname']) ? $_SESSION['fullname'] : '';

// Status message variables for client-side alerts
$success_msg = "";
$error_msg = "";

// Fetch current user information
$query = "SELECT fullname, username, email FROM users WHERE id = ? LIMIT 1";
if ($stmt = mysqli_prepare($conn, $query)) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($user = mysqli_fetch_assoc($result)) {
        $db_fullname = $user['fullname'];
        $db_username = $user['username'];
        $db_email = $user['email'];
    }
    mysqli_stmt_close($stmt);
}

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $fullname_input = isset($_POST['fullname']) ? trim($_POST['fullname']) : '';
    $email_input = isset($_POST['email']) ? trim($_POST['email']) : '';
    
    if (empty($fullname_input) || empty($email_input)) {
        $error_msg = "Full name and email are required.";
    } else {
        $update_query = "UPDATE users SET fullname = ?, email = ? WHERE id = ?";
        if ($update_stmt = mysqli_prepare($conn, $update_query)) {
            mysqli_stmt_bind_param($update_stmt, "ssi", $fullname_input, $email_input, $user_id);
            if (mysqli_stmt_execute($update_stmt)) {
                $success_msg = "Profile updated successfully!";
                $_SESSION['fullname'] = $fullname_input;
                $db_fullname = $fullname_input;
                $db_email = $email_input;
            } else {
                $error_msg = "Error updating profile.";
            }
            mysqli_stmt_close($update_stmt);
        }
    }
}

// Handle password change
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $current_pass = isset($_POST['current_password']) ? $_POST['current_password'] : '';
    $new_pass = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm_pass = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    
    if (empty($current_pass) || empty($new_pass) || empty($confirm_pass)) {
        $error_msg = "All password fields are required.";
    } elseif ($new_pass !== $confirm_pass) {
        $error_msg = "New password and confirmation do not match.";
    } elseif (strlen($new_pass) < 6) {
        $error_msg = "New password must be at least 6 characters.";
    } else {
        // Verify current password
        $pass_query = "SELECT password FROM users WHERE id = ?";
        if ($pass_stmt = mysqli_prepare($conn, $pass_query)) {
            mysqli_stmt_bind_param($pass_stmt, "i", $user_id);
            mysqli_stmt_execute($pass_stmt);
            $pass_result = mysqli_stmt_get_result($pass_stmt);
            $pass_row = mysqli_fetch_assoc($pass_result);
            mysqli_stmt_close($pass_stmt);
            
            if ($pass_row && md5($current_pass) === $pass_row['password']) {
                $new_pass_hash = md5($new_pass);
                $update_pass_query = "UPDATE users SET password = ? WHERE id = ?";
                if ($update_pass_stmt = mysqli_prepare($conn, $update_pass_query)) {
                    mysqli_stmt_bind_param($update_pass_stmt, "si", $new_pass_hash, $user_id);
                    if (mysqli_stmt_execute($update_pass_stmt)) {
                        $success_msg = "Password changed successfully!";
                    } else {
                        $error_msg = "Error changing password.";
                    }
                    mysqli_stmt_close($update_pass_stmt);
                }
            } else {
                $error_msg = "Current password is incorrect.";
            }
        }
    }
}

$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Profile - VDVC Egg Farm</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-slate-100 font-sans text-gray-700 antialiased min-h-screen">
    
<?php include('manager_panel.php'); ?>

<div class="main-content">
    <div class="max-w-4xl mx-auto my-8">
        
        <!-- Header -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 mb-6">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-user-gear"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Manager Profile</h1>
                    <p class="text-gray-500">Manage your account settings and password</p>
                </div>
            </div>
        </div>
        
        <!-- Alert Messages -->
        <?php if (!empty($success_msg)): ?>
        <div class="bg-green-50 border border-green-200 rounded-xl p-4 mb-6 flex items-center gap-3">
            <i class="fa-solid fa-circle-check text-green-500"></i>
            <span class="text-green-700"><?php echo htmlspecialchars($success_msg); ?></span>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($error_msg)): ?>
        <div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-6 flex items-center gap-3">
            <i class="fa-solid fa-circle-exclamation text-red-500"></i>
            <span class="text-red-700"><?php echo htmlspecialchars($error_msg); ?></span>
        </div>
        <?php endif; ?>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            
            <!-- Profile Information -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-id-card text-blue-500"></i>
                    Profile Information
                </h2>
                
                <form method="POST" action="" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-1">Full Name</label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($db_fullname); ?>" 
                               class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-1">Username</label>
                        <input type="text" value="<?php echo htmlspecialchars($db_username); ?>" disabled
                               class="w-full px-4 py-2 border border-gray-200 rounded-lg bg-gray-50 text-gray-400">
                        <p class="text-xs text-gray-400 mt-1">Username cannot be changed</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-1">Email</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($db_email); ?>"
                               class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition">
                    </div>
                    
                    <button type="submit" name="update_profile" 
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2.5 rounded-lg transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-save"></i>
                        Update Profile
                    </button>
                </form>
            </div>
            
            <!-- Change Password -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-lock text-amber-500"></i>
                    Change Password
                </h2>
                
                <form method="POST" action="" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-1">Current Password</label>
                        <input type="password" name="current_password" required
                               class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none transition">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-1">New Password</label>
                        <input type="password" name="new_password" required minlength="6"
                               class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none transition">
                        <p class="text-xs text-gray-400 mt-1">Minimum 6 characters</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-1">Confirm New Password</label>
                        <input type="password" name="confirm_password" required
                               class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none transition">
                    </div>
                    
                    <button type="submit" name="change_password"
                            class="w-full bg-amber-500 hover:bg-amber-600 text-white font-medium py-2.5 rounded-lg transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-key"></i>
                        Change Password
                    </button>
                </form>
            </div>
            
        </div>
    </div>
</div>

</body>
</html>