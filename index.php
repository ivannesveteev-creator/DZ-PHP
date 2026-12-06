<?php
require_once __DIR__ . '/db.php';

$error = '';

// Создание нового сообщения (только для авторизованных)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        $error = 'Чтобы писать на стене, нужно авторизоваться.';
    } else {
        $content = trim($_POST['content'] ?? '');
        if ($content === '') {
            $error = 'Сообщение не может быть пустым.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO messages (user_id, content) VALUES (?, ?)");
            $stmt->execute(array($_SESSION['user_id'], $content));
            header('Location: index.php');
            exit();
        }
    }
}

// Получаем все сообщения и сразу считаем, сколько секунд прошло с момента создания
$sql = "
    SELECT
        m.id,
        m.user_id,
        m.content,
        m.created_at,
        m.updated_at,
        u.name AS author_name,
        TIMESTAMPDIFF(SECOND, m.created_at, NOW()) AS age_seconds
    FROM messages m
    JOIN users u ON u.id = m.user_id
    ORDER BY m.created_at DESC
";
$messages = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$limitSeconds = $editLimitHours * 3600;

$pageTitle = 'Стена сообщений';
require __DIR__ . '/templates/header.php';
?>

<h1>Стена сообщений</h1>

<?php if ($error !== ''): ?>
    <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if (isset($_SESSION['user_id'])): ?>
    <form method="POST" action="index.php" style="margin-bottom: 24px;">
        <div class="form-group">
            <label>Новое сообщение:</label>
            <textarea name="content" placeholder="Напишите что-нибудь на стене..." required></textarea>
        </div>
        <button type="submit" class="btn">Отправить</button>
    </form>
<?php else: ?>
    <div class="alert-info">
        Чтобы писать сообщения на стене, <a href="login.php">войдите</a> или <a href="register.php">зарегистрируйтесь</a>.
    </div>
<?php endif; ?>

<?php if (empty($messages)): ?>
    <p>На стене пока нет сообщений. Будьте первым!</p>
<?php else: ?>
    <?php foreach ($messages as $msg): ?>
        <?php
        $isAuthor = (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $msg['user_id']);
        $withinTimeLimit = ($msg['age_seconds'] <= $limitSeconds);
        ?>
        <div class="message-card">
            <div class="message-header">
                <span class="message-author"><?php echo htmlspecialchars($msg['author_name']); ?></span>
                <span>
                    <?php echo htmlspecialchars($msg['created_at']); ?>
                    <?php if ($msg['updated_at'] !== null): ?>
                        (изм. <?php echo htmlspecialchars($msg['updated_at']); ?>)
                    <?php endif; ?>
                </span>
            </div>
            <div class="message-text"><?php echo htmlspecialchars($msg['content']); ?></div>

            <?php if ($isAuthor): ?>
                <div class="message-actions">
                    <?php if ($withinTimeLimit): ?>
                        <a href="edit.php?id=<?php echo (int)$msg['id']; ?>" class="btn btn-small">Редактировать</a>
                        <a href="delete.php?id=<?php echo (int)$msg['id']; ?>" class="btn btn-small btn-danger" onclick="return confirm('Удалить это сообщение?');">Удалить</a>
                    <?php else: ?>
                        <span class="time-expired">
                            Время редактирования и удаления истекло (прошло более <?php echo $editLimitHours; ?> ч.)
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/templates/footer.php'; ?>