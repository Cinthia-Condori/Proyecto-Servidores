<?php
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$message = '';

// CREATE
if (isset($_POST['add_room'])) {
    $room_number = trim($_POST['room_number']);
    $room_type = $_POST['room_type'];
    $price = $_POST['price_per_night'];
    $description = trim($_POST['description']);

    $check = $conn->prepare("SELECT id FROM rooms WHERE room_number = ?");
    $check->execute([$room_number]);
    if ($check->fetch()) {
        $message = '<div class="alert alert-error">La habitación ' . htmlspecialchars($room_number) . ' ya existe</div>';
    } else {
        $stmt = $conn->prepare("INSERT INTO rooms (room_number, room_type, price_per_night, description) VALUES (?, ?, ?, ?)");
        $stmt->execute([$room_number, $room_type, $price, $description]);
        $message = '<div class="alert alert-success">Habitación agregada exitosamente</div>';
    }
}

// UPDATE
if (isset($_POST['update_room'])) {
    $id = $_POST['id'];
    $room_number = trim($_POST['room_number']);
    $room_type = $_POST['room_type'];
    $price = $_POST['price_per_night'];
    $status = $_POST['status'];
    $description = trim($_POST['description']);

    $check = $conn->prepare("SELECT id FROM rooms WHERE room_number = ? AND id != ?");
    $check->execute([$room_number, $id]);
    if ($check->fetch()) {
        $message = '<div class="alert alert-error">La habitación ' . htmlspecialchars($room_number) . ' ya está en uso por otra habitación</div>';
    } else {
        $stmt = $conn->prepare("UPDATE rooms SET room_number=?, room_type=?, price_per_night=?, status=?, description=? WHERE id=?");
        $stmt->execute([$room_number, $room_type, $price, $status, $description, $id]);
        $message = '<div class="alert alert-success">Habitación actualizada exitosamente</div>';
    }
}

// DELETE
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM rooms WHERE id=?");
    $stmt->execute([$id]);
    $message = '<div class="alert alert-success">Habitación eliminada exitosamente</div>';
}

$rooms = $conn->query("SELECT * FROM rooms ORDER BY room_number")->fetchAll(PDO::FETCH_ASSOC);
$edit_room = null;

if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM rooms WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $edit_room = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Habitaciones - Hotel Management</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <h1>Hotel Management</h1>
        <div class="user-info">
            <a href="index.php">Dashboard</a>
            <a href="rooms.php">Habitaciones</a>
            <a href="guests.php">Huéspedes</a>
            <a href="reservations.php">Reservaciones</a>
            <span style="color:#ccc">|</span>
            <span style="color:white"><?php echo $_SESSION['user_name']; ?></span>
            <a href="logout.php" class="btn btn-danger btn-sm">Salir</a>
        </div>
    </nav>

    <div class="container">
        <?php echo $message; ?>

        <div class="card">
            <h2><?php echo $edit_room ? 'Editar Habitación' : 'Agregar Habitación'; ?></h2>
            <form method="POST">
                <?php if ($edit_room): ?>
                    <input type="hidden" name="id" value="<?php echo $edit_room['id']; ?>">
                <?php endif; ?>
                <div class="form-row">
                    <div class="form-group">
                        <label>Número de Habitación</label>
                        <input type="text" name="room_number" value="<?php echo $edit_room ? $edit_room['room_number'] : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Tipo</label>
                        <select name="room_type" required>
                            <option value="single" <?php echo ($edit_room && $edit_room['room_type']=='single') ? 'selected' : ''; ?>>Single</option>
                            <option value="double" <?php echo ($edit_room && $edit_room['room_type']=='double') ? 'selected' : ''; ?>>Double</option>
                            <option value="suite" <?php echo ($edit_room && $edit_room['room_type']=='suite') ? 'selected' : ''; ?>>Suite</option>
                            <option value="deluxe" <?php echo ($edit_room && $edit_room['room_type']=='deluxe') ? 'selected' : ''; ?>>Deluxe</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Precio por Noche ($)</label>
                        <input type="number" step="0.01" name="price_per_night" value="<?php echo $edit_room ? $edit_room['price_per_night'] : ''; ?>" required>
                    </div>
                    <?php if ($edit_room): ?>
                    <div class="form-group">
                        <label>Estado</label>
                        <select name="status" required>
                            <option value="available" <?php echo ($edit_room['status']=='available') ? 'selected' : ''; ?>>Disponible</option>
                            <option value="occupied" <?php echo ($edit_room['status']=='occupied') ? 'selected' : ''; ?>>Ocupada</option>
                            <option value="maintenance" <?php echo ($edit_room['status']=='maintenance') ? 'selected' : ''; ?>>Mantenimiento</option>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label>Descripción</label>
                    <textarea name="description" rows="2"><?php echo $edit_room ? $edit_room['description'] : ''; ?></textarea>
                </div>
                <div class="btn-group">
                    <button type="submit" name="<?php echo $edit_room ? 'update_room' : 'add_room'; ?>" class="btn btn-primary">
                        <?php echo $edit_room ? 'Actualizar' : 'Agregar'; ?>
                    </button>
                    <?php if ($edit_room): ?>
                        <a href="rooms.php" class="btn btn-warning">Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card">
            <h2>Lista de Habitaciones</h2>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Número</th>
                        <th>Tipo</th>
                        <th>Precio/Noche</th>
                        <th>Estado</th>
                        <th>Descripción</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rooms as $room): ?>
                        <tr>
                            <td><?php echo $room['id']; ?></td>
                            <td><?php echo $room['room_number']; ?></td>
                            <td><?php echo ucfirst($room['room_type']); ?></td>
                            <td>$<?php echo number_format($room['price_per_night'], 2); ?></td>
                            <td><span class="status-<?php echo $room['status']; ?>"><?php echo ucfirst($room['status']); ?></span></td>
                            <td><?php echo $room['description']; ?></td>
                            <td class="actions">
                                <a href="rooms.php?edit=<?php echo $room['id']; ?>" class="btn btn-warning btn-sm">Editar</a>
                                <a href="rooms.php?delete=<?php echo $room['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('¿Eliminar esta habitación?')">Eliminar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
