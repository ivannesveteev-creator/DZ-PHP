<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("
    SELECT id, user_id, content, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age_seconds
    FROM messages
    WHERE id = ?
");
$stmt->execute(array($id));
$msg = $stmt->fetch(PDO::FETCH_ASSOC);

$error = '';
$canEdit = true;

if (!$msg) {
    $error = 'Сообщение не найдено.';
    $canEdit = false;
} elseif ($msg['user_id'] != $_SESSION['user_id']) {
    $error = 'Ошибка доступа: нельзя редактировать чужое сообщение.';
    $canEdit = false;
} elseif ($msg['age_seconds'] > $editLimitHours * 3600) {
    $error = "Редактирование запрещено: прошло более {$editLimitHours} ч. с момента публикации.";
    $canEdit = false;
}

if ($canEdit && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $content = trim($_POST['content'] ?? '');
    if ($content === '') {
        $error = 'Сообщение не может быть пустым.';
    } else {
        $upd = $pdo->prepare("UPDATE messages SET content = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
        $upd->execute(array($content, $id, $_SESSION['user_id']));
        header('Location: index.php');
        exit();
    }
}

$pageTitle = 'Редактирование сообщения';
require __DIR__ . '/templates/header.php';
?>

<h1>Редактирование сообщения</h1>

<?php if ($error !== ''): ?>
    <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($canEdit): ?>
    <form method="POST" action="edit.php?id=<?php echo $id; ?>">
        <div class="form-group">
            <label>Текст сообщения:</label>
            <textarea name="content" required><?php echo htmlspecialchars($_POST['content'] ?? $msg['content']); ?></textarea>
        </div>
        <button type="submit" class="btn">Сохранить</button>
        <a href="index.php" class="btn btn-secondary">Отмена</a>
    </form>
<?php else: ?>
    <a href="index.php" class="btn btn-secondary">Вернуться на стену</a>
<?php endif; ?>

<?php require __DIR__ . '/templates/footer.php'; ?>