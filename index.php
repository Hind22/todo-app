<?php
session_start();
if (!isset($_SESSION["user_id"])) {
  header("Location: login.php");
  exit;
}

require_once "db.php";
$user_id = (int)$_SESSION["user_id"];

// ADD TASK
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_task"])) {
  $title = trim($_POST["title"] ?? "");
  $description = trim($_POST["description"] ?? "");
  $priority = $_POST["priority"] ?? "LOW";
  $deadline = $_POST["deadline"] ?? null;

  if ($title !== "") {
    // deadline can be "" => store NULL
    if ($deadline === "") $deadline = null;

    $stmt = $conn->prepare("INSERT INTO tasks (user_id, title, description, priority, deadline) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $title, $description, $priority, $deadline);
    $stmt->execute();
  }
  header("Location: index.php");
  exit;
}

// DONE / UNDO
if (isset($_GET["done"])) {
  $task_id = (int)$_GET["done"];
  $stmt = $conn->prepare("UPDATE tasks SET status='DONE' WHERE id=? AND user_id=?");
  $stmt->bind_param("ii", $task_id, $user_id);
  $stmt->execute();
  header("Location: index.php");
  exit;
}
if (isset($_GET["undo"])) {
  $task_id = (int)$_GET["undo"];
  $stmt = $conn->prepare("UPDATE tasks SET status='PENDING' WHERE id=? AND user_id=?");
  $stmt->bind_param("ii", $task_id, $user_id);
  $stmt->execute();
  header("Location: index.php");
  exit;
}

// DELETE
if (isset($_GET["delete"])) {
  $task_id = (int)$_GET["delete"];
  $stmt = $conn->prepare("DELETE FROM tasks WHERE id=? AND user_id=?");
  $stmt->bind_param("ii", $task_id, $user_id);
  $stmt->execute();
  header("Location: index.php");
  exit;
}

// FILTER
$filter = $_GET["filter"] ?? "ALL";
if ($filter === "PENDING" || $filter === "DONE") {
  $stmt = $conn->prepare("SELECT * FROM tasks WHERE user_id=? AND status=? ORDER BY created_at DESC");
  $stmt->bind_param("is", $user_id, $filter);
} else {
  $stmt = $conn->prepare("SELECT * FROM tasks WHERE user_id=? ORDER BY created_at DESC");
  $stmt->bind_param("i", $user_id);
}
$stmt->execute();
$tasks = $stmt->get_result();

// STATS
$stmt2 = $conn->prepare("SELECT 
  COUNT(*) AS total,
  SUM(status='DONE') AS done_count,
  SUM(status='PENDING') AS pending_count
  FROM tasks WHERE user_id=?");
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$stats = $stmt2->get_result()->fetch_assoc();

$total = (int)($stats["total"] ?? 0);
$done  = (int)($stats["done_count"] ?? 0);
$pend  = (int)($stats["pending_count"] ?? 0);
$percent = $total > 0 ? round(($done / $total) * 100) : 0;
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Todo App</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">

  <div class="topbar">
    <div>
      <h1>Welcome <?= htmlspecialchars($_SESSION["username"]) ?> 👋</h1>
      <p class="small">You are logged in ✅</p>
    </div>
    <div>
      <a class="btn" href="logout.php">Logout</a>
    </div>
  </div>

  <div class="stats">
    <div class="stat"><b>Total</b><div><?= $total ?></div></div>
    <div class="stat"><b>Done</b><div><?= $done ?></div></div>
    <div class="stat"><b>Pending</b><div><?= $pend ?></div></div>
    <div class="stat"><b>Progress</b><div><?= $percent ?>%</div></div>
  </div>

  <div class="card">
    <h2>Add a task</h2>
    <form method="POST">
      <label>Title</label>
      <input name="title" placeholder="Task title" required>

      <label>Description</label>
      <textarea name="description" placeholder="Description (optional)"></textarea>

      <div class="grid2">
        <div>
          <label>Priority</label>
          <select name="priority">
            <option value="LOW">LOW</option>
            <option value="MEDIUM">MEDIUM</option>
            <option value="HIGH">HIGH</option>
          </select>
        </div>
        <div>
          <label>Deadline</label>
          <input type="date" name="deadline">
        </div>
      </div>

      <button class="btn primary" name="add_task">Add</button>
    </form>
  </div>

  <div class="card">
    <div class="tasks-header">
      <h2>My tasks</h2>
      <div class="filters">
        <a class="btn <?= ($filter==='ALL'?'active':'') ?>" href="index.php">All</a>
        <a class="btn <?= ($filter==='PENDING'?'active':'') ?>" href="index.php?filter=PENDING">Pending</a>
        <a class="btn <?= ($filter==='DONE'?'active':'') ?>" href="index.php?filter=DONE">Done</a>
      </div>
    </div>

    <?php if ($tasks->num_rows === 0): ?>
      <p class="small">No tasks yet.</p>
    <?php endif; ?>

    <?php while ($t = $tasks->fetch_assoc()) : ?>
      <?php
        $prioClass = strtolower($t["priority"]); // low/medium/high
        $isDone = ($t["status"] === "DONE");
      ?>
      <div class="task <?= $isDone ? 'done' : '' ?>">
        <div class="task-main">
          <div class="task-title">
            <?= htmlspecialchars($t["title"]) ?>
            <?php if ($isDone) echo " ✅"; ?>
          </div>

          <div class="meta">
            <span class="badge <?= $prioClass ?>"><?= htmlspecialchars($t["priority"]) ?></span>
            <span class="pill">Deadline: <?= $t["deadline"] ? htmlspecialchars($t["deadline"]) : "—" ?></span>
            <span class="pill">Status: <?= htmlspecialchars($t["status"]) ?></span>
          </div>

          <?php if (!empty($t["description"])): ?>
            <div class="desc"><?= nl2br(htmlspecialchars($t["description"])) ?></div>
          <?php endif; ?>
        </div>

        <div class="task-actions">
          <?php if (!$isDone): ?>
            <a class="btn" href="index.php?done=<?= (int)$t["id"] ?>">Mark Done</a>
          <?php else: ?>
            <a class="btn" href="index.php?undo=<?= (int)$t["id"] ?>">Undo</a>
          <?php endif; ?>

          <a class="btn" href="edit_task.php?id=<?= (int)$t["id"] ?>">Edit</a>

          <a class="btn danger" href="index.php?delete=<?= (int)$t["id"] ?>" onclick="return confirm('Delete this task?')">Delete</a>
        </div>
      </div>
    <?php endwhile; ?>

  </div>

</div>
</body>
</html>