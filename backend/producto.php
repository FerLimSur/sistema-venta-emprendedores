<?php
header("Content-Type: application/json; charset=UTF-8");
include 'db.php';
include 'validaciones.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    case 'get_productos':
        getProductos();
        break;
    case 'get_producto':
        if (isset($_GET['id'])) {
            getProducto($_GET['id']);
        }
        break;
    case 'create_producto':
        createProducto();
        break;
    case 'update_producto':
        updateProducto();
        break;
    case 'delete_producto':
        if (isset($_GET['id'])) {
            deleteProducto($_GET['id']);
        }
        break;
    default:
        echo json_encode(["message" => "Acción no válida."]);
        break;
}

function getProductos() {
    global $conn;
    $sql = "SELECT p.*, e.nombre as emprendedor_nombre FROM productos p LEFT JOIN emprendedores e ON p.emprendedor_id = e.id ORDER BY p.fecha_creacion DESC";
    $result = $conn->query($sql);
    $productos = [];
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $productos[] = $row;
        }
    }
    echo json_encode($productos);
}

function getProducto($id) {
    global $conn;
    $id = intval($id);
    $stmt = $conn->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $producto = $result->fetch_assoc();
    echo json_encode($producto);
    $stmt->close();
}

function createProducto() {
    global $conn;
    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['nombre']) || !isset($data['precio']) || !isset($data['stock']) || !isset($data['emprendedor_id'])) {
        echo json_encode(["message" => "Datos incompletos."]);
        return;
    }

    $nombre = sanitizar_input($data['nombre']);
    $descripcion = isset($data['descripcion']) ? sanitizar_input($data['descripcion']) : '';
    $precio = floatval($data['precio']);
    $stock = intval($data['stock']);
    $emprendedor_id = intval($data['emprendedor_id']);

    if (!validar_texto($nombre) || !validar_numero($precio, 0) || !validar_numero($stock, 0) || !validar_numero($emprendedor_id, 1)) {
        echo json_encode(["message" => "Datos inválidos."]);
        return;
    }

    $stmt = $conn->prepare("INSERT INTO productos (nombre, descripcion, precio, stock, emprendedor_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssidi", $nombre, $descripcion, $precio, $stock, $emprendedor_id);

    if ($stmt->execute()) {
        echo json_encode(["message" => "Producto creado exitosamente."]);
    } else {
        echo json_encode(["message" => "Error al crear el producto."]);
    }
    $stmt->close();
}

function updateProducto() {
    global $conn;
    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['id']) || !isset($data['nombre']) || !isset($data['precio']) || !isset($data['stock']) || !isset($data['emprendedor_id'])) {
        echo json_encode(["message" => "Datos incompletos."]);
        return;
    }

    $id = intval($data['id']);
    $nombre = sanitizar_input($data['nombre']);
    $descripcion = isset($data['descripcion']) ? sanitizar_input($data['descripcion']) : '';
    $precio = floatval($data['precio']);
    $stock = intval($data['stock']);
    $emprendedor_id = intval($data['emprendedor_id']);

    if (!validar_numero($id, 1) || !validar_texto($nombre) || !validar_numero($precio, 0) || !validar_numero($stock, 0) || !validar_numero($emprendedor_id, 1)) {
        echo json_encode(["message" => "Datos inválidos."]);
        return;
    }

    $stmt = $conn->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, stock = ?, emprendedor_id = ? WHERE id = ?");
    $stmt->bind_param("ssidii", $nombre, $descripcion, $precio, $stock, $emprendedor_id, $id);

    if ($stmt->execute()) {
        echo json_encode(["message" => "Producto actualizado exitosamente."]);
    } else {
        echo json_encode(["message" => "Error al actualizar el producto."]);
    }
    $stmt->close();
}

function deleteProducto($id) {
    global $conn;
    $id = intval($id);

    if (!validar_numero($id, 1)) {
        echo json_encode(["message" => "ID inválido."]);
        return;
    }

    $stmt = $conn->prepare("DELETE FROM productos WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo json_encode(["message" => "Producto eliminado exitosamente."]);
    } else {
        echo json_encode(["message" => "Error al eliminar el producto."]);
    }
    $stmt->close();
}

$conn->close();
?>
