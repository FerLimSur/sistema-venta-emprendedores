<?php
header("Content-Type: application/json; charset=UTF-8");
include 'db.php';
include 'validaciones.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

$protected_actions = ['create_producto', 'update_producto', 'delete_producto'];
if (in_array($action, $protected_actions) && !isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Acceso no autorizado.']);
    exit();
}

switch ($action) {
    case 'get_productos':
        getProductos();
        break;
    case 'create_producto':
        createProducto();
        break;
    case 'update_producto':
        updateProducto();
        break;
    case 'delete_producto':
        deleteProducto();
        break;
    default:
        echo json_encode(['status' => 'error', 'message' => 'Acción no válida.']);
        break;
}

function getProductos() {
    global $conn;
    $sql = "SELECT p.*, e.nombre as emprendedor_nombre, e.apellido as emprendedor_apellido, e.telefono, e.email
            FROM productos p
            JOIN emprendedores e ON p.emprendedor_id = e.id
            ORDER BY p.fecha_creacion DESC";
    $result = $conn->query($sql);
    $productos = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $row['imagen_url'] = '../uploads/' . ($row['imagen'] ? $row['imagen'] : 'default.jpg');
            $productos[] = $row;
        }
    }
    echo json_encode(['status' => 'success', 'productos' => $productos]);
}

function handle_image_upload($file) {
    if (isset($file) && $file['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $allowed_types = ['image/jpeg', 'image/png'];
        $max_size = 2 * 1024 * 1024; // 2MB

        if (!in_array($file['type'], $allowed_types)) {
            return ['error' => 'Tipo de archivo no permitido. Solo JPG y PNG.'];
        }
        if ($file['size'] > $max_size) {
            return ['error' => 'El archivo es demasiado grande. Máximo 2MB.'];
        }

        $filename = uniqid() . '-' . basename($file['name']);
        if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
            return ['filename' => $filename];
        } else {
            return ['error' => 'Error al mover el archivo subido.'];
        }
    }
    return ['filename' => null]; // No se subió nueva imagen
}

function createProducto() {
    global $conn;
    $emprendedor_id = $_SESSION['emprendedor_id'];

    // Validar datos de POST
    $nombre = sanitizar_input($_POST['nombre']);
    $descripcion = sanitizar_input($_POST['descripcion']);
    $precio = floatval($_POST['precio']);
    $stock = intval($_POST['stock']);

    if (!validar_texto($nombre) || !validar_numero($precio, 0) || !validar_numero($stock, 0)) {
        echo json_encode(['status' => 'error', 'message' => 'Datos de producto inválidos.']);
        return;
    }

    $upload_result = handle_image_upload($_FILES['imagen'] ?? null);
    if (isset($upload_result['error'])) {
        echo json_encode(['status' => 'error', 'message' => $upload_result['error']]);
        return;
    }
    $imagen_nombre = $upload_result['filename'] ?? 'default.jpg';

    $stmt = $conn->prepare("INSERT INTO productos (nombre, descripcion, precio, stock, imagen, emprendedor_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssdisi", $nombre, $descripcion, $precio, $stock, $imagen_nombre, $emprendedor_id);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Producto creado exitosamente.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al crear el producto.']);
    }
    $stmt->close();
}

function updateProducto() {
    global $conn;
    $id = intval($_POST['id']);
    $emprendedor_id = $_SESSION['emprendedor_id'];

    // Verificar propiedad
    $stmt_check = $conn->prepare("SELECT imagen FROM productos WHERE id = ? AND emprendedor_id = ?");
    $stmt_check->bind_param("ii", $id, $emprendedor_id);
    $stmt_check->execute();
    $result = $stmt_check->get_result();
    if (!($producto = $result->fetch_assoc())) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'No tienes permiso para editar este producto o no existe.']);
        return;
    }
    $imagen_actual = $producto['imagen'];
    $stmt_check->close();

    $nombre = sanitizar_input($_POST['nombre']);
    $descripcion = sanitizar_input($_POST['descripcion']);
    $precio = floatval($_POST['precio']);
    $stock = intval($_POST['stock']);

    $upload_result = handle_image_upload($_FILES['imagen'] ?? null);
     if (isset($upload_result['error'])) {
        echo json_encode(['status' => 'error', 'message' => $upload_result['error']]);
        return;
    }

    $imagen_nombre = $upload_result['filename'];
    if ($imagen_nombre) {
        // Borrar la imagen anterior si no es la default
        if ($imagen_actual && $imagen_actual !== 'default.jpg' && file_exists(__DIR__ . '/../uploads/' . $imagen_actual)) {
            unlink(__DIR__ . '/../uploads/' . $imagen_actual);
        }
    } else {
        $imagen_nombre = $imagen_actual; // Mantener la imagen actual si no se sube una nueva
    }

    $stmt = $conn->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, stock = ?, imagen = ? WHERE id = ?");
    $stmt->bind_param("ssdisi", $nombre, $descripcion, $precio, $stock, $imagen_nombre, $id);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Producto actualizado exitosamente.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al actualizar el producto.']);
    }
    $stmt->close();
}

function deleteProducto() {
    global $conn;
    $id = intval($_POST['id']);
    $emprendedor_id = $_SESSION['emprendedor_id'];

    $stmt_check = $conn->prepare("SELECT imagen FROM productos WHERE id = ? AND emprendedor_id = ?");
    $stmt_check->bind_param("ii", $id, $emprendedor_id);
    $stmt_check->execute();
    $result = $stmt_check->get_result();
    if (!($producto = $result->fetch_assoc())) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'No tienes permiso para eliminar este producto o no existe.']);
        return;
    }
    $imagen_a_borrar = $producto['imagen'];
    $stmt_check->close();

    $stmt = $conn->prepare("DELETE FROM productos WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        if ($imagen_a_borrar && $imagen_a_borrar !== 'default.jpg' && file_exists(__DIR__ . '/../uploads/' . $imagen_a_borrar)) {
            unlink(__DIR__ . '/../uploads/' . $imagen_a_borrar);
        }
        echo json_encode(['status' => 'success', 'message' => 'Producto eliminado exitosamente.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al eliminar el producto.']);
    }
    $stmt->close();
}
?>
