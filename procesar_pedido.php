<?php
// Versión mejorada tras revisión de Pull Request (procesar_pedido.php)
function registrarPedido($conexion, $idCliente, $productos, $total) {
    if (empty($productos) || $total <= 0) {
        return ["estado" => false, "mensaje" => "El carrito no contiene productos válidos."];
    }

    try {
        $conexion->beginTransaction();

        // 1. Insertar encabezado del pedido
        $sql = "INSERT INTO PEDIDO (id_cliente, total, fecha, estado) VALUES (:cliente, :total, NOW(), 'Pendiente')";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':cliente' => $idCliente, ':total' => $total]);
        $idPedido = $conexion->lastInsertId();

        // 2. Validar stock, descontar inventario y registrar detalle por producto
        $stmtStock = $conexion->prepare("UPDATE PRODUCTO SET stock = stock - :cant WHERE id_producto = :id AND stock >= :cant");
        $stmtDetalle = $conexion->prepare("INSERT INTO DETALLE_PEDIDO (id_pedido, id_producto, cantidad, precio_unitario) VALUES (:pedido, :producto, :cant, :precio)");

        foreach ($productos as $item) {
            $stmtStock->execute([
                ':cant' => $item['cantidad'],
                ':id'   => $item['id_producto']
            ]);

            if ($stmtStock->rowCount() === 0) {
                throw new Exception("Stock insuficiente para el producto ID " . $item['id_producto']);
            }

            $stmtDetalle->execute([
                ':pedido'   => $idPedido,
                ':producto' => $item['id_producto'],
                ':cant'     => $item['cantidad'],
                ':precio'   => $item['precio']
            ]);
        }

        $conexion->commit();
        return ["estado" => true, "id_pedido" => $idPedido];
    } catch (Exception $e) {
        $conexion->rollBack();
        return ["estado" => false, "mensaje" => "Error al procesar el pedido: " . $e->getMessage()];
    }
}
?>
