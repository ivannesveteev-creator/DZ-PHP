<?php
if (!isset($pageTitle)) {
    $pageTitle = 'Стена сообщений';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="header">
        <div class="container header-inner">
            <nav class="menu">
                <a href="index.php" class="logo">Стена сообщений</a>
            </nav>
            <div class="user-panel">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span>Привет, <b><?php echo htmlspecialchars($_SESSION['user_name']); ?></b></span>
                    <a href="logout.php" class="btn btn-small btn-secondary">Выйти</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-small">Войти</a>
                    <a href="register.php" class="btn btn-small btn-secondary">Регистрация</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
    <main class="container content">