<?php
session_start();

// Database credentials (VULNERABLE: stored in source code)
$dbHost = "localhost";
$dbUser = "root";
$dbPass = "";
$dbName = "nawezadb";

// Create connection
$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);

// VULNERABILITY 1: No error handling
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = "";
$success = "";

// Check if user is logged in
if (isset($_SESSION["user_id"])) {
    $isLoggedIn = true;
} else {
    $isLoggedIn = false;
}

// Handle logout
if (isset($_GET["logout"])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// Handle registration
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["register"])) {
    $username = $_POST["username"];
    $email = $_POST["email"];
    $password = $_POST["password"];
    
    // VULNERABILITY 2: No input validation
    // VULNERABILITY 3: SQL Injection vulnerable query
    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $error = "Email already exists!";
    } else {
        // VULNERABILITY 4: Plain text password storage (no hashing)
        // VULNERABILITY 5: No password strength requirements
        $sql = "INSERT INTO users (username, email, password) 
                VALUES ('$username', '$email', '$password')";
        
        if ($conn->query($sql) === TRUE) {
            $success = "Registration successful! You can now login.";
        } else {
            // VULNERABILITY 6: Exposing database errors to user
            $error = "Error: " . $conn->error;
        }
    }
}

// Handle login
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["login"])) {
    $email = $_POST["login_email"];
    $password = $_POST["login_password"];
    
    // VULNERABILITY 7: SQL Injection vulnerable query
    // VULNERABILITY 8: No protection against brute force
    $sql = "SELECT * FROM users WHERE email = '$email' AND password = '$password'";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // VULNERABILITY 9: Session stored without proper security
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["email"] = $user["email"];
        
        $success = "Login successful!";
        $isLoggedIn = true;
        // Redirect to dashboard
        header("Location: dashboard.php");
        exit();
    } else {
        // VULNERABILITY 10: No timing attack protection
        $error = "Invalid email or password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome at Naweza</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 400px;
        }

        .form-wrapper {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }

        .form-container {
            display: none;
        }

        .form-container.active {
            display: block;
        }

        .form-container h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
            font-size: 28px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.2s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-logout {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            width: auto;
            padding: 10px 20px;
            margin-left: 10px;
        }

        .toggle {
            text-align: center;
            margin-top: 20px;
            color: #666;
            font-size: 14px;
        }

        .toggle a {
            color: #667eea;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
        }

        .toggle a:hover {
            text-decoration: underline;
        }

        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: bold;
            text-align: center;
        }

        .alert.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .dashboard {
            text-align: center;
        }

        .dashboard h2 {
            color: #333;
            margin-bottom: 30px;
            font-size: 32px;
        }

        .user-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
        }

        .user-info p {
            margin: 10px 0;
            color: #555;
            font-size: 16px;
        }

        .user-info strong {
            color: #667eea;
        }

        .button-group {
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-wrapper">
            
            <!-- Dashboard (Logged In) -->
            <?php if ($isLoggedIn): ?>
                <div class="dashboard">
                    <h2>Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?>!</h2>
                    
                    <div class="user-info">
                        <p><strong>Username:</strong> <?php echo htmlspecialchars($_SESSION["username"]); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION["email"]); ?></p>
                        <p><strong>User ID:</strong> <?php echo htmlspecialchars($_SESSION["user_id"]); ?></p>
                    </div>
                    
                    <div class="button-group">
                        <a href="?logout=true" class="btn btn-logout">Logout</a>
                    </div>
                </div>

            <!-- Registration Form -->
            <?php else: ?>
                <div id="registerSection" class="form-container active">
                    <h2>Register</h2>
                    
                    <?php if (!empty($success)): ?>
                        <div class="alert success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <?php if (!empty($error) && isset($_POST["register"])): ?>
                        <div class="alert error"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="username">Username:</label>
                            <input 
                                type="text" 
                                id="username" 
                                name="username" 
                                required
                                value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email:</label>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                required
                                value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="password">Password:</label>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                required
                            >
                        </div>
                        
                        <button type="submit" name="register" class="btn">Register</button>
                    </form>
                    
                    <p class="toggle">Already have an account? 
                        <a onclick="toggleForms()">Login here</a>
                    </p>
                </div>

                <!-- Login Form -->
                <div id="loginSection" class="form-container">
                    <h2>Login</h2>
                    
                    <?php if (!empty($error) && isset($_POST["login"])): ?>
                        <div class="alert error"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="login_email">Email:</label>
                            <input 
                                type="email" 
                                id="login_email" 
                                name="login_email" 
                                required
                                value="<?php echo isset($_POST['login_email']) ? htmlspecialchars($_POST['login_email']) : ''; ?>"
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="login_password">Password:</label>
                            <input 
                                type="password" 
                                id="login_password" 
                                name="login_password" 
                                required
                            >
                        </div>
                        
                        <button type="submit" name="login" class="btn">Login</button>
                    </form>
                    
                    <p class="toggle">Don't have an account? 
                        <a onclick="toggleForms()">Register here</a>
                    </p>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <script>
        function toggleForms() {
            document.getElementById('registerSection').classList.toggle('active');
            document.getElementById('loginSection').classList.toggle('active');
        }
    </script>
</body>
</html>

<?php $conn->close(); ?>