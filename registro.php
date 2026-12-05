<?php
session_start();
require_once 'conexion.php';

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (mb_strlen($nombre) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 4) {
        $mensaje = '<div class="alert alert-danger">Complete todos los campos correctamente (contraseña mínimo 4 caracteres).</div>';
    } else {

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $sql = 'INSERT INTO usuarios (nombre, email, password) VALUES (:nombre, :email, :password)';
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nombre' => $nombre,
                ':email' => $email,
                ':password' => $hash
            ]);
            $mensaje = '<div class="alert alert-success">Usuario registrado. <a href="login.php">Inicia sesión aquí</a>.</div>';
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $mensaje = '<div class="alert alert-warning">Ese correo ya está registrado.</div>';
            } else {
                $mensaje = '<div class="alert alert-danger">Error al registrar usuario.</div>';
            }
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Registro de Usuario</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <main class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width: 450px;">
      <div class="card-body p-4">
        <h1 class="h4 mb-3">Crear cuenta</h1>
        <?= $mensaje ?>
        <form method="post">
          <div class="mb-3">
            <label class="form-label">Nombre completo</label>
            <input type="text" name="nombre" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Correo electrónico</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Contraseña</label>
            <input type="password" name="password" class="form-control" minlength="4" required>
          </div>
          <button type="submit" class="btn btn-primary w-100">Registrarse</button>
        </form>
        <p class="mt-3 text-center mb-0">
          ¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a>
        </p>
      </div>
    </div>
  </main>
</body>
</html>