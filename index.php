<?php
require __DIR__ . '/connect.php';

$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'c.title LIKE :search';
    $params['search'] = '%' . $search . '%';
}

if ($filter !== '') {
    $where[] = 'c.level = :filter';
    $params['filter'] = $filter;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM courses c';

$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT c.id, c.title, c.description, c.level, c.length, c.image'
     . $fromSql . $whereSql
     . ' ORDER BY c.id DESC LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>StudyHub</title>
  <link rel="stylesheet" href="week2.css">
</head>
<body>

  <header>
    <h1>StudyHub</h1>
    <p>Student Learning Resource Platform</p>
    <nav>
      <ul>
        <li><a href="index.php">Courses</a></li>
        <li><a href="add.php">Add Course</a></li>
      </ul>
    </nav>
  </header>

  <div class="main-grid">
    <main>
      <section id="courses">
        <h2>Courses</h2>

        <form method="get" action="index.php" class="search-form">
          <input type="search" name="q" placeholder="Search courses..."
                 value="<?= htmlspecialchars($search) ?>">

          <select name="filter">
            <option value="">All Levels</option>
            <option value="Beginner" <?= $filter === 'Beginner' ? 'selected' : '' ?>>Beginner</option>
            <option value="Intermediate" <?= $filter === 'Intermediate' ? 'selected' : '' ?>>Intermediate</option>
            <option value="Advanced" <?= $filter === 'Advanced' ? 'selected' : '' ?>>Advanced</option>
          </select>

          <button type="submit">Search</button>
          <a href="index.php">Reset</a>
        </form>

        <div class="course-grid">
          <?php if (!$rows): ?>
            <p>No records found.</p>
          <?php endif; ?>

          <?php foreach ($rows as $row): ?>
            <article class="card">
              <?php if (!empty($row['image'])): ?>
                <img src="uploads/<?= rawurlencode($row['image']) ?>" alt="">
              <?php endif; ?>
              <h3><?= htmlspecialchars($row['title']) ?></h3>
              <p><?= htmlspecialchars($row['description'] ?? '') ?></p>
              <p>
                <small>
                  <?= htmlspecialchars($row['level']) ?>
                  <?php if (!empty($row['length'])): ?>
                    • <?= htmlspecialchars($row['length']) ?>
                  <?php endif; ?>
                </small>
              </p>
              <div class="card-actions">
                <a href="edit.php?id=<?= (int) $row['id'] ?>">Edit</a>
                <a href="delete.php?id=<?= (int) $row['id'] ?>">Delete</a>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
          <nav class="pagination" aria-label="Pagination">
            <?php
            for ($i = 1; $i <= $totalPages; $i++) {
                $linkParams = ['page' => $i];
                if ($search !== '') {
                    $linkParams['q'] = $search;
                }
                if ($filter !== '') {
                    $linkParams['filter'] = $filter;
                }
                $url = 'index.php?' . http_build_query($linkParams);
                $activeClass = $i === $page ? ' class="active"' : '';
                echo '<a href="' . htmlspecialchars($url) . '"' . $activeClass . '>' . $i . '</a> ';
            }
            ?>
          </nav>
        <?php endif; ?>
      </section>
    </main>

    <aside id="notices">
      <h2>Notices</h2>
      <ul>
        <li>Workshop due Friday.</li>
        <li>Lab on Wednesday.</li>
      </ul>
      <h2>Links</h2>
      <ul>
        <li><a href="https://www.w3schools.com/" target="_blank">W3Schools</a></li>
      </ul>
    </aside>
  </div>

  <footer>
    <p>StudyHub</p>
  </footer>

</body>
</html>