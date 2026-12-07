<?php
// Fragmento implementado en la rama feature/gestion-pedidos (procesar_pedido.php)
function registrarPedido($conexion, $idCliente, $productos, $total) {
    if (empty($productos) || $total <= 0) {
        return ["estado" => false, "mensaje" => "El carrito no contiene productos válidos."];
    }

    try {
        $conexion->beginTransaction();
        $sql = "INSERT INTO PEDIDO (id_cliente, total, fecha, estado) VALUES (:cliente, :total, NOW(), 'Pendiente')";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':cliente' => $idCliente, ':total' => $total]);
        $idPedido = $conexion->lastInsertId();

        $conexion->commit();
        return ["estado" => true, "id_pedido" => $idPedido];
    } catch (Exception $e) {
        $conexion->rollBack();
        return ["estado" => false, "mensaje" => "Error al procesar el pedido: " . $e->getMessage()];
    }
}
?>
