<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("
    SELECT id, user_id, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age_seconds
    FROM messages
    WHERE id = ?
");
$stmt->execute(array($id));
$msg = $stmt->fetch(PDO::FETCH_ASSOC);

$error = '';

if (!$msg) {
    $error = 'Сообщение не найдено.';
} elseif ($msg['user_id'] != $_SESSION['user_id']) {
    $error = 'Ошибка доступа: нельзя удалить чужое сообщение.';
} elseif ($msg['age_seconds'] > $editLimitHours * 3600) {
    $error = "Удаление запрещено: прошло более {$editLimitHours} ч. с момента публикации.";
} else {
    $del = $pdo->prepare("DELETE FROM messages WHERE id = ? AND user_id = ?");
    $del->execute(array($id, $_SESSION['user_id']));
    header('Location: index.php');
    exit();
}

$pageTitle = 'Ошибка удаления';
require __DIR__ . '/templates/header.php';
?>

<h1>Ошибка удаления</h1>
<div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
<a href="index.php" class="btn btn-secondary">Вернуться на стену</a>

<?php require __DIR__ . '/templates/footer.php'; ?>