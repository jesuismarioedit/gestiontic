<?php
// index.php - Panel Principal
session_start();
require 'config.php';

// Evitar caché del navegador
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// --- LOGOUT ---
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

$error = "";

// --- LOGIN ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Consultar usuario activo
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? AND activo = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        // Crear variables de sesión
        $_SESSION['user_id'] = $user['id_usuario'];
        $_SESSION['user_nombre'] = $user['nombre'];
        $_SESSION['user_rol'] = 'Super Admin'; // Rol forzado a Admin
        
        header("Location: index.php"); 
        exit;
    } else { 
        $error = "Credenciales incorrectas o usuario desactivado."; 
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión TIC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #e9ecef; font-family: 'Segoe UI', sans-serif; }
        
        .btn-custom {
            border-radius: 12px;
            padding: 20px;
            font-weight: bold;
            border-width: 0 0 0 5px; /* Borde izquierdo de color */
            text-align: left;
            min-height: 110px;
            display: flex;
            align-items: center;
            transition: all 0.2s ease-in-out;
            background-color: white;
            color: #333;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            text-decoration: none; /* Importante para que el link funcione bien */
            width: 100%; /* Asegurar ancho completo en la columna */
        }
        
        .btn-custom:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
            background-color: #fff;
            color: #000;
        }

        .login-card { max-width: 400px; margin: 80px auto; border-radius: 15px; }
        .nav-header { background: #212529; color: white; padding: 15px 0; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        
        .user-btn { color: white; text-decoration: none; display: flex; align-items: center; cursor: pointer; }
        .user-btn:hover { color: #ffc107; }
    </style>
</head>
<body>

<?php if (!isset($_SESSION['user_id'])): ?>
    
    <div class="container">
        <div class="card login-card shadow-lg border-0 p-4">
            <div class="text-center mb-4">
                <i class="bi bi-cpu-fill text-primary display-1"></i>
                <h4 class="fw-bold mt-3">Acceso Corporativo</h4>
                <small class="text-muted">Gestión de Activos TIC</small>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small text-center mb-3">
                    <i class="bi bi-exclamation-circle me-1"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-floating mb-3">
                    <input type="email" name="email" class="form-control" id="floatingInput" placeholder="correo@ejemplo.com" required>
                    <label for="floatingInput">Correo Electrónico</label>
                </div>
                <div class="form-floating mb-3">
                    <input type="password" name="password" class="form-control" id="floatingPassword" placeholder="Contraseña" required>
                    <label for="floatingPassword">Contraseña</label>
                </div>
                <button type="submit" name="login" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">INICIAR SESIÓN</button>
            </form>
            <div class="text-center mt-4">
                <small class="text-muted">Departamento de Tecnología</small>
            </div>
        </div>
    </div>

<?php else: ?>

    <nav class="nav-header mb-5 sticky-top">
        <div class="container d-flex justify-content-between align-items-center">
            
            <div class="d-flex align-items-center">
                <i class="bi bi-grid-fill fs-4 me-2 text-warning"></i>
                <span class="fw-bold fs-5">PANEL DE CONTROL</span>
            </div>

            <div class="dropdown">
                <a href="#" class="user-btn dropdown-toggle" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="text-end me-2 d-none d-md-block" style="line-height: 1.2;">
                        <small class="d-block text-secondary" style="font-size: 0.7rem;">HOLA,</small>
                        <span class="fw-bold"><?= strtoupper($_SESSION['user_nombre']) ?></span>
                    </div>
                    <i class="bi bi-person-circle fs-2"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="userDropdown">
                    <li><h6 class="dropdown-header">Rol: Acceso Total</h6></li>
                    <li><a class="dropdown-item fw-bold text-primary" href="ajustes.php"><i class="bi bi-gear-wide-connected me-2"></i> Ajustes</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="?logout"><i class="bi bi-box-arrow-right me-2"></i> Cerrar Sesión</a></li>
                </ul>
            </div>

        </div>
    </nav>

    <div class="container">
        <div class="row g-4">
            
            <div class="col-md-3">
                <a href="activos.php" class="btn btn-custom border-primary text-primary">
                    <i class="bi bi-pc-display-horizontal fs-1 me-3"></i>
                    <div>
                        <div class="fs-5 fw-bold">INVENTARIO</div>
                        <small class="text-muted text-uppercase" style="font-size: 0.7rem;">Equipos y Hardware</small>
                    </div>
                </a>
            </div>

            <div class="col-md-3">
                <a href="asignaciones.php" class="btn btn-custom border-success text-success">
                    <i class="bi bi-person-check-fill fs-1 me-3"></i>
                    <div>
                        <div class="fs-5 fw-bold">ASIGNACIONES</div>
                        <small class="text-muted text-uppercase" style="font-size: 0.7rem;">Custodias y Actas</small>
                    </div>
                </a>
            </div>

            <div class="col-md-3">
                <a href="mantenimientos.php" class="btn btn-custom border-danger text-danger">
                    <i class="bi bi-tools fs-1 me-3"></i>
                    <div>
                        <div class="fs-5 fw-bold">SOPORTE</div>
                        <small class="text-muted text-uppercase" style="font-size: 0.7rem;">Fallas y Mantenimiento</small>
                    </div>
                </a>
            </div>

            <div class="col-md-3">
                <a href="software.php" class="btn btn-custom border-info text-info">
                    <i class="bi bi-windows fs-1 me-3"></i>
                    <div>
                        <div class="fs-5 fw-bold">SOFTWARE</div>
                        <small class="text-muted text-uppercase" style="font-size: 0.7rem;">Licencias y Programas</small>
                    </div>
                </a>
            </div>

            <div class="col-md-3">
                <a href="consumibles.php" class="btn btn-custom border-warning text-warning">
                    <i class="bi bi-box-seam fs-1 me-3"></i>
                    <div>
                        <div class="fs-5 fw-bold">INSUMOS</div>
                        <small class="text-muted text-uppercase" style="font-size: 0.7rem;">Stock y Consumibles</small>
                    </div>
                </a>
            </div>

            <div class="col-md-3">
                <a href="personal.php" class="btn btn-custom border-secondary text-secondary">
                    <i class="bi bi-people-fill fs-1 me-3"></i>
                    <div>
                        <div class="fs-5 fw-bold">PERSONAL</div>
                        <small class="text-muted text-uppercase" style="font-size: 0.7rem;">Directorio Empleados</small>
                    </div>
                </a>
            </div>

            <div class="col-md-3">
                <a href="reportes.php" class="btn btn-custom border-dark text-dark">
                    <i class="bi bi-file-earmark-bar-graph-fill fs-1 me-3"></i>
                    <div>
                        <div class="fs-5 fw-bold">REPORTES</div>
                        <small class="text-muted text-uppercase" style="font-size: 0.7rem;">Estadísticas Excel</small>
                    </div>
                </a>
            </div>
            
            <div class="col-md-3">
                <a href="logs.php" class="btn btn-custom border-danger text-danger shadow-sm">
                    <i class="bi bi-shield-fill-exclamation fs-1 me-3"></i>
                    <div>
                        <div class="fs-5 fw-bold">AUDITORÍA</div>
                        <small class="text-muted text-uppercase" style="font-size: 0.7rem;">Historial y Logs</small>
                    </div>
                </a>
            </div>

        </div>

        <div class="text-center mt-5 text-muted">
            <small>&copy; <?= date('Y') ?> - Sistema de Gestión TIC</small>
        </div>
    </div>

<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>