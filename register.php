<?php
require_once "db.php";
session_start();

$msg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $username = trim($_POST["username"] ?? "");
  $email    = trim($_POST["email"] ?? "");
  $password = $_POST["password"] ?? "";

  if ($username === "" || $email === "" || $password === "") {
    $msg = "⚠️ Remplis tous les champs.";
  } else {
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
      $msg = "⚠️ Email déjà utilisé.";
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
      $stmt->bind_param("sss", $username, $email, $hash);
      $stmt->execute();

      $msg = "✅ Compte créé ! Connecte-toi.";
    }
  }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Register</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container card">
  <h2>Create account</h2>
  <?php if ($msg) echo "<p class='msg'>$msg</p>"; ?>

  <form method="POST">
    <label>Username</label>
    <input name="username" required>

    <label>Email</label>
    <input type="email" name="email" required>

    <label>Password</label>
    <input type="password" name="password" required>

    <button class="btn primary" type="submit">Register</button>
  </form>

  <p class="small">Already have an account? <a href="login.php">Login</a></p>
</div>
</body>
</html>