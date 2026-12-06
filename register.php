<?php
require_once __DIR__ . '/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Заполните все поля.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Некорректный формат электронной почты.';
    } elseif (strlen($password) < 4) {
        $error = 'Пароль должен быть не короче 4 символов.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Пароли не совпадают.';
    } else {
        // Проверяем, не занят ли email
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute(array($email));
        if ($stmt->fetch()) {
            $error = 'Пользователь с таким email уже зарегистрирован.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $stmt->execute(array($name, $email, $hash));

            // Сразу авторизуем пользователя после регистрации
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['user_name'] = $name;

            header('Location: index.php');
            exit();
        }
    }
}

$pageTitle = 'Регистрация — Стена сообщений';
require __DIR__ . '/templates/header.php';
?>

<h1>Регистрация</h1>

<?php if ($error !== ''): ?>
    <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<form method="POST" action="register.php">
    <div class="form-group">
        <label>Имя в чате:</label>
        <input type="text" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
    </div>
    <div class="form-group">
        <label>Электронная почта:</label>
        <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
    </div>
    <div class="form-group">
        <label>Пароль:</label>
        <input type="password" name="password" required>
    </div>
    <div class="form-group">
        <label>Подтверждение пароля:</label>
        <input type="password" name="password_confirm" required>
    </div>
    <button type="submit" class="btn">Зарегистрироваться</button>
</form>

<?php require __DIR__ . '/templates/footer.php'; ?>