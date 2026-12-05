<?php

session_start();
if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}
require_once 'conexion.php';

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idProducto = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT);
    $tipo = $_POST['tipo'] ?? '';
    $cantidad = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT);
    $idUsuario = $_SESSION['id_usuario'];

    if (!$idProducto || !in_array($tipo, ['ENTRADA', 'SALIDA'], true) || !$cantidad || $cantidad <= 0) {
        $mensaje = '<div class="alert alert-danger">Seleccione un producto y una cantidad válida mayor a cero.</div>';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT stock_actual, nombre FROM productos WHERE id_producto = :id FOR UPDATE');
            $stmt->execute([':id' => $idProducto]);
            $producto = $stmt->fetch();

            if (!$producto) {
                throw new Exception('El producto seleccionado no existe.');
            }

            $stockActual = (int) $producto['stock_actual'];

            if ($tipo === 'SALIDA' && $cantidad > $stockActual) {
                throw new Exception("Stock insuficiente. Disponible: {$stockActual} unidades.");
            }
       
            $nuevoStock = ($tipo === 'ENTRADA') ? ($stockActual + $cantidad) : ($stockActual - $cantidad);

            $insertMov = $pdo->prepare(
                'INSERT INTO movimientos (id_producto, id_usuario, tipo, cantidad) 
                 VALUES (:id_producto, :id_usuario, :tipo, :cantidad)'
            );
            $insertMov->execute([
                ':id_producto' => $idProducto,
                ':id_usuario'  => $idUsuario,
                ':tipo'        => $tipo,
                ':cantidad'    => $cantidad
            ]);

            $updateProd = $pdo->prepare('UPDATE productos SET stock_actual = :stock WHERE id_producto = :id');
            $updateProd->execute([
                ':stock' => $nuevoStock,
                ':id'    => $idProducto
            ]);

            $pdo->commit();
            $mensaje = '<div class="alert alert-success">Movimiento registrado. Nuevo stock de <strong>' 
                     . htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') 
                     . '</strong>: ' . $nuevoStock . ' unidades.</div>';
        } catch (Exception $e) {
            $pdo->rollBack();
            $mensaje = '<div class="alert alert-danger">' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</div>';
        }
    }
}

$productos = $pdo->query('SELECT id_producto, codigo, nombre, stock_actual FROM productos ORDER BY nombre ASC')->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Entradas y Salidas de Stock</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <main class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width: 600px;">
      <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
          <span class="text-secondary small">
            Responsable: <strong><?= htmlspecialchars($_SESSION['nombre_usuario'], ENT_QUOTES, 'UTF-8') ?></strong>
          </span>
          <div class="d-flex gap-2">
            <a href="listar_productos.php" class="btn btn-sm btn-outline-primary">Ver inventario</a>
            <a href="index.php" class="btn btn-sm btn-outline-secondary">Nuevo producto</a>
          </div>
        </div>

        <h1 class="h4 mb-3">Registrar entrada o salida</h1>
        <?= $mensaje ?>

        <form method="post">
          <div class="mb-3">
            <label for="id_producto" class="form-label">Producto</label>
            <select name="id_producto" id="id_producto" class="form-select" required>
              <option value="">Seleccione un producto...</option>
              <?php foreach ($productos as $prod): ?>
                <option value="<?= (int) $prod['id_producto'] ?>">
                  <?= htmlspecialchars($prod['codigo'] . ' - ' . $prod['nombre'] . ' (Stock actual: ' . $prod['stock_actual'] . ')', ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label for="tipo" class="form-label">Tipo de movimiento</label>
              <select name="tipo" id="tipo" class="form-select" required>
                <option value="ENTRADA">Entrada (Sumar stock)</option>
                <option value="SALIDA">Salida (Restar stock)</option>
              </select>
            </div>

            <div class="col-md-6">
              <label for="cantidad" class="form-label">Cantidad</label>
              <input type="number" name="cantidad" id="cantidad" class="form-control" min="1" step="1" required>
            </div>
          </div>

          <button type="submit" class="btn btn-primary w-100">Actualizar stock</button>
        </form>
      </div>
    </div>
  </main>
</body>
</html>