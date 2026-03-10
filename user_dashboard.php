<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit();
}

//Complaint Submission
if (isset($_POST['submit_complaint'])) {
    $complaint_msg = trim($_POST['complaint_message']);
    if (!empty($complaint_msg)) {
        $stmt_comp = $conn->prepare("INSERT INTO complaints (user_id, message) VALUES (?, ?)");
        $stmt_comp->bind_param("is", $_SESSION['user_id'], $complaint_msg);
        $stmt_comp->execute();
        $stmt_comp->close();
        echo "<script>alert('Complaint submitted successfully. Our admin will review it shortly.'); window.location.href='user_dashboard.php';</script>";
        exit();
    }
}

$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

$sql = "SELECT m.id, m.name, 
        (SELECT COUNT(*) FROM appointments a WHERE a.mechanic_id = m.id AND a.appointment_date = ? AND a.status = 'active') as booked_slots
        FROM mechanics m";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $selected_date);
$stmt->execute();
$mechanics = $stmt->get_result();

$cars_stmt = $conn->prepare("SELECT id, car_reg, car_engine FROM user_cars WHERE user_id = ?");
$cars_stmt->bind_param("i", $_SESSION['user_id']);
$cars_stmt->execute();
$cars_result = $cars_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Dashboard</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background-color: #f4f7f6; padding: 20px; }
        .dashboard-container { max-width: 600px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        h2 { color: #333; margin-top: 0; }
        .date-picker { margin-bottom: 20px; padding: 15px; background: #e9ecef; border-radius: 5px; }
        .date-picker input[type="date"] { padding: 8px; border: 1px solid #ccc; border-radius: 4px; font-family: inherit; }
        .mechanic-card { border: 1px solid #ddd; padding: 15px; margin-bottom: 10px; border-radius: 5px; display: flex; justify-content: space-between; align-items: center; }
        .mechanic-card.full { background-color: #ffeaea; border-color: #ffcdd2; color: #d32f2f; }
        .spots { font-weight: bold; color: #28a745; }
        .full .spots { color: #d32f2f; }
        .submit-btn { width: 100%; padding: 12px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; margin-top: 20px; }
        .submit-btn:hover { background: #218838; }
        .nav-buttons { float: right; display: flex; gap: 15px; align-items: center; }
        .btn-nav { display: inline-flex; align-items: center; gap: 5px; padding: 8px 15px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 14px; transition: all 0.3s ease; }
        .btn-profile { background-color: #e2eefd; color: #007bff; border: 1px solid #007bff; }
        .btn-profile:hover { background-color: #007bff; color: white; }
        .btn-logout { background-color: #fde2e4; color: #dc3545; border: 1px solid #dc3545; }
        .btn-logout:hover { background-color: #dc3545; color: white; }
        
        .site-footer { background-color: #333; color: white; padding: 30px 20px; margin-top: 50px; border-radius: 8px; }
        .footer-content { display: flex; justify-content: space-between; gap: 20px; flex-wrap: wrap; }
        .footer-section { flex: 1; min-width: 250px; }
        .footer-section h3 { border-bottom: 2px solid #007bff; padding-bottom: 5px; color: #fff; margin-top: 0; }
        .footer-section a, .footer-section p { color: #ccc; text-decoration: none; font-size: 14px; line-height: 1.6; }
        .footer-section a:hover { color: #fff; text-decoration: underline; }
        .complaint-box { width: 100%; height: 80px; padding: 10px; border-radius: 4px; border: none; margin-bottom: 10px; resize: vertical; font-family: inherit; box-sizing: border-box; }
        .btn-submit { background-color: #007bff; color: white; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .btn-submit:hover { background-color: #0056b3; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.6); }
        .modal-content { background-color: #fff; margin: 10% auto; padding: 25px; width: 80%; max-width: 600px; border-radius: 8px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
        .close-btn { color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close-btn:hover { color: #333; }
        .footer-bottom { text-align: center; margin-top: 20px; padding-top: 15px; border-top: 1px solid #555; font-size: 14px; color: #aaa; }

    </style>
</head>
<body>

<div class="dashboard-container">
    <div class="nav-buttons">
       <a href="profile.php" class="btn-nav btn-profile">👤 Profile & Garage</a>
       <a href="index.php?logout=true" class="btn-nav btn-logout">🚪 Logout</a>
    </div>
    <h2>Book an Appointment</h2>

    <form method="GET" class="date-picker">
        <label for="date"><strong>Select Date to check availability:</strong></label><br><br>
        <input type="date" name="date" id="date" value="<?php echo htmlspecialchars($selected_date); ?>" onchange="this.form.submit()" min="<?php echo date('Y-m-d'); ?>" required>
    </form>

    <form action="book_appointment.php" method="POST">
        <input type="hidden" name="appointment_date" value="<?php echo htmlspecialchars($selected_date); ?>">
        
        <h3>Select Your Car</h3>
        <select name="car_id" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 5px; border: 1px solid #ccc;">
            <option value="" disabled selected>-- Choose a car from your garage --</option>
            <?php while ($car = $cars_result->fetch_assoc()): ?>
                <option value="<?php echo $car['id']; ?>">
                    Reg: <?php echo htmlspecialchars($car['car_reg']); ?> (Engine: <?php echo htmlspecialchars($car['car_engine']); ?>)
                </option>
            <?php endwhile; ?>
        </select>

        <h3>Available Mechanics</h3>
        <?php while ($row = $mechanics->fetch_assoc()): 
            $free_slots = 4 - $row['booked_slots'];
            $is_full = $free_slots <= 0;
        ?>
            <div class="mechanic-card <?php echo $is_full ? 'full' : ''; ?>">
                <div>
                    <input type="radio" name="mechanic_id" id="mech_<?php echo $row['id']; ?>" value="<?php echo $row['id']; ?>" <?php echo $is_full ? 'disabled' : 'required'; ?>>
                    <label for="mech_<?php echo $row['id']; ?>"><strong><?php echo htmlspecialchars($row['name']); ?></strong></label>
                </div>
                <div class="spots">
                    <?php echo $is_full ? "Fully Booked" : $free_slots . " spots left"; ?>
                </div>
            </div>
        <?php endwhile; ?>

        <button type="submit" class="submit-btn">Confirm Appointment</button>
    </form>
</div>

<footer class="site-footer">
    <div class="footer-content">
        <div class="footer-section">
            <h3>Help & Instructions</h3>
            <p>Need help navigating the workshop? Click below for our full instruction manual.</p>
            <button onclick="document.getElementById('helpModal').style.display='block'" class="btn-submit" style="background-color: #28a745;">📖 Open Instruction Manual</button>
            <br><br>
            <h3>Contact Us</h3>
            <p>Email: <a href="mailto:mubtasim.majumder.alif@g.bracu.ac.bd">mubtasim.majumder.alif@g.bracu.ac.bd</a></p>
        </div>
        
        <div class="footer-section">
            <h3>Complaint Box</h3>
            <form method="POST" action="user_dashboard.php">
                <textarea name="complaint_message" class="complaint-box" placeholder="Describe your issue or complaint here..." required></textarea>
                <button type="submit" name="submit_complaint" class="btn-submit">Submit Complaint</button>
            </form>
        </div>
    </div>
    <div class="footer-bottom">
        &copy; 2026 Developed by MD Mubtasim Majumder Alif
    </div>
</footer>

<div id="helpModal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="document.getElementById('helpModal').style.display='none'">&times;</span>
        <h2 style="color: #007bff; border-bottom: 2px solid #007bff; padding-bottom: 5px;">Workshop FAQ & Manual</h2>
        
        <h3>1. How to Book an Appointment</h3>
        <p>Select your desired date from the calendar. The system automatically checks availability. Pick the car you want to service from the dropdown, choose an available mechanic, and click "Confirm".</p>
        
        <h3>2. How to Add Multiple Cars</h3>
        <p>Click the "Profile & Garage" button at the top right. Scroll to the "Add a New Car" section, enter your registration and engine numbers, and click Add. You can manage all vehicles from there.</p>
        
        <h3>3. What if a Mechanic is Full?</h3>
        <p>Each mechanic can only handle a maximum of 4 active cars per day. If they are full, their card turns red. You must choose a different date or select an alternative available mechanic.</p>
    </div>
</div>

<script>
    window.onclick = function(event) {
        var modal = document.getElementById('helpModal');
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
</script>

</body>
</html>