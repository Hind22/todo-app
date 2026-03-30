<?php
session_start();
if (!isset($_SESSION["user_id"])) {
  header("Location: login.php");
  exit;
}

require_once "db.php";
$user_id = (int)$_SESSION["user_id"];
$task_id = (int)($_GET["id"] ?? 0);

if ($task_id <= 0) {
  header("Location: index.php");
  exit;
}

// Get task (must belong to user)
$stmt = $conn->prepare("SELECT * FROM tasks WHERE id=? AND user_id=?");
$stmt->bind_param("ii", $task_id, $user_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
  header("Location: index.php");
  exit;
}
$task = $res->fetch_assoc();

$msg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $title = trim($_POST["title"] ?? "");
  $description = trim($_POST["description"] ?? "");
  $priority = $_POST["priority"] ?? "LOW";
  $deadline = $_POST["deadline"] ?? null;

  if ($deadline === "") $deadline = null;

  if ($title === "") {
    $msg = "⚠️ Title is required.";
  } else {
    $stmt = $conn->prepare("UPDATE tasks SET title=?, description=?, priority=?, deadline=? WHERE id=? AND user_id=?");
    $stmt->bind_param("ssssii", $title, $description, $priority, $deadline, $task_id, $user_id);
    $stmt->execute();
    header("Location: index.php");
    exit;
  }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Edit task</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container card">
  <h2>Edit task</h2>
  <?php if ($msg) echo "<p class='msg error'>$msg</p>"; ?>

  <form method="POST">
    <label>Title</label>
    <input name="title" value="<?= htmlspecialchars($task["title"]) ?>" required>

    <label>Description</label>
    <textarea name="description"><?= htmlspecialchars($task["description"] ?? "") ?></textarea>

    <div class="grid2">
      <div>
        <label>Priority</label>
        <select name="priority">
          <option value="LOW" <?= $task["priority"]==="LOW"?"selected":"" ?>>LOW</option>
          <option value="MEDIUM" <?= $task["priority"]==="MEDIUM"?"selected":"" ?>>MEDIUM</option>
          <option value="HIGH" <?= $task["priority"]==="HIGH"?"selected":"" ?>>HIGH</option>
        </select>
      </div>
      <div>
        <label>Deadline</label>
        <input type="date" name="deadline" value="<?= htmlspecialchars($task["deadline"] ?? "") ?>">
      </div>
    </div>

    <button class="btn primary" type="submit">Save</button>
    <a class="btn" href="index.php">Cancel</a>
  </form>
</div>
</body>
</html>