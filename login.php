<?php
session_start();
include 'db.php';
$msg = "";

if (isset($_POST['login'])) {
    $user = trim($_POST['username']);
    $pass = $_POST['password'];

    $stmt = $conn->prepare("SELECT password FROM users WHERE username = ?");
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($hashed_pass);
        $stmt->fetch();
        if (password_verify($pass, $hashed_pass)) {
            $_SESSION['username'] = $user;
            header("Location: index.php");
            exit();
        } else {
            $msg = "<span style='color:red;'>Login Failed: Incorrect password!</span>";
        }
    } else {
        $msg = "<span style='color:red;'>Login Failed: Username not found!</span>";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Login</title>
    <style>
        body { font-family: Arial; background: #f4f4f4; text-align: center; margin-top: 100px; }
        .box { background: white; padding: 30px; width: 300px; margin: 0 auto; border: 1px solid #ddd; border-radius: 8px; }
        input { width: 90%; padding: 10px; margin: 10px 0; }
        button { width: 95%; padding: 10px; background: #007bff; color: white; border: none; cursor: pointer; }
    </style>
</head>
<body>
    <div class="box">
        <h2>User Login</h2>
        <?php echo $msg; ?>
        <form method="POST" action="">
            <input type="text" name="username" placeholder="Username" required><br>
            <input type="password" name="password" placeholder="Password" required><br>
            <button type="submit" name="login">Login</button>
        </form>
        <p><a href="register.php">Create an Account</a></p>
    </div>
</body>
</html>