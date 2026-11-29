<?php
require_once "conexion.php";

$mensaje = "";
$tipoAlerta = "success";

// Función para revisar si el doctor ya tiene cita en esa fecha y hora
function horarioOcupado(PDO $pdo, string $doctor, string $fecha, string $hora, int $excluirId = 0): bool {
    if ($excluirId > 0) {
        $sql = "SELECT COUNT(*) FROM citas WHERE doctor = ? AND fecha = ? AND hora = ? AND id != ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$doctor, $fecha, $hora, $excluirId]);
    } else {
        $sql = "SELECT COUNT(*) FROM citas WHERE doctor = ? AND fecha = ? AND hora = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$doctor, $fecha, $hora]);
    }
    return (int) $stmt->fetchColumn() > 0;
}

// 1. CREATE (Agendar nueva cita)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["crear"])) {
    $paciente = trim($_POST["paciente"]);
    $servicio = trim($_POST["servicio"]);
    $doctor   = trim($_POST["doctor"]);
    $fecha    = $_POST["fecha"];
    $hora     = $_POST["hora"];
    $estado   = $_POST["estado"];

    if ($paciente !== "" && $fecha !== "" && $hora !== "") {
        if (horarioOcupado($pdo, $doctor, $fecha, $hora)) {
            $mensaje = "Error: Ya existe una cita agendada anteriormente con {$doctor} el {$fecha} a las " . substr($hora, 0, 5) . ". Hay más doctores disponibles o puedes elegir otra hora.";
            $tipoAlerta = "danger";
        } else {
            $sql = "INSERT INTO citas (paciente, servicio, doctor, fecha, hora, estado) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$paciente, $servicio, $doctor, $fecha, $hora, $estado]);
            header("Location: index.php?msg=creado#contacto");
            exit;
        }
    }
}

// 3. UPDATE (Actualizar cita)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["actualizar"])) {
    $id       = (int) $_POST["id"];
    $paciente = trim($_POST["paciente"]);
    $servicio = trim($_POST["servicio"]);
    $doctor   = trim($_POST["doctor"]);
    $fecha    = $_POST["fecha"];
    $hora     = $_POST["hora"];
    $estado   = $_POST["estado"];

    if ($id > 0 && $paciente !== "" && $fecha !== "" && $hora !== "") {
        if (horarioOcupado($pdo, $doctor, $fecha, $hora, $id)) {
            $mensaje = "Error: Ya existe una cita agendada anteriormente con {$doctor} el {$fecha} a las " . substr($hora, 0, 5) . ". Hay más doctores disponibles o puedes elegir otra hora.";
            $tipoAlerta = "danger";
        } else {
            $sql = "UPDATE citas SET paciente = ?, servicio = ?, doctor = ?, fecha = ?, hora = ?, estado = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$paciente, $servicio, $doctor, $fecha, $hora, $estado, $id]);
            header("Location: index.php?msg=actualizado#contacto");
            exit;
        }
    }
}

// 4. DELETE (Cancelar/Eliminar cita)
if (isset($_GET["eliminar"])) {
    $id = (int) $_GET["eliminar"];
    $stmt = $pdo->prepare("DELETE FROM citas WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: index.php?msg=eliminado#contacto");
    exit;
}

// Cargar datos si se presionó Editar
$editarCita = null;
if (isset($_GET["editar"])) {
    $idEditar = (int) $_GET["editar"];
    $stmt = $pdo->prepare("SELECT * FROM citas WHERE id = ?");
    $stmt->execute([$idEditar]);
    $editarCita = $stmt->fetch(PDO::FETCH_ASSOC);
}

// 2. READ (Leer todas las citas)
$citas = $pdo->query("SELECT * FROM citas ORDER BY fecha ASC, hora ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC);

if (isset($_GET["msg"])) {
    if ($_GET["msg"] === "creado")      $mensaje = "Cita agendada y horario confirmado.";
    if ($_GET["msg"] === "actualizado") $mensaje = "Cita actualizada y horario confirmado.";
    if ($_GET["msg"] === "eliminado")   $mensaje = "Cita eliminada del sistema.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sonrisas Olancho - Clínica Dental</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

    <!-- Barra superior -->
    <div class="topbar py-2">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>Lunes a viernes, 8:00 AM - 5:00 PM</div>
            <div class="d-flex gap-3">
                <span>Juticalpa, Olancho</span>
                <span>Tel: (504) 2785-4000</span>
            </div>
        </div>
    </div>

    <!-- Navegación principal -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
        <div class="container">
            <a class="marca-logo" href="index.php">Sonrisas Olancho</a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="menuPrincipal">
                <ul class="navbar-nav mx-auto gap-lg-2">
                    <li class="nav-item"><a class="nav-link active" href="#inicio">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link" href="#servicios">Servicios</a></li>
                    <li class="nav-item"><a class="nav-link" href="#doctores">Doctores</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contacto">Citas</a></li>
                </ul>
                <a href="#contacto" class="btn btn-acento px-4 py-2 fw-semibold">Agendar Cita</a>
            </div>
        </div>
    </nav>

    <!-- Banner principal (Hero) -->
    <section id="inicio" class="hero-banner">
        <div class="container py-5">
            <div class="col-lg-8 mx-auto text-center">
                <span class="badge bg-warning text-dark mb-2">ORTODONCIA Y ESTÉTICA DENTAL</span>
                <h1 class="display-4 fw-bold mb-3">Ortodoncia para adultos</h1>
                <p class="lead mb-0">
                    Por qué más adultos eligen ortodoncia y cómo unas encías sanas apoyan un resultado duradero.
                </p>
            </div>
        </div>
    </section>

    <!-- Ruta / Breadcrumb -->
    <div class="bg-light border-bottom py-2">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none text-muted">Inicio</a></li>
                    <li class="breadcrumb-item"><a href="#servicios" class="text-decoration-none text-muted">Especialidades</a></li>
                    <li class="breadcrumb-item active text-dark" aria-current="page">Ortodoncia para adultos</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Contenido principal -->
    <main class="container my-5">

        <!-- 4 Servicios -->
        <h3 class="fw-bold mb-4 text-center">Nuestros Servicios Dentales</h3>
        <div id="servicios" class="row g-4 mb-5">
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-bold text-danger">Limpieza</h5>
                        <p class="card-text text-muted small">Procedimiento preventivo que elimina placa bacteriana, sarro y manchas superficiales para mantener las encías sanas y prevenir caries o enfermedades periodontales.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-bold text-danger">Extracción</h5>
                        <p class="card-text text-muted small">Retiro controlado y seguro de una pieza dental dañada, fracturada o sin posibilidad de restauración para proteger la salud bucal general.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-bold text-danger">Resina</h5>
                        <p class="card-text text-muted small">Material estético del color del diente utilizado para restaurar piezas afectadas por caries o pequeñas fracturas de forma natural y resistente.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-bold text-danger">Ortodoncia</h5>
                        <p class="card-text text-muted small">Tratamiento enfocado en alinear los dientes y corregir la mordida para mejorar tanto la estética de la sonrisa como la función al masticar.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sección CRUD: Agendar y Gestionar Citas -->
        <section id="contacto" class="my-5 pt-3">
            <h3 class="fw-bold mb-4 text-center">Gestión de Citas Médicas</h3>

            <?php if ($mensaje !== ""): ?>
                <div class="alert alert-<?= $tipoAlerta ?> alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($mensaje) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Formulario CREATE / UPDATE -->
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header <?= $editarCita ? 'bg-warning text-dark' : 'bg-dark text-white' ?> fw-semibold">
                            <?= $editarCita ? 'Reprogramar Cita' : 'Agendar Nueva Cita' ?>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <?php if ($editarCita): ?>
                                    <input type="hidden" name="id" value="<?= $editarCita['id'] ?>">
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label class="form-label">Nombre del Paciente</label>
                                    <input type="text" name="paciente" class="form-control" required
                                           value="<?= htmlspecialchars($editarCita['paciente'] ?? $_POST['paciente'] ?? '') ?>"
                                           placeholder="Ej. Ana Sofía Morales">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Tratamiento</label>
                                    <select name="servicio" class="form-select">
                                        <?php $servAct = $editarCita['servicio'] ?? $_POST['servicio'] ?? 'Limpieza'; ?>
                                        <option value="Limpieza" <?= $servAct === 'Limpieza' ? 'selected' : '' ?>>Limpieza</option>
                                        <option value="Extracción" <?= $servAct === 'Extracción' ? 'selected' : '' ?>>Extracción</option>
                                        <option value="Resina" <?= $servAct === 'Resina' ? 'selected' : '' ?>>Resina</option>
                                        <option value="Ortodoncia" <?= $servAct === 'Ortodoncia' ? 'selected' : '' ?>>Ortodoncia</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Odontólogo</label>
                                    <select name="doctor" class="form-select">
                                        <?php $docAct = $editarCita['doctor'] ?? $_POST['doctor'] ?? ''; ?>
                                        <option value="Dr. Edgar Antony Argueta Ramos" <?= $docAct === 'Dr. Edgar Antony Argueta Ramos' ? 'selected' : '' ?>>Dr. Edgar Antony Argueta Ramos</option>
                                        <option value="Dra. Kerli Llisel Perez Guillen" <?= $docAct === 'Dra. Kerli Llisel Perez Guillen' ? 'selected' : '' ?>>Dra. Kerli Llisel Perez Guillen</option>
                                        <option value="Dr. Gioser Faryd Reyes Gómez" <?= $docAct === 'Dr. Gioser Faryd Reyes Gómez' ? 'selected' : '' ?>>Dr. Gioser Faryd Reyes Gómez</option>
                                        <option value="Dra. Kenia Elizabeth Orellana Gonzales" <?= $docAct === 'Dra. Kenia Elizabeth Orellana Gonzales' ? 'selected' : '' ?>>Dra. Kenia Elizabeth Orellana Gonzales</option>
                                        <option value="Dra. Neidy María Lopez Lainez" <?= $docAct === 'Dra. Neidy María Lopez Lainez' ? 'selected' : '' ?>>Dra. Neidy María Lopez Lainez</option>
                                        <option value="Dr. Adrián David Funez Medina" <?= $docAct === 'Dr. Adrián David Funez Medina' ? 'selected' : '' ?>>Dr. Adrián David Funez Medina</option>
                                        <option value="Dr. Enson Rodrigo Lanza Gómez" <?= $docAct === 'Dr. Enson Rodrigo Lanza Gómez' ? 'selected' : '' ?>>Dr. Enson Rodrigo Lanza Gómez</option>
                                    </select>
                                </div>

                                <div class="row g-2 mb-3">
                                    <div class="col-7">
                                        <label class="form-label">Fecha</label>
                                        <input type="date" name="fecha" class="form-control" required
                                               value="<?= htmlspecialchars($editarCita['fecha'] ?? $_POST['fecha'] ?? date('Y-m-d')) ?>">
                                    </div>
                                    <div class="col-5">
                                        <label class="form-label">Hora</label>
                                        <input type="time" name="hora" class="form-control" required
                                               value="<?= htmlspecialchars(substr($editarCita['hora'] ?? $_POST['hora'] ?? '09:00', 0, 5)) ?>">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Estado</label>
                                    <select name="estado" class="form-select">
                                        <?php $estAct = $editarCita['estado'] ?? $_POST['estado'] ?? 'Confirmada'; ?>
                                        <option value="Confirmada" <?= $estAct === 'Confirmada' ? 'selected' : '' ?>>Confirmada</option>
                                        <option value="Pendiente" <?= $estAct === 'Pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                        <option value="Atendida" <?= $estAct === 'Atendida' ? 'selected' : '' ?>>Atendida</option>
                                    </select>
                                </div>

                                <?php if ($editarCita): ?>
                                    <div class="d-grid gap-2">
                                        <button type="submit" name="actualizar" class="btn btn-warning fw-semibold">Actualizar Cita</button>
                                        <a href="index.php#contacto" class="btn btn-outline-secondary">Cancelar</a>
                                    </div>
                                <?php else: ?>
                                    <button type="submit" name="crear" class="btn btn-acento w-100 fw-semibold">Agendar Cita</button>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Tabla READ / UPDATE / DELETE -->
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white fw-bold py-3">
                            Citas Programadas
                        </div>
                        <div class="card-body table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Paciente</th>
                                        <th>Servicio</th>
                                        <th>Odontólogo</th>
                                        <th>Fecha</th>
                                        <th>Hora</th>
                                        <th>Estado</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($citas)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">No hay citas programadas.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($citas as $c): ?>
                                            <?php
                                            $badge = "bg-secondary";
                                            if ($c["estado"] === "Confirmada") $badge = "bg-success";
                                            if ($c["estado"] === "Pendiente")  $badge = "bg-warning text-dark";
                                            if ($c["estado"] === "Atendida")   $badge = "bg-primary";
                                            ?>
                                            <tr>
                                                <td class="fw-semibold"><?= htmlspecialchars($c["paciente"]) ?></td>
                                                <td><?= htmlspecialchars($c["servicio"]) ?></td>
                                                <td class="small"><?= htmlspecialchars($c["doctor"]) ?></td>
                                                <td><?= htmlspecialchars($c["fecha"]) ?></td>
                                                <td class="fw-semibold"><?= htmlspecialchars(substr($c["hora"], 0, 5)) ?></td>
                                                <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($c["estado"]) ?></span></td>
                                                <td class="text-end text-nowrap">
                                                    <a href="?editar=<?= $c['id'] ?>#contacto" class="btn btn-sm btn-outline-primary">Editar</a>
                                                    <a href="?eliminar=<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger"
                                                       onclick="return confirm('¿Cancelar y eliminar esta cita?')">Eliminar</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Lista de Odontólogos (Integrantes) -->
        <div id="doctores" class="card shadow-sm border-0 mt-5">
            <div class="card-header bg-dark text-white fw-semibold">
                Nuestro Equipo de Odontólogos
            </div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item">Dr. Edgar Antony Argueta Ramos – Ortodoncia y Ortopedia Maxilar</li>
                <li class="list-group-item">Dra. Kerli Llisel Perez Guillen – Odontología General y Preventiva</li>
                <li class="list-group-item">Dr. Gioser Faryd Reyes Gómez – Rehabilitación Oral y Estética</li>
                <li class="list-group-item">Dra. Kenia Elizabeth Orellana Gonzales – Endodoncia</li>
                <li class="list-group-item">Dra. Neidy María Lopez Lainez – Odontopediatría</li>
                <li class="list-group-item">Dr. Adrián David Funez Medina – Cirugía Maxilofacial</li>
                <li class="list-group-item">Dr. Enson Rodrigo Lanza Gómez – Periodoncia e Implantes</li>
            </ul>
        </div>

    </main>

    <!-- Footer sencillo de empresa -->
    <footer class="bg-dark text-white text-center py-3 mt-5 small">
        <div class="container">
            © 2026 Sonrisas Olancho - Clínica Dental | Juticalpa, Olancho, Honduras. Todos los derechos reservados.
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>