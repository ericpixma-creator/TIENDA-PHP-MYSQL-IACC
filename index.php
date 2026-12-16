<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
function e(mixed $v): string {return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');}
function clp(mixed $v): string {return '$' . number_format((float)$v, 0, ',', '.');}
function txt(string $key, int $max=220): string {
    $v = trim((string)($_POST[$key] ?? ''));
    if ($v === '' || mb_strlen($v) > $max) throw new InvalidArgumentException("Campo inválido: $key");
    return $v;
}
$message = ''; $error = '';
try {
    $pdo = db();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
            throw new InvalidArgumentException('Token de seguridad inválido.');
        }
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'producto') {
            $nombre = txt('nombre',100);
            $descripcion = txt('descripcion',255);
            $precio = filter_input(INPUT_POST,'precio',FILTER_VALIDATE_FLOAT);
            $stock = filter_input(INPUT_POST,'stock',FILTER_VALIDATE_INT);
            if ($precio === false || $precio === null || $precio <= 0 || $stock === false || $stock === null || $stock < 0) {
                throw new InvalidArgumentException('Precio o stock inválido.');
            }
            $stmt = $pdo->prepare('INSERT INTO PRODUCTO(nombre,descripcion,precio,stock) VALUES (?,?,?,?)');
            $stmt->execute([$nombre,$descripcion,$precio,$stock]);
            $message = 'Producto registrado correctamente.';
        } elseif ($action === 'cliente') {
            $nombre = txt('nombre',120);
            $email = txt('email',190);
            $direccion = txt('direccion',220);
            if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Correo inválido.');
            $stmt = $pdo->prepare('INSERT INTO CLIENTE(nombre,email,direccion) VALUES (?,?,?)');
            $stmt->execute([$nombre,$email,$direccion]);
            $message = 'Cliente registrado correctamente.';
        } elseif ($action === 'compra') {
            $idProducto=filter_input(INPUT_POST,'id_producto',FILTER_VALIDATE_INT);
            $idCliente=filter_input(INPUT_POST,'id_cliente',FILTER_VALIDATE_INT);
            $cantidad=filter_input(INPUT_POST,'cantidad',FILTER_VALIDATE_INT);
            if (!$idProducto || !$idCliente || !$cantidad || $cantidad < 1 || $cantidad > 100) {
                throw new InvalidArgumentException('Datos de compra inválidos.');
            }
            $pdo->beginTransaction();
            try {
                $stmt=$pdo->prepare('SELECT precio,stock FROM PRODUCTO WHERE id_producto=? FOR UPDATE');
                $stmt->execute([$idProducto]);
                $p=$stmt->fetch();
                if (!$p || (int)$p['stock']<$cantidad) throw new InvalidArgumentException('Producto inexistente o stock insuficiente.');
                $stmt=$pdo->prepare('SELECT id_cliente FROM CLIENTE WHERE id_cliente=?');
                $stmt->execute([$idCliente]);
                if (!$stmt->fetch()) throw new InvalidArgumentException('Cliente inexistente.');
                $total = round((float)$p['precio']*$cantidad,2);
                $stmt=$pdo->prepare('INSERT INTO COMPRA(cantidad,total,fecha,id_producto,id_cliente) VALUES (?,?,NOW(),?,?)');
                $stmt->execute([$cantidad,$total,$idProducto,$idCliente]);
                $stmt=$pdo->prepare('UPDATE PRODUCTO SET stock=stock-? WHERE id_producto=?');
                $stmt->execute([$cantidad,$idProducto]);
                $pdo->commit();
                $message = 'Compra de demostración registrada. Total: '.clp($total);
            } catch (Throwable $ex) {
                $pdo->rollBack(); throw $ex;
            }
        } else {throw new InvalidArgumentException('Acción desconocida.');}
    }
    $productos=$pdo->query('SELECT * FROM PRODUCTO ORDER BY id_producto')->fetchAll();
    $clientes=$pdo->query('SELECT * FROM CLIENTE ORDER BY id_cliente')->fetchAll();
    $compras=$pdo->query('SELECT * FROM COMPRA ORDER BY id_compra')->fetchAll();
    $unidades = filter_input(INPUT_GET, 'unidades', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 100]
    ]) ?: 1;
    $stmt = $pdo->prepare(
        "SELECT nombre, stock,
                CASE WHEN stock >= ? THEN 'Disponible'
                     ELSE 'Stock insuficiente' END AS estado,
                CASE WHEN stock < ? THEN ? - stock ELSE 0 END AS faltantes
         FROM PRODUCTO ORDER BY nombre"
    );
    $stmt->execute([$unidades, $unidades, $unidades]);
    $disponibilidad = $stmt->fetchAll();
    $resumen=$pdo->query('SELECT c.nombre,c.email,COUNT(co.id_compra) AS numero_compras,SUM(co.total) AS monto_acumulado FROM CLIENTE c INNER JOIN COMPRA co ON co.id_cliente=c.id_cliente GROUP BY c.id_cliente,c.nombre,c.email HAVING COUNT(co.id_compra)>2 ORDER BY numero_compras DESC,c.nombre')->fetchAll();
} catch (Throwable $ex) {
    if ($ex instanceof PDOException) {
        $error='Error de base de datos. Revisa MySQL, la importación y las credenciales (sin mostrar datos internos).';
    } else { $error=$ex->getMessage(); }
}
$productos=$productos ?? []; $clientes=$clientes ?? []; $compras=$compras ?? []; $resumen=$resumen ?? [];
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tienda · PHP y MySQL · IACC</title>
<link rel="stylesheet" href="styles.css">
</head>
<body>
<header>
<div class="wrap">
<span class="eyebrow">PROGRAMACIÓN WEB II · ACTIVIDAD PHP + MYSQL</span>
<h1>Gestión de compras — TIENDA</h1>
<p>Registro de productos, clientes y compras · Reportes SQL y disponibilidad</p>
</div>
</header>
<main class="wrap">
<?php if ($message): ?>
<div class="notice" role="status">
<?=e($message)?>
</div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert" role="alert">
<?=e($error)?>
</div>
<?php endif; ?>
<div class="cards">
<section class="panel">
<h2>1. Registrar producto</h2>
<form method="post" class="validated">
<input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
<input type="hidden" name="action" value="producto">
<label>Nombre<input name="nombre" required maxlength="100" placeholder="Ej.: Cámara web">
</label>
<label>Descripción<textarea name="descripcion" required maxlength="255" rows="2">
</textarea>
</label>
<div class="two">
<label>Precio (CLP)<input name="precio" type="number" min="1" step="0.01" required>
</label>
<label>Stock<input name="stock" type="number" min="0" max="100000" step="1" required>
</label>
</div>
<button>Guardar producto</button>
</form>
</section>
<section class="panel">
<h2>2. Registrar cliente</h2>
<form method="post" class="validated">
<input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
<input type="hidden" name="action" value="cliente">
<label>Nombre<input name="nombre" required maxlength="120" placeholder="Nombre del cliente">
</label>
<label>Correo electrónico<input name="email" type="email" required maxlength="190">
</label>
<label>Dirección<input name="direccion" required maxlength="220" placeholder="Ciudad y dirección">
</label>
<button>Guardar cliente</button>
</form>
</section>
<section class="panel">
<h2>3. Registrar compra</h2>
<form method="post" class="validated">
<input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
<input type="hidden" name="action" value="compra">
<label>Cliente<select name="id_cliente" required>
<option value="">Seleccionar cliente</option>
<?php foreach ($clientes as $c): ?>
<option value="<?=e($c['id_cliente'])?>">
<?=e($c['nombre'])?>
</option>
<?php endforeach; ?>
</select>
</label>
<label>Producto<select name="id_producto" required>
<option value="">Seleccionar producto</option>
<?php foreach ($productos as $p): ?>
<option value="<?=e($p['id_producto'])?>" <?=((int)$p['stock']===0?'disabled':'')?>>
<?=e($p['nombre'])?> · <?=clp($p['precio'])?> · stock <?=e($p['stock'])?>
</option>
<?php endforeach; ?>
</select>
</label>
<label>Cantidad<input name="cantidad" type="number" min="1" max="100" step="1" value="1" required>
</label>
<button>Registrar compra</button>
<p class="muted">Demostración sin pagos reales.</p>
</form>
</section>
</div>
<section class="panel">
<h2>Productos y disponibilidad (SELECT PRODUCTO)</h2>
<div class="scroll">
<table>
<thead>
<tr>
<th>ID</th>
<th>Nombre</th>
<th>Descripción</th>
<th>Precio</th>
<th>Stock</th>
<th>Disponibilidad</th>
</tr>
</thead>
<tbody>
<?php foreach ($productos as $p): ?>
<tr>
<td>
<?=e($p['id_producto'])?>
</td>
<td>
<?=e($p['nombre'])?>
</td>
<td>
<?=e($p['descripcion'])?>
</td>
<td>
<?=clp($p['precio'])?>
</td>
<td>
<?=e($p['stock'])?>
</td>
<td>
<?=((int)$p['stock']>0?'Disponible':'Agotado')?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</section>
<section class="panel">
<h2>Clientes (SELECT CLIENTE)</h2>
<div class="scroll">
<table>
<thead>
<tr>
<th>ID</th>
<th>Nombre</th>
<th>Email</th>
<th>Dirección</th>
</tr>
</thead>
<tbody>
<?php foreach ($clientes as $c): ?>
<tr>
<td>
<?=e($c['id_cliente'])?>
</td>
<td>
<?=e($c['nombre'])?>
</td>
<td>
<?=e($c['email'])?>
</td>
<td>
<?=e($c['direccion'])?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</section>
<section class="panel">
<h2>Historial de compras (SELECT COMPRA)</h2>
<div class="scroll">
<table>
<thead>
<tr>
<th>N.º</th>
<th>ID cliente</th>
<th>ID producto</th>
<th>Cantidad</th>
<th>Total</th>
<th>Fecha</th>
</tr>
</thead>
<tbody>
<?php foreach ($compras as $co): ?>
<tr>
<td>
<?=e($co['id_compra'])?>
</td>
<td>
<?=e($co['id_cliente'])?>
</td>
<td>
<?=e($co['id_producto'])?>
</td>
<td>
<?=e($co['cantidad'])?>
</td>
<td>
<?=clp($co['total'])?>
</td>
<td>
<?=e($co['fecha'])?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</section>
<section class="panel">
<h2>Disponibilidad por cantidad solicitada</h2>
<form method="get" class="validated">
<label>Unidades solicitadas
<input type="number" name="unidades" min="1" max="100"
       value="<?=e($unidades ?? 1)?>" required>
</label>
<button>Consultar disponibilidad</button>
</form>
<div class="scroll">
<table>
<thead>
<tr>
<th>Producto</th>
<th>Stock</th>
<th>Estado</th>
<th>Faltantes</th>
</tr>
</thead>
<tbody>
<?php foreach (($disponibilidad ?? []) as $fila): ?>
<tr>
<td>
<?=e($fila['nombre'])?>
</td>
<td>
<?=e($fila['stock'])?>
</td>
<td>
<?=e($fila['estado'])?>
</td>
<td>
<?=e($fila['faltantes'])?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</section>
<section class="panel">
<h2>Consulta avanzada: clientes con más de dos compras</h2>
<p class="muted">JOIN + GROUP BY + HAVING COUNT(*) &gt; 2</p>
<div class="scroll">
<table>
<thead>
<tr>
<th>Cliente</th>
<th>Correo</th>
<th>N.º de compras</th>
<th>Total acumulado</th>
</tr>
</thead>
<tbody>
<?php foreach ($resumen as $r): ?>
<tr>
<td>
<?=e($r['nombre'])?>
</td>
<td>
<?=e($r['email'])?>
</td>
<td>
<?=e($r['numero_compras'])?>
</td>
<td>
<?=clp($r['monto_acumulado'])?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</section>
</main>
<script src="validaciones.js">
</script>
</body>
</html>
