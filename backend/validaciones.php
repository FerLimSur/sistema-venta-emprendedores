<?php
function sanitizar_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function validar_texto($texto) {
    return !empty($texto) && is_string($texto);
}

function validar_numero($numero, $min = null) {
    if (!is_numeric($numero)) {
        return false;
    }
    if ($min !== null && $numero < $min) {
        return false;
    }
    return true;
}
?>
