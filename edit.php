<?php
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT id, title, description, level, length, image FROM courses WHERE id = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();

if (!$record) {
    exit('Record not found.');
}

$allowedLevels = ['Beginner', 'Intermediate', 'Advanced'];
$title = $record['title'];
$description = $record['description'] ?? '';
$level = $record['level'];
$length = $record['length'] ?? '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $level = trim($_POST['level'] ?? '');
    $length = trim($_POST['length'] ?? '');

    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Title is required and must be 150 characters or fewer.';
    }
    if (!in_array($level, $allowedLevels, true)) {
        $errors[] = 'Please choose a valid level.';
    }
    if (mb_strlen($length) > 50) {
        $errors[] = 'Length must be 50 characters or fewer.';
    }

    $maxSize = 2 * 1024 * 1024; // 2 MB
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $imageFile = null;
    $imagePath = null;
    $mime = null;

    $file = $_FILES['file'] ?? null;
    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    if (!$errors && $mime !== null) {
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = __DIR__ . '/uploads/' . $imageFile;
        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE courses
                 SET title = :title,
                     description = :description,
                     level = :level,
                     length = :length,
                     image = COALESCE(:image, image)
                 WHERE id = :id'
            );
            $stmt->execute([
                'title' => $title,
                'description' => $description !== '' ? $description : null,
                'level' => $level,
                'length' => $length !== '' ? $length : null,
                'image' => $imageFile, // NULL keeps the current image
                'id' => $id,
            ]);

            if ($imageFile !== null && !empty($record['image'])) {
                $oldPath = __DIR__ . '/uploads/' . basename($record['image']);
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }
            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Course - StudyHub</title>
  <link rel="stylesheet" href="week2.css">
</head>
<body>

  <header>
    <h1>StudyHub</h1>
    <p>Edit Course</p>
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
        <h2>Edit Course</h2>

        <?php if ($errors): ?>
          <ul class="errors">
            <?php foreach ($errors as $error): ?>
              <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="crud-form">
          <label for="title">Title</label>
          <input type="text" id="title" name="title"
                 value="<?= htmlspecialchars($title) ?>">

          <label for="description">Description</label>
          <textarea id="description" name="description" rows="4"><?= htmlspecialchars($description) ?></textarea>

          <label for="level">Level</label>
          <select id="level" name="level">
            <?php foreach ($allowedLevels as $opt): ?>
              <option value="<?= htmlspecialchars($opt) ?>" <?= $level === $opt ? 'selected' : '' ?>>
                <?= htmlspecialchars($opt) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <label for="length">Length (e.g. 6 weeks)</label>
          <input type="text" id="length" name="length"
                 value="<?= htmlspecialchars($length) ?>">

          <?php if (!empty($record['image'])): ?>
            <p>Current image:</p>
            <img src="uploads/<?= rawurlencode($record['image']) ?>" alt="" style="max-width: 200px;">
          <?php endif; ?>

          <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
          <input type="file" id="file" name="file"
                 accept="image/jpeg,image/png,image/webp">

          <button type="submit">Save changes</button>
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