<?php
session_start();
require 'db.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$sql = "SELECT a.id AS appointment_id, u.full_name AS client_name, u.contact, uc.car_reg, a.appointment_date, m.name AS mechanic_name 
        FROM appointments a 
        JOIN users u ON a.user_id = u.id 
        JOIN user_cars uc ON a.car_id = uc.id 
        JOIN mechanics m ON a.mechanic_id = m.id 
        ORDER BY a.appointment_date ASC";
$result = $conn->query($sql);

//complaints
$complaints_sql = "SELECT c.message, c.submitted_at, u.full_name, u.contact 
                   FROM complaints c 
                   JOIN users u ON c.user_id = u.id 
                   ORDER BY c.submitted_at DESC";
$complaints_result = $conn->query($complaints_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background-color: #f4f7f6; padding: 20px; }
        .admin-container { max-width: 1000px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        h2 { color: #333; margin-top: 0; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        th { background-color: #007bff; color: white; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        tr:hover { background-color: #f1f1f1; }
        .edit-btn { padding: 6px 12px; background: #ffc107; color: #333; text-decoration: none; border-radius: 4px; font-weight: bold; font-size: 14px; }
        .edit-btn:hover { background: #e0a800; }
        .logout { float: right; color: #dc3545; text-decoration: none; font-weight: bold; padding: 5px 10px; border: 1px solid #dc3545; border-radius: 4px; }
        .logout:hover { background: #dc3545; color: white; }
    </style>
</head>
<body>

<div class="admin-container">
    <a href="index.php?logout=true" class="logout">Logout</a>
    <h2>Appointment List</h2>

    <table>
        <thead>
            <tr>
                <th>Client Name</th>
                <th>Phone</th>
                <th>Car Reg. No.</th>
                <th>Appointment Date</th>
                <th>Mechanic Name</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['client_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['contact']); ?></td>
                        <td><?php echo htmlspecialchars($row['car_reg']); ?></td>
                        <td><?php echo htmlspecialchars($row['appointment_date']); ?></td>
                        <td><?php echo htmlspecialchars($row['mechanic_name']); ?></td>
                        <td>
                            <a href="edit_appointment.php?id=<?php echo $row['appointment_id']; ?>" class="edit-btn">Edit</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center; color: #777;">No appointments found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <h2 style="margin-top: 50px; border-bottom: 2px solid #dc3545;">User Complaints & Feedback</h2>
    <table>
        <thead>
            <tr style="background-color: #dc3545; color: white;">
                <th>Date Submitted</th>
                <th>Client Name</th>
                <th>Contact</th>
                <th>Complaint Message</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($complaints_result->num_rows > 0): ?>
                <?php while ($comp = $complaints_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($comp['submitted_at']); ?></td>
                        <td><?php echo htmlspecialchars($comp['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($comp['contact']); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($comp['message'])); ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align: center; color: #777;">No complaints submitted yet.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div style="text-align: center; margin-top: 40px; padding: 20px; color: #777; font-size: 14px; border-top: 1px solid #ddd;">
        &copy; 2026 Developed by MD Mubtasim Majumder Alif
    </div>

</div>

</body>
</html>
<?php $conn->close(); ?>