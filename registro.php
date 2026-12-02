<?php

header("Content-Type: application/json");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    include("conexion.php");

    $data = json_decode(file_get_contents("php://input"), true);

    if (!$data) {
        throw new Exception("No se recibieron los datos.");
    }

    $nombre = $data['nombre'];
    $email = $data['email'];
    $contraseña = $data['contraseña'];
    $fecha_nac = $data['fecha_nac'];
    $pais = $data['pais'];
    $nivel = (int)$data['nivel'];

    $fecha_registro = date("Y-m-d");

    // Iniciar transacción
    $conn->begin_transaction();

    // Insertar usuario
    $sql = "INSERT INTO usuario
    (nombre, email, `contraseña`, fecha_registro, fecha_nac, pais, nivel)
    VALUES (?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ssssssi",
        $nombre,
        $email,
        $contraseña,
        $fecha_registro,
        $fecha_nac,
        $pais,
        $nivel
    );

    $stmt->execute();

    // Obtener ID del usuario recién creado
    $id_usuario = $conn->insert_id;

    // Crear progreso inicial
    $sql_progreso = "INSERT INTO progreso
    (porcentaje, experiencia, racha, Fecha_registro, id_usuario, id_curso)
    VALUES (0, 0, 0, ?, ?, 1)";

    $stmt_progreso = $conn->prepare($sql_progreso);

    $stmt_progreso->bind_param(
        "si",
        $fecha_registro,
        $id_usuario
    );

    $stmt_progreso->execute();

    // Confirmar ambas inserciones
    $conn->commit();

    echo json_encode([
        "estado" => true,
        "mensaje" => "Usuario registrado correctamente"
    ]);

    $stmt->close();
    $stmt_progreso->close();
    $conn->close();

} catch (Throwable $e) {

    if (isset($conn) && $conn->connect_error === null) {
        $conn->rollback();
    }

    echo json_encode([
        "estado" => false,
        "mensaje" => "Error: " . $e->getMessage()
    ]);

}

?>