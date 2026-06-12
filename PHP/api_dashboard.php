<?php
// ── API Dashboard (KPIs y gráficos) ──────────────────────────────
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/permisos.php';
requireAuth();

// ── KPIs del mes actual ───────────────────────────────────────────
$mesInicio = date('Y-m-01');
$mesFin    = date('Y-m-t');

$ventasMes = $pdo->prepare("
    SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS ordenes
    FROM   ventas
    WHERE  estado = 'Completado'
      AND  DATE(created_at) BETWEEN ? AND ?
");
$ventasMes->execute([$mesInicio, $mesFin]);
$kpiVentas = $ventasMes->fetch();

$totalProductos = $pdo->query("SELECT COUNT(*) FROM productos WHERE activo=1")->fetchColumn();
$totalClientes  = $pdo->query("SELECT COUNT(*) FROM clientes  WHERE estado='Activo'")->fetchColumn();

// ── Ventas mensuales (últimos 6 meses) ────────────────────────────
$meses = $pdo->query("
    SELECT DATE_FORMAT(created_at,'%b %Y') AS mes,
           COALESCE(SUM(total),0)           AS total,
           COUNT(*)                          AS ordenes
    FROM   ventas
    WHERE  estado = 'Completado'
      AND  created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP  BY DATE_FORMAT(created_at,'%Y-%m'), DATE_FORMAT(created_at,'%b %Y')
    ORDER  BY MIN(created_at)
")->fetchAll();

// ── Ventas por categoría ──────────────────────────────────────────
$porCategoria = $pdo->query("
    SELECT cat.nombre,
           COALESCE(SUM(dv.subtotal),0) AS total
    FROM   detalle_ventas dv
    JOIN   productos  p   ON dv.id_producto  = p.id
    JOIN   categorias cat ON p.id_categoria  = cat.id
    JOIN   ventas     v   ON dv.id_venta     = v.id
    WHERE  v.estado = 'Completado'
    GROUP  BY cat.nombre
    ORDER  BY total DESC
")->fetchAll();

// ── Top 5 productos más vendidos ──────────────────────────────────
$topProductos = $pdo->query("
    SELECT p.nombre, SUM(dv.cantidad) AS qty
    FROM   detalle_ventas dv
    JOIN   productos p ON dv.id_producto = p.id
    JOIN   ventas    v ON dv.id_venta    = v.id
    WHERE  v.estado = 'Completado'
    GROUP  BY p.id, p.nombre
    ORDER  BY qty DESC
    LIMIT  5
")->fetchAll();

// ── Últimas ventas ────────────────────────────────────────────────
$ultimasVentas = $pdo->query("
    SELECT v.codigo, c.nombre AS cliente, v.total, v.metodo_pago, v.estado,
           DATE_FORMAT(v.created_at,'%d/%m/%Y %H:%i') AS fecha
    FROM   ventas v
    LEFT JOIN clientes c ON v.id_cliente = c.id
    ORDER  BY v.id DESC
    LIMIT  5
")->fetchAll();

// ── Alertas de stock ──────────────────────────────────────────────
$stockAlertas = $pdo->query("
    SELECT p.id, p.nombre, p.stock, p.stock_minimo,
           cat.nombre AS categoria,
           CASE WHEN p.stock = 0 THEN 'agotado'
                WHEN p.stock <= p.stock_minimo THEN 'bajo'
                ELSE 'ok' END AS alerta
    FROM   productos p
    LEFT JOIN categorias cat ON p.id_categoria = cat.id
    WHERE  p.activo = 1 AND p.stock <= p.stock_minimo
    ORDER  BY p.stock ASC
    LIMIT  10
")->fetchAll();

echo json_encode([
    'ventas_mes'    => round((float)$kpiVentas['total'], 2),
    'ordenes_mes'   => (int)$kpiVentas['ordenes'],
    'total_productos'=> (int)$totalProductos,
    'total_clientes' => (int)$totalClientes,
    'meses'          => $meses,
    'categorias'     => $porCategoria,
    'top_productos'  => $topProductos,
    'ultimas_ventas' => $ultimasVentas,
    'stock_alertas'  => $stockAlertas,
]);
