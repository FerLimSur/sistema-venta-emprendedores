<?php
header("Content-Type: application/json; charset=UTF-8");
include 'db.php';
include 'validaciones.php';

// Asegurarse de que la sesión esté iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    case 'register':
        register();
        break;
    case 'login':
        login();
        break;
    case 'logout':
        logout();
        break;
    case 'status':
        getStatus();
        break;
    default:
        echo json_encode(['status' => 'error', 'message' => 'Acción no válida.']);
        break;
}

function register() {
    global $conn;
    $data = json_decode(file_get_contents("php://input"), true);

    // Validar datos de entrada
    if (!isset($data['nombre_usuario'], $data['contrasena'], $data['nombre'], $data['apellido'], $data['rubro'], $data['telefono'])) {
        echo json_encode(['status' => 'error', 'message' => 'Todos los campos son obligatorios.']);
        return;
    }

    // Sanitizar y validar
    $nombre_usuario = sanitizar_input($data['nombre_usuario']);
    $contrasena = $data['contrasena']; // La contraseña se hashea, no se sanitiza como texto.
    $nombre = sanitizar_input($data['nombre']);
    $apellido = sanitizar_input($data['apellido']);
    $rubro = sanitizar_input($data['rubro']);
    $telefono = sanitizar_input($data['telefono']);
    $email = isset($data['email']) ? sanitizar_input($data['email']) : null;

    if (empty($nombre_usuario) || empty($contrasena) || !validar_texto($nombre) || !validar_texto($apellido) || !validar_texto($rubro)) {
        echo json_encode(['status' => 'error', 'message' => 'Datos de registro inválidos.']);
        return;
    }

    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
         echo json_encode(['status' => 'error', 'message' => 'El formato del email no es válido.']);
        return;
    }

    // Verificar si el usuario ya existe
    $stmt = $conn->prepare("SELECT id FROM usuarios WHERE nombre_usuario = ?");
    $stmt->bind_param("s", $nombre_usuario);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'El nombre de usuario ya está en uso.']);
        $stmt->close();
        return;
    }
    $stmt->close();

    // Hashear la contraseña
    $contrasena_hash = password_hash($contrasena, PASSWORD_DEFAULT);

    // Iniciar transacción
    $conn->begin_transaction();

    try {
        // Crear el usuario
        $stmt_user = $conn->prepare("INSERT INTO usuarios (nombre_usuario, contrasena) VALUES (?, ?)");
        $stmt_user->bind_param("ss", $nombre_usuario, $contrasena_hash);
        $stmt_user->execute();
        $usuario_id = $conn->insert_id;
        $stmt_user->close();

        // Crear el emprendedor asociado
        $stmt_emp = $conn->prepare("INSERT INTO emprendedores (usuario_id, nombre, apellido, rubro, telefono, email) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt_emp->bind_param("isssss", $usuario_id, $nombre, $apellido, $rubro, $telefono, $email);
        $stmt_emp->execute();
        $stmt_emp->close();

        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'Registro completado exitosamente.']);

    } catch (mysqli_sql_exception $exception) {
        $conn->rollback();
        echo json_encode(['status' => 'error', 'message' => 'Error en el registro: ' . $exception->getMessage()]);
    }
}

function login() {
    global $conn;
    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['nombre_usuario'], $data['contrasena'])) {
        echo json_encode(['status' => 'error', 'message' => 'Usuario y contraseña son requeridos.']);
        return;
    }

    $nombre_usuario = sanitizar_input($data['nombre_usuario']);

    $stmt = $conn->prepare("SELECT u.id, u.nombre_usuario, u.contrasena, e.id as emprendedor_id FROM usuarios u LEFT JOIN emprendedores e ON u.id = e.usuario_id WHERE u.nombre_usuario = ?");
    $stmt->bind_param("s", $nombre_usuario);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (password_verify($data['contrasena'], $user['contrasena'])) {
            $_SESSION['usuario_id'] = $user['id'];
            $_SESSION['nombre_usuario'] = $user['nombre_usuario'];
            $_SESSION['emprendedor_id'] = $user['emprendedor_id'];
            echo json_encode(['status' => 'success', 'message' => 'Inicio de sesión exitoso.', 'user' => ['nombre_usuario' => $user['nombre_usuario']]]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Contraseña incorrecta.']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Usuario no encontrado.']);
    }
    $stmt->close();
}

function logout() {
    session_destroy();
    echo json_encode(['status' => 'success', 'message' => 'Sesión cerrada exitosamente.']);
}

function getStatus() {
    if (isset($_SESSION['usuario_id'])) {
        echo json_encode([
            'status' => 'success',
            'loggedIn' => true,
            'user' => [
                'nombre_usuario' => $_SESSION['nombre_usuario'],
                'emprendedor_id' => $_SESSION['emprendedor_id']
            ]
        ]);
    } else {
        echo json_encode(['status' => 'success', 'loggedIn' => false]);
    }
}

$conn->close();
?>