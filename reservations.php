<?php
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$message = '';

$today = (new DateTime())->format('Y-m-d');
$max_checkout = (new DateTime('+7 days'))->format('Y-m-d');

// CREATE
if (isset($_POST['add_reservation'])) {
    $guest_id = $_POST['guest_id'];
    $room_id = $_POST['room_id'];
    $check_in_date = $_POST['check_in_date'];
    $check_out_date = $_POST['check_out_date'];
    $check_in_time = $_POST['check_in_time'];
    $check_out_time = $_POST['check_out_time'];
    $notes = trim($_POST['notes']);

    $errors = [];
    if ($check_in_date < $today) {
        $errors[] = 'La fecha de entrada no puede ser anterior a hoy';
    }
    if ($check_out_date < $check_in_date) {
        $errors[] = 'La fecha de salida no puede ser anterior a la de entrada';
    }
    if ($check_out_date > $max_checkout) {
        $errors[] = 'La fecha de salida no puede ser mayor a 7 días desde hoy';
    }

    if (empty($errors)) {
        $stmt_room = $conn->prepare("SELECT price_per_night FROM rooms WHERE id=?");
        $stmt_room->execute([$room_id]);
        $price = $stmt_room->fetchColumn();

        $d1 = new DateTime($check_in_date);
        $d2 = new DateTime($check_out_date);
        $nights = $d2->diff($d1)->days;
        if ($nights < 1) $nights = 1;
        $total = $price * $nights;

        $stmt = $conn->prepare("INSERT INTO reservations (guest_id, room_id, user_id, check_in_date, check_out_date, check_in_time, check_out_time, total_price, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$guest_id, $room_id, $_SESSION['user_id'], $check_in_date, $check_out_date, $check_in_time, $check_out_time, $total, $notes]);
        $message = '<div class="alert alert-success">Reservación creada exitosamente. Total: $' . number_format($total, 2) . '</div>';
    } else {
        $message = '<div class="alert alert-error">' . implode('<br>', $errors) . '</div>';
    }
}

// UPDATE STATUS
if (isset($_POST['update_status'])) {
    $id = $_POST['reservation_id'];
    $status = $_POST['status'];

    if ($status == 'checked_in') {
        $stmt = $conn->prepare("UPDATE reservations SET status='checked_in' WHERE id=?");
        $stmt->execute([$id]);
        $res = $conn->prepare("SELECT room_id FROM reservations WHERE id=?");
        $res->execute([$id]);
        $room_id = $res->fetchColumn();
        $conn->prepare("UPDATE rooms SET status='occupied' WHERE id=?")->execute([$room_id]);
    } elseif ($status == 'checked_out') {
        $stmt = $conn->prepare("UPDATE reservations SET status='checked_out' WHERE id=?");
        $stmt->execute([$id]);
        $res = $conn->prepare("SELECT room_id FROM reservations WHERE id=?");
        $res->execute([$id]);
        $room_id = $res->fetchColumn();
        $conn->prepare("UPDATE rooms SET status='available' WHERE id=?")->execute([$room_id]);
    } else {
        $stmt = $conn->prepare("UPDATE reservations SET status=? WHERE id=?");
        $stmt->execute([$status, $id]);
    }
    $message = '<div class="alert alert-success">Estado actualizado</div>';
}

// DELETE
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $res = $conn->prepare("SELECT room_id, status FROM reservations WHERE id=?");
    $res->execute([$id]);
    $row = $res->fetch(PDO::FETCH_ASSOC);
    if ($row && in_array($row['status'], ['checked_in'])) {
        $conn->prepare("UPDATE rooms SET status='available' WHERE id=?")->execute([$row['room_id']]);
    }
    $conn->prepare("DELETE FROM reservations WHERE id=?")->execute([$id]);
    $message = '<div class="alert alert-success">Reservación eliminada</div>';
}

$guests = $conn->query("SELECT id, full_name FROM guests ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
$available_rooms = $conn->query("SELECT id, room_number, room_type, price_per_night FROM rooms WHERE status='available' ORDER BY room_number")->fetchAll(PDO::FETCH_ASSOC);
$reservations = $conn->query("
    SELECT r.*, g.full_name AS guest_name, rm.room_number, rm.room_type 
    FROM reservations r 
    JOIN guests g ON r.guest_id = g.id 
    JOIN rooms rm ON r.room_id = rm.id 
    ORDER BY r.check_in_date DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservaciones - Hotel Management</title>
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
            <h2>Nueva Reservación</h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Huésped</label>
                        <select name="guest_id" required>
                            <option value="">Seleccionar huésped...</option>
                            <?php foreach ($guests as $g): ?>
                                <option value="<?php echo $g['id']; ?>"><?php echo $g['full_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Habitación</label>
                        <select name="room_id" required>
                            <option value="">Seleccionar habitación...</option>
                            <?php foreach ($available_rooms as $r): ?>
                                <option value="<?php echo $r['id']; ?>">
                                    #<?php echo $r['room_number']; ?> - <?php echo ucfirst($r['room_type']); ?> - $<?php echo number_format($r['price_per_night'], 2); ?>/noche
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Fecha de Entrada</label>
                        <input type="date" name="check_in_date" min="<?php echo $today; ?>" max="<?php echo $max_checkout; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Fecha de Salida</label>
                        <input type="date" name="check_out_date" min="<?php echo $today; ?>" max="<?php echo $max_checkout; ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Hora de Entrada</label>
                        <input type="time" name="check_in_time" value="14:00" required>
                    </div>
                    <div class="form-group">
                        <label>Hora de Salida</label>
                        <input type="time" name="check_out_time" value="12:00" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Notas</label>
                    <textarea name="notes" rows="2" placeholder="Notas adicionales..."></textarea>
                </div>
                <button type="submit" name="add_reservation" class="btn btn-success">Crear Reservación</button>
            </form>
        </div>

        <div class="card">
            <h2>Lista de Reservaciones</h2>
            <?php if (empty($reservations)): ?>
                <p>No hay reservaciones registradas.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Huésped</th>
                            <th>Habitación</th>
                            <th>Entrada</th>
                            <th>Salida</th>
                            <th>Hora Entrada</th>
                            <th>Hora Salida</th>
                            <th>Total</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $res): ?>
                            <tr>
                                <td><?php echo $res['id']; ?></td>
                                <td><?php echo $res['guest_name']; ?></td>
                                <td>#<?php echo $res['room_number']; ?> (<?php echo ucfirst($res['room_type']); ?>)</td>
                                <td><?php echo $res['check_in_date']; ?></td>
                                <td><?php echo $res['check_out_date']; ?></td>
                                <td><?php echo date('H:i', strtotime($res['check_in_time'])); ?></td>
                                <td><?php echo date('H:i', strtotime($res['check_out_time'])); ?></td>
                                <td>$<?php echo number_format($res['total_price'], 2); ?></td>
                                <td><span class="status-<?php echo $res['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $res['status'])); ?></span></td>
                                <td class="actions">
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="reservation_id" value="<?php echo $res['id']; ?>">
                                        <?php if ($res['status'] == 'pending'): ?>
                                            <input type="hidden" name="status" value="confirmed">
                                            <button type="submit" name="update_status" class="btn btn-success btn-sm">Confirmar</button>
                                        <?php elseif ($res['status'] == 'confirmed'): ?>
                                            <input type="hidden" name="status" value="checked_in">
                                            <button type="submit" name="update_status" class="btn btn-primary btn-sm">Check-in</button>
                                        <?php elseif ($res['status'] == 'checked_in'): ?>
                                            <input type="hidden" name="status" value="checked_out">
                                            <button type="submit" name="update_status" class="btn btn-warning btn-sm">Check-out</button>
                                        <?php endif; ?>
                                    </form>
                                    <?php if (!in_array($res['status'], ['checked_in'])): ?>
                                        <a href="reservations.php?delete=<?php echo $res['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('¿Eliminar esta reservación?')">Eliminar</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
