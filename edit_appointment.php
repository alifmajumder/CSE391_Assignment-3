<?php
session_start();
require 'db.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $appointment_id = $_POST['appointment_id'];
    $new_date = $_POST['new_date'];
    $new_mechanic_id = $_POST['new_mechanic_id'];

    $stmt_check = $conn->prepare("SELECT COUNT(*) as bookings FROM appointments WHERE mechanic_id = ? AND appointment_date = ? AND status = 'active' AND id != ?");
    $stmt_check->bind_param("isi", $new_mechanic_id, $new_date, $appointment_id);
    $stmt_check->execute();
    $res_check = $stmt_check->get_result();
    $row_check = $res_check->fetch_assoc();

    if ($row_check['bookings'] >= 4) {
        echo "<script>
                alert('Error: This mechanic already has 4 active cars on this date. Please choose another.');
                window.history.back();
              </script>";
        exit();
    }
    $stmt_check->close();

    $stmt_update = $conn->prepare("UPDATE appointments SET mechanic_id = ?, appointment_date = ? WHERE id = ?");
    $stmt_update->bind_param("isi", $new_mechanic_id, $new_date, $appointment_id);
    
    if ($stmt_update->execute()) {
        echo "<script>
                alert('Appointment updated successfully!');
                window.location.href='admin_dashboard.php';
              </script>";
    } else {
        echo "<script>alert('Update failed.'); window.history.back();</script>";
    }
    $stmt_update->close();
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: admin_dashboard.php");
    exit();
}

$appointment_id = $_GET['id'];
$stmt = $conn->prepare("SELECT a.*, u.full_name FROM appointments a JOIN users u ON a.user_id = u.id WHERE a.id = ?");
$stmt->bind_param("i", $appointment_id);
$stmt->execute();
$current_appt = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$current_appt) {
    die("Appointment not found!");
}

$mechanics = $conn->query("SELECT * FROM mechanics");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Appointment</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background-color: #f4f7f6; padding: 20px; }
        .edit-container { max-width: 500px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        h2 { color: #333; margin-top: 0; border-bottom: 2px solid #ffc107; padding-bottom: 10px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 5px; color: #555; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-family: inherit; }
        .submit-btn { width: 100%; padding: 12px; background: #ffc107; color: #333; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; font-weight: bold; margin-top: 10px; }
        .submit-btn:hover { background: #e0a800; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #007bff; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="edit-container">
    <a href="admin_dashboard.php" class="back-link">&larr; Back to Dashboard</a>
    <h2>Edit Appointment</h2>
    <p><strong>Client:</strong> <?php echo htmlspecialchars($current_appt['full_name']); ?></p>

    <form action="edit_appointment.php" method="POST">
        <input type="hidden" name="appointment_id" value="<?php echo $current_appt['id']; ?>">
        
        <div class="form-group">
            <label>Appointment Date:</label>
            <input type="date" name="new_date" value="<?php echo htmlspecialchars($current_appt['appointment_date']); ?>" required>
        </div>

        <div class="form-group">
            <label>Assign Mechanic:</label>
            <select name="new_mechanic_id" required>
                <?php while ($mech = $mechanics->fetch_assoc()): ?>
                    <option value="<?php echo $mech['id']; ?>" <?php echo ($mech['id'] == $current_appt['mechanic_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($mech['name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <button type="submit" class="submit-btn">Update Appointment</button>
    </form>
</div>

</body>
</html>