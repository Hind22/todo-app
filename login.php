<?php
require_once "db.php";
session_start();

$msg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $email = trim($_POST["email"] ?? "");
  $password = $_POST["password"] ?? "";

  $stmt = $conn->prepare("SELECT id, username, password_hash FROM users WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $res = $stmt->get_result();

  if ($res->num_rows === 0) {
    $msg = "❌ Email incorrect.";
  } else {
    $user = $res->fetch_assoc();
    if (!password_verify($password, $user["password_hash"])) {
      $msg = "❌ Mot de passe incorrect.";
    } else {
      $_SESSION["user_id"] = (int)$user["id"];
      $_SESSION["username"] = $user["username"];
      header("Location: index.php");
      exit;
    }
  }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Login</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container card">
  <h2>Login</h2>
  <?php if ($msg) echo "<p class='msg error'>$msg</p>"; ?>

  <form method="POST">
    <label>Email</label>
    <input type="email" name="email" required>

    <label>Password</label>
    <input type="password" name="password" required>

    <button class="btn primary" type="submit">Login</button>
  </form>

  <p class="small">No account? <a href="register.php">Register</a></p>
</div>
</body>
</html>