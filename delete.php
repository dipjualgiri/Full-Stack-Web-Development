<?php
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT id, title, image FROM courses WHERE id = :id');
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();

if (!$record) {
    exit('Record not found.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare('DELETE FROM courses WHERE id = :id');
        $del->execute(['id' => $id]);

        if (!empty($record['image'])) {
            $path = __DIR__ . '/uploads/' . basename($record['image']);
            if (is_file($path)) {
                unlink($path);
            }
        }

        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This record could not be deleted.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Delete Course - StudyHub</title>
  <link rel="stylesheet" href="week2.css">
</head>
<body>

  <header>
    <h1>StudyHub</h1>
    <p>Delete Course</p>
    <nav>
      <ul>
        <li><a href="index.php">Courses</a></li>
        <li><a href="add.php">Add Course</a></li>
      </ul>
    </nav>
  </header>

  <div class="main-grid">
    <main>
      <section>
        <h2>Delete Course</h2>

        <?php if ($error): ?>
          <p class="errors"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <p>Are you sure you want to delete <strong><?= htmlspecialchars($record['title']) ?></strong>?</p>

        <form method="post">
          <button type="submit">Yes, delete</button>
          <a href="index.php">Cancel</a>
        </form>
      </section>
    </main>
  </div>

  <footer>
    <p>StudyHub</p>
  </footer>

</body>
</html>