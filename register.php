<?php
include 'db.php';
$msg = "";

if (isset($_POST['register'])) {
    $user = trim($_POST['username']);
    $pass = $_POST['password'];

    if (!empty($user) && !empty($pass)) {
        $check = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $check->bind_param("s", $user);
        $check->execute();
        $check->store_result();
        
        if ($check->num_rows > 0) {
            $msg = "<span style='color:red;'>Username already exists!</span>";
        } else {
            $hashed_pass = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
            $stmt->bind_param("ss", $user, $hashed_pass);
            if ($stmt->execute()) {
                $msg = "<span style='color:green;'>Registration Successful! You can now login.</span>";
            } else {
                $msg = "<span style='color:red;'>Error registering user.</span>";
            }
            $stmt->close();
        }
        $check->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Registration</title>
    <style>
        body { font-family: Arial; background: #f4f4f4; text-align: center; margin-top: 100px; }
        .box { background: white; padding: 30px; width: 300px; margin: 0 auto; border: 1px solid #ddd; border-radius: 8px; }
        input { width: 90%; padding: 10px; margin: 10px 0; }
        button { width: 95%; padding: 10px; background: #28a745; color: white; border: none; cursor: pointer; }
    </style>
</head>
<body>
    <div class="box">
        <h2>User Registration</h2>
        <?php echo $msg; ?>
        <form method="POST" action="">
            <input type="text" name="username" placeholder="Enter Username" required><br>
            <input type="password" name="password" placeholder="Enter Password" required><br>
            <button type="submit" name="register">Register</button>
        </form>
        <p><a href="login.php">Go to Login</a></p>
    </div>
</body>
</html>