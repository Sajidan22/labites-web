
<?php

session_start();

require_once __DIR__ . '/config/database.php';

$error = '';

// Jika sudah login, langsung menuju dashboard
if (!empty($_SESSION['user_id'])) {
    header("Location: admin/dashboard.php");
    exit;
}

// Memproses form login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Mencari akun berdasarkan username
    $stmt = $pdo->prepare(
        "SELECT id, name, username, password, role
         FROM users
         WHERE username = ?
         LIMIT 1"
    );

    $stmt->execute([$username]);

    $user = $stmt->fetch();

    // Memeriksa password
    if ($user && password_verify($password, $user['password'])) {

        // Membuat session baru
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        // Menuju dashboard
        header("Location: admin/dashboard.php");
        exit;

    } else {
        $error = "Username atau password salah.";
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login Admin - LABITES</title>
</head>

<body>

    <h1>LABITES</h1>
    <h2>Login Admin</h2>

    <p>Silakan masuk untuk mengelola toko LABITES.</p>

    <?php if ($error): ?>
        <p style="color: red;">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <label>Username</label>
        <br>

        <input
            type="text"
            name="username"
            placeholder="Masukkan username"
            required
        >

        <br><br>

        <label>Password</label>
        <br>

        <input
            type="password"
            name="password"
            placeholder="Masukkan password"
            required
        >

        <br><br>

        <button type="submit">Login</button>

    </form>

</body>

</html>
