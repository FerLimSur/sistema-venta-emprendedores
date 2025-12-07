<?php
header("Content-Type: application/json; charset=UTF-8");
include 'db.php';
include 'validaciones.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    case 'get_emprendedores':
        getEmprendedores();
        break;
    case 'get_emprendedor':
        if (isset($_GET['id'])) {
            getEmprendedor($_GET['id']);
        }
        break;
    case 'create_emprendedor':
        createEmprendedor();
        break;
    case 'update_emprendedor':
        updateEmprendedor();
        break;
    case 'delete_emprendedor':
        if (isset($_GET['id'])) {
            deleteEmprendedor($_GET['id']);
        }
        break;
    default:
        echo json_encode(["message" => "Acción no válida."]);
        break;
}

function getEmprendedores() {
    global $conn;
    $sql = "SELECT * FROM emprendedores ORDER BY nombre ASC";
    $result = $conn->query($sql);
    $emprendedores = [];
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $emprendedores[] = $row;
        }
    }
    echo json_encode($emprendedores);
}

function getEmprendedor($id) {
    global $conn;
    $id = intval($id);
    $stmt = $conn->prepare("SELECT * FROM emprendedores WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $emprendedor = $result->fetch_assoc();
    echo json_encode($emprendedor);
    $stmt->close();
}

function createEmprendedor() {
    global $conn;
    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['nombre']) || !isset($data['apellido']) || !isset($data['rubro'])) {
        echo json_encode(["message" => "Datos incompletos."]);
        return;
    }

    $nombre = sanitizar_input($data['nombre']);
    $apellido = sanitizar_input($data['apellido']);
    $rubro = sanitizar_input($data['rubro']);
    $telefono = isset($data['telefono']) ? sanitizar_input($data['telefono']) : '';

    if (!validar_texto($nombre) || !validar_texto($apellido) || !validar_texto($rubro)) {
        echo json_encode(["message" => "Datos inválidos."]);
        return;
    }

    $stmt = $conn->prepare("INSERT INTO emprendedores (nombre, apellido, rubro, telefono) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $nombre, $apellido, $rubro, $telefono);

    if ($stmt->execute()) {
        echo json_encode(["message" => "Emprendedor creado exitosamente."]);
    } else {
        echo json_encode(["message" => "Error al crear el emprendedor."]);
    }
    $stmt->close();
}

function updateEmprendedor() {
    global $conn;
    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['id']) || !isset($data['nombre']) || !isset($data['apellido']) || !isset($data['rubro'])) {
        echo json_encode(["message" => "Datos incompletos."]);
        return;
    }

    $id = intval($data['id']);
    $nombre = sanitizar_input($data['nombre']);
    $apellido = sanitizar_input($data['apellido']);
    $rubro = sanitizar_input($data['rubro']);
    $telefono = isset($data['telefono']) ? sanitizar_input($data['telefono']) : '';

    if (!validar_numero($id, 1) || !validar_texto($nombre) || !validar_texto($apellido) || !validar_texto($rubro)) {
        echo json_encode(["message" => "Datos inválidos."]);
        return;
    }

    $stmt = $conn->prepare("UPDATE emprendedores SET nombre = ?, apellido = ?, rubro = ?, telefono = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $nombre, $apellido, $rubro, $telefono, $id);

    if ($stmt->execute()) {
        echo json_encode(["message" => "Emprendedor actualizado exitosamente."]);
    } else {
        echo json_encode(["message" => "Error al actualizar el emprendedor."]);
    }
    $stmt->close();
}

function deleteEmprendedor($id) {
    global $conn;
    $id = intval($id);

    if (!validar_numero($id, 1)) {
        echo json_encode(["message" => "ID inválido."]);
        return;
    }

    $stmt = $conn->prepare("DELETE FROM emprendedores WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo json_encode(["message" => "Emprendedor eliminado exitosamente."]);
    } else {
        echo json_encode(["message" => "Error al eliminar el emprendedor."]);
    }
    $stmt->close();
}

$conn->close();
?>
