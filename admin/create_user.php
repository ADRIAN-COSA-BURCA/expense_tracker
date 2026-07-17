<?php
session_start();
require_once '../config/database.php';
require_once '../classes/UserManagement.php';

// Check if user is super admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'superadmin') {
    header("Location: admin_dashboard.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $user_role = $_POST['user_role'];
    $recovery_code = trim($_POST['recovery_code']);

    // Validate inputs
    if (empty($full_name) || empty($email) || empty($password) || empty($confirm_password) || empty($user_role) || empty($recovery_code)) {
        $error = 'All fields are required';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long';
    } elseif (strlen($recovery_code) < 4) {
        $error = 'Recovery code must be at least 4 characters long';
    } elseif (preg_match('/\s/', $recovery_code)) {
        $error = 'Recovery code cannot contain spaces';
    } else {
        $userMgmt = new UserManagement($db);
        $result = $userMgmt->createUser(
            $full_name,
            $email,
            $password,
            $user_role,
            $_SESSION['user_id'],
            $recovery_code
        );

        if ($result['success']) {
            // Log user creation
            try {
                $log_query = "INSERT INTO admin_activity_logs 
                              (admin_id, admin_email, action, target_user_email, details, ip_address) 
                              VALUES (:admin_id, :admin_email, 'USER_CREATED', :target_email, :details, :ip)";
                $log_stmt = $db->prepare($log_query);
                $log_stmt->execute([
                    ':admin_id' => $_SESSION['user_id'],
                    ':admin_email' => $_SESSION['email'],
                    ':target_email' => $email,
                    ':details' => 'New ' . $user_role . ' account created - Name: ' . $full_name,
                    ':ip' => $_SERVER['REMOTE_ADDR']
                ]);
            } catch (Exception $e) {
                // Continue even if logging fails
            }

            $success = $result['message'] . ' - ' . htmlspecialchars($email);
            $_POST = array();
        } else {
            $error = $result['message'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create User - Admin Panel</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="css/admin.css">
    <style>
        .form-container {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #374151;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            font-size: 1rem;
            transition: border 0.2s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-group small {
            display: block;
            margin-top: 0.25rem;
            color: #6b7280;
            font-size: 0.85rem;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .form-actions .btn {
            flex: 1;
        }
        
        .password-strength {
            margin-top: 0.5rem;
        }
        
        .strength-bar {
            height: 6px;
            background: #e5e7eb;
            border-radius: 3px;
            overflow: hidden;
            margin-bottom: 0.5rem;
        }
        
        .strength-fill {
            height: 100%;
            transition: width 0.3s, background 0.3s;
        }
        
        .strength-text {
            font-size: 0.85rem;
            font-weight: 600;
        }

        .recovery-note {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            color: #92400e;
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
        
        @media (max-width: 768px) {
            .form-container {
                padding: 1.5rem;
            }
            
            .form-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/admin_header.php'; ?>
    
    <div class="admin-container">
        <div class="admin-content">
            <div class="page-header">
                <h1>➕ Create New User</h1>
                <p>Add a new user or administrator to the system</p>
            </div>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">❌ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <div class="form-container">
                <form method="POST" action="" id="createUserForm">
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" required 
                               value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>"
                               placeholder="John Smith">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" required 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                               placeholder="john@example.com">
                        <small>User will login with this email address</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="user_role">User Role *</label>
                        <select id="user_role" name="user_role" required>
                            <option value="user" <?php echo (isset($_POST['user_role']) && $_POST['user_role'] == 'user') ? 'selected' : ''; ?>>
                                Regular User
                            </option>
                            <option value="admin" <?php echo (isset($_POST['user_role']) && $_POST['user_role'] == 'admin') ? 'selected' : ''; ?>>
                                Administrator
                            </option>
                        </select>
                        <small>
                            <strong>Regular User:</strong> Can manage own expenses only<br>
                            <strong>Administrator:</strong> Can view users and security logs
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password *</label>
                        <input type="password" id="password" name="password" required 
                               minlength="8" placeholder="Minimum 8 characters">
                        <div class="password-strength" id="passwordStrength" style="display: none;">
                            <div class="strength-bar">
                                <div class="strength-fill" id="strengthFill"></div>
                            </div>
                            <div class="strength-text" id="strengthText"></div>
                        </div>
                        <small>Password must be at least 8 characters long</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required 
                               minlength="8" placeholder="Re-enter password">
                        <small id="passwordMatch"></small>
                    </div>

                    <div class="form-group">
                        <label for="recovery_code">Recovery Code *</label>
                        <input type="text" id="recovery_code" name="recovery_code" required
                               value="<?php echo isset($_POST['recovery_code']) ? htmlspecialchars($_POST['recovery_code']) : ''; ?>"
                               placeholder="Example: Blue1234">
                        <small>This code will be used by the user to recover the account if they forget their password.</small>
                        <div class="recovery-note">
                            Give this recovery code to the user and ask them to keep it safe. It will not be shown again after account creation.
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-success">✅ Create User</button>
                        <a href="admin_users.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        const password = document.getElementById('password');
        const strengthDiv = document.getElementById('passwordStrength');
        const strengthFill = document.getElementById('strengthFill');
        const strengthText = document.getElementById('strengthText');
        
        password.addEventListener('input', function() {
            const value = this.value;
            
            if (value.length === 0) {
                strengthDiv.style.display = 'none';
                return;
            }
            
            strengthDiv.style.display = 'block';
            
            let strength = 0;
            if (value.length >= 8) strength++;
            if (value.length >= 12) strength++;
            if (/[a-z]/.test(value) && /[A-Z]/.test(value)) strength++;
            if (/\d/.test(value)) strength++;
            if (/[^a-zA-Z0-9]/.test(value)) strength++;
            
            const percentage = (strength / 5) * 100;
            strengthFill.style.width = percentage + '%';
            
            if (strength <= 2) {
                strengthFill.style.background = '#ef4444';
                strengthText.style.color = '#ef4444';
                strengthText.textContent = 'Weak';
            } else if (strength <= 3) {
                strengthFill.style.background = '#f59e0b';
                strengthText.style.color = '#f59e0b';
                strengthText.textContent = 'Medium';
            } else {
                strengthFill.style.background = '#10b981';
                strengthText.style.color = '#10b981';
                strengthText.textContent = 'Strong';
            }
        });
        
        const confirmPassword = document.getElementById('confirm_password');
        const passwordMatch = document.getElementById('passwordMatch');
        
        confirmPassword.addEventListener('input', function() {
            if (this.value === '') {
                passwordMatch.textContent = '';
                passwordMatch.style.color = '';
                return;
            }
            
            if (this.value === password.value) {
                passwordMatch.textContent = '✅ Passwords match';
                passwordMatch.style.color = '#10b981';
            } else {
                passwordMatch.textContent = '❌ Passwords do not match';
                passwordMatch.style.color = '#ef4444';
            }
        });
        
        password.addEventListener('input', function() {
            if (confirmPassword.value !== '') {
                confirmPassword.dispatchEvent(new Event('input'));
            }
        });
    </script>
</body>
</html>