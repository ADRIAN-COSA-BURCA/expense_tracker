<?php
session_start();
require_once 'config/database.php';
require_once 'classes/CSRF.php';

$database = new Database();
$db = $database->getConnection();

$errors = array();
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['recover_account'])) {
    CSRF::verify();

    $email = trim($_POST['email'] ?? '');
    $recovery_code = trim($_POST['recovery_code'] ?? '');

    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }

    if (empty($recovery_code)) {
        $errors[] = "Recovery code is required";
    }

    if (empty($errors)) {
        $query = "SELECT user_id, email, recovery_code_hash 
                  FROM users 
                  WHERE email = :email 
                  LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $errors[] = "No account found with that email address";
        } elseif (empty($user['recovery_code_hash'])) {
            $errors[] = "This account does not have a recovery code set";
        } elseif (!password_verify($recovery_code, $user['recovery_code_hash'])) {
            $errors[] = "Recovery code is incorrect";
        } else {
            $_SESSION['password_reset_user_id'] = $user['user_id'];
            $_SESSION['password_reset_email'] = $user['email'];

            header("Location: set_new_password.php");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recover Account - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f7fb;
        }

        .auth-page-wrapper {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 60px 20px;
            box-sizing: border-box;
        }

        .auth-page-inner {
            width: 100%;
            max-width: 700px;
        }

        .welcome-section {
            text-align: center;
            margin-bottom: 30px;
        }

        .welcome-section h1 {
            margin-bottom: 10px;
            color: #2d3748;
            font-size: 2.2rem;
        }

        .subtitle {
            color: #718096;
            font-size: 1rem;
            margin: 0;
        }

        .content-box {
            background: #ffffff;
            max-width: 600px;
            margin: 0 auto;
            padding: 32px;
            border-radius: 16px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
            box-sizing: border-box;
        }

        .content-box h2 {
            margin-top: 0;
            margin-bottom: 24px;
            color: #2d3748;
            font-size: 1.8rem;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2d3748;
        }

        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #d9dee8;
            border-radius: 10px;
            font-size: 1rem;
            box-sizing: border-box;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.12);
        }

        .form-group small {
            display: block;
            margin-top: 8px;
            color: #718096;
            font-size: 0.9rem;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            padding: 12px 22px;
            border: none;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-primary {
            background: #667eea;
            color: #fff;
        }

        .btn-primary:hover {
            background: #5568d3;
        }

        .btn-secondary {
            background: #6b7280;
            color: #fff;
        }

        .btn-secondary:hover {
            background: #5b6270;
        }

        .alert {
            max-width: 600px;
            margin: 0 auto 20px auto;
            padding: 15px 18px;
            border-radius: 10px;
            box-sizing: border-box;
        }

        .alert p {
            margin: 0 0 6px 0;
        }

        .alert p:last-child {
            margin-bottom: 0;
        }

        .alert-error {
            background: #fdecea;
            color: #b42318;
            border-left: 4px solid #ef4444;
        }

        .alert-success {
            background: #ecfdf3;
            color: #027a48;
            border-left: 4px solid #10b981;
        }

        .alert-info {
            background: #eaf4ff;
            color: #1d4f91;
            border-left: 4px solid #3b82f6;
            margin-bottom: 25px;
        }

        .instruction-title {
            font-weight: 700;
            margin-bottom: 8px;
        }

        @media (max-width: 768px) {
            .auth-page-wrapper {
                padding: 30px 15px;
            }

            .content-box {
                padding: 24px 20px;
            }

            .welcome-section h1 {
                font-size: 1.8rem;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                text-align: center;
                box-sizing: border-box;
            }
        }
    </style>
</head>
<body>
    <div class="auth-page-wrapper">
        <div class="auth-page-inner">
            <div class="welcome-section">
                <h1>🔐 Recover Account</h1>
                <p class="subtitle">Use your email and recovery code to reset your password</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <p><?php echo htmlspecialchars($success); ?></p>
                </div>
            <?php endif; ?>

            <div class="content-box">
                <h2>Verify Your Identity</h2>

                <div class="alert alert-info">
                    <p class="instruction-title">ℹ️ Recovery Instructions</p>
                    <p>Enter the email address linked to your account and the recovery code given to you when the account was created.</p>
                </div>

                <form method="POST" action="">
                    <?php echo CSRF::tokenField(); ?>

                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            required
                            value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                            autocomplete="email"
                        >
                    </div>

                    <div class="form-group">
                        <label for="recovery_code">Recovery Code *</label>
                        <input
                            type="text"
                            id="recovery_code"
                            name="recovery_code"
                            required
                            value="<?php echo isset($_POST['recovery_code']) ? htmlspecialchars($_POST['recovery_code']) : ''; ?>"
                            autocomplete="off"
                        >
                        <small>Enter the recovery code exactly as provided.</small>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="recover_account" class="btn btn-primary">Continue</button>
                        <a href="login.php" class="btn btn-secondary">Back to Login</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>