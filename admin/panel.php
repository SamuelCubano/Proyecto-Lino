<?php
// Incluir la conexión y empezar la sesión
require_once '../conexion.php';
session_start();

// ----------------------------------------------------
// 1. VERIFICACIÓN DE SEGURIDAD Y REDIRECCIÓN
// ----------------------------------------------------

// Si no hay sesión iniciada o el rol no es 'admin', redirigir al login
if (!isset($_SESSION['user_id']) || $_SESSION['rol'] !== 'admin') {
    header('Location: ../auth.php');
    exit();
}

$db = Conexion::obtener_conexion();
$mensaje = ''; // Para mostrar notificaciones

// ----------------------------------------------------
// 2. LÓGICA DE ACTUALIZACIÓN DE ESTADO Y ENVÍO DE CORREO
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'actualizar_estado') {
    $solicitud_id = $_POST['solicitud_id'] ?? null;
    $nuevo_estado = $_POST['nuevo_estado'] ?? null;

    if ($solicitud_id && $nuevo_estado) {
        $estados_permitidos = ['procesado', 'pendiente', 'rechazado', 'borrador'];
        
        if (in_array($nuevo_estado, $estados_permitidos)) {
            try {
                // 1. OBTENER EL CORREO DEL USUARIO Y EL TÍTULO DE LA SOLICITUD
                $stmt_fetch_user = $db->prepare("
                    SELECT u.email, s.titulo 
                    FROM solicitudes s
                    JOIN usuarios u ON s.user_id = u.id
                    WHERE s.id = ?
                ");
                $stmt_fetch_user->execute([$solicitud_id]);
                $datos_usuario = $stmt_fetch_user->fetch();

                if (!$datos_usuario) {
                    $mensaje = "<p class='error'>Error: Solicitud no encontrada o sin usuario asociado.</p>";
                } else {
                    $email_destino = $datos_usuario['email'];
                    $titulo_solicitud = $datos_usuario['titulo'];

                    // 2. ACTUALIZAR EL ESTADO EN LA BASE DE DATOS
                    $stmt_update = $db->prepare("UPDATE solicitudes SET estado = ? WHERE id = ?");
                    $stmt_update->execute([$nuevo_estado, $solicitud_id]);

                    // 3. PREPARAR Y ENVIAR EL CORREO
                    $asunto = "Actualización de estado: Solicitud No. {$solicitud_id}";
                    
                    $cuerpo_correo = "Hola,\n\n";
                    $cuerpo_correo .= "Le informamos que el estado de su solicitud:\n";
                    $cuerpo_correo .= "Título: '{$titulo_solicitud}' (ID: {$solicitud_id}) \n\n";
                    $cuerpo_correo .= "Ha sido actualizado por el administrador.\n";
                    $cuerpo_correo .= "======================================\n";
                    $cuerpo_correo .= "NUEVO ESTADO: " . strtoupper($nuevo_estado) . "\n";
                    $cuerpo_correo .= "======================================\n\n";
                    $cuerpo_correo .= "Puede revisar los detalles completos en su panel de ciudadano.\n\n";
                    $cuerpo_correo .= "Atentamente,\nEl Equipo Regulador Gubernamental.";

                    // Headers necesarios para un email HTML o plano
                    $headers = "From: notificaciones@gobierno.cl\r\n";
                    $headers .= "Reply-To: no-reply@gobierno.cl\r\n";
                    $headers .= "X-Mailer: PHP/" . phpversion();

                    // Llamada a la función de envío de correo
                    if (@mail($email_destino, $asunto, $cuerpo_correo, $headers)) {
                        $mensaje = "<p class='success'>Estado actualizado a **{$nuevo_estado}** y correo enviado a {$email_destino}.</p>";
                    } else {
                        // El estado se actualizó, pero el correo falló (común en entornos de desarrollo sin SMTP)
                        $mensaje = "<p class='success'>Estado actualizado a **{$nuevo_estado}**, pero falló el envío del correo de notificación.</p>";
                    }
                }

            } catch (PDOException $e) {
                $mensaje = "<p class='error'>Error en la base de datos al actualizar: " . $e->getMessage() . "</p>";
            }
        } else {
             $mensaje = "<p class='error'>Estado no válido.</p>";
        }
    } else {
        $mensaje = "<p class='error'>Datos de actualización incompletos.</p>";
    }
}

// ----------------------------------------------------
// 3. OBTENER TODAS LAS SOLICITUDES
// ----------------------------------------------------
try {
    // Consulta JOIN para obtener la solicitud y el nombre del usuario
    $stmt = $db->query("
        SELECT 
            s.*, 
            u.nombre AS nombre_usuario,
            u.email AS email_usuario
        FROM solicitudes s
        JOIN usuarios u ON s.user_id = u.id
        ORDER BY s.fecha_creacion DESC
    ");
    $solicitudes = $stmt->fetchAll();
} catch (PDOException $e) {
    $solicitudes = [];
    $mensaje = "<p class='error'>Error al cargar las solicitudes: " . $e->getMessage() . "</p>";
}

// Estados disponibles para el selector
$estados_select = ['pendiente', 'procesado', 'rechazado', 'borrador'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Administración</title>
    <style>
        /* --- CSS Básico para el Panel de Administración --- */
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f0f2f5; margin: 0; padding: 20px; color: #333; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; background-color: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); }
        .header h1 { color: #004a8f; margin: 0; }
        .logout a { text-decoration: none; color: white; background-color: #dc3545; padding: 8px 15px; border-radius: 4px; transition: background-color 0.3s; }
        .logout a:hover { background-color: #c82333; }

        .container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); }
        
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #007bff; color: white; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        
        .estado-select { padding: 5px; border-radius: 3px; border: 1px solid #ccc; }
        .btn-guardar { background-color: #28a745; color: white; border: none; padding: 6px 10px; border-radius: 3px; cursor: pointer; transition: background-color 0.3s; }
        .btn-guardar:hover { background-color: #1e7e34; }

        .estado-pendiente { background-color: #ffc107; color: #333; padding: 4px 8px; border-radius: 3px; font-weight: bold; }
        .estado-procesado { background-color: #28a745; color: white; padding: 4px 8px; border-radius: 3px; font-weight: bold; }
        .estado-rechazado { background-color: #dc3545; color: white; padding: 4px 8px; border-radius: 3px; font-weight: bold; }
        .estado-borrador { background-color: #6c757d; color: white; padding: 4px 8px; border-radius: 3px; font-weight: bold; }

        .error { color: #dc3545; background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 4px; margin-bottom: 20px; text-align: center; }
        .success { color: #155724; background-color: #d4edda; border: 1px solid #c3e6cb; padding: 10px; border-radius: 4px; margin-bottom: 20px; text-align: center; }
    </style>
</head>
<body>

<div class="header">
    <h1>Panel de Administración (Procesos Regulatorios)</h1>
    <div class="logout">
        <a href="../logout.php">Cerrar Sesión</a>
    </div>
</div>

<div class="container">
    <h2>Gestión de Solicitudes de Construcción</h2>
    
    <?php echo $mensaje; // Muestra el mensaje de actualización ?>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Título</th>
                <th>Ciudadano (Email)</th>
                <th>Fecha Envío</th>
                <th>Estado Actual</th>
                <th>Acción (Cambiar Estado)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($solicitudes) > 0): ?>
                <?php foreach ($solicitudes as $solicitud): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($solicitud['id']); ?></td>
                        <td><?php echo htmlspecialchars($solicitud['titulo']); ?></td>
                        <td>
                            <?php echo htmlspecialchars($solicitud['nombre_usuario']); ?> 
                            <br>(<?php echo htmlspecialchars($solicitud['email_usuario']); ?>)
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_creacion'])); ?></td>
                        <td>
                            <span class="estado-<?php echo htmlspecialchars($solicitud['estado']); ?>">
                                <?php echo strtoupper(htmlspecialchars($solicitud['estado'])); ?>
                            </span>
                        </td>
                        <td>
                            <form action="panel.php" method="POST">
                                <input type="hidden" name="accion" value="actualizar_estado">
                                <input type="hidden" name="solicitud_id" value="<?php echo htmlspecialchars($solicitud['id']); ?>">
                                
                                <select name="nuevo_estado" class="estado-select">
                                    <?php foreach ($estados_select as $estado): ?>
                                        <option 
                                            value="<?php echo $estado; ?>"
                                            <?php echo ($solicitud['estado'] === $estado ? 'selected' : ''); ?>
                                        >
                                            <?php echo ucfirst($estado); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                
                                <button type="submit" class="btn-guardar">Guardar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center;">No hay solicitudes de construcción registradas.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>