<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

//Profile Update
if (isset($_POST['update_profile'])) {
    $full_name = $_POST['full_name'];
    $contact = $_POST['contact'];
    $address = $_POST['address'];

    if (!preg_match("/^[0-9]+$/", $contact)) {
        echo "<script>alert('Validation Error: Contact Number must be numeric.'); window.history.back();</script>";
        exit();
    }

    $stmt = $conn->prepare("UPDATE users SET full_name=?, contact=?, address=? WHERE id=?");
    $stmt->bind_param("sssi", $full_name, $contact, $address, $user_id);
    $stmt->execute();
    $stmt->close();
    echo "<script>alert('Profile updated successfully!'); window.location.href='profile.php';</script>";
    exit();
}

//Add New Car
if (isset($_POST['add_car'])) {
    $car_reg = $_POST['car_reg'];
    $car_engine = $_POST['car_engine'];

    if (!preg_match("/^[0-9]+$/", $car_engine)) {
        echo "<script>alert('Validation Error: Engine Number must be numeric.'); window.history.back();</script>";
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO user_cars (user_id, car_reg, car_engine) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $car_reg, $car_engine);
    $stmt->execute();
    $stmt->close();
    echo "<script>alert('New car added to your garage!'); window.location.href='profile.php';</script>";
    exit();
}

//Edit Car
if (isset($_POST['edit_car'])) {
    $car_id = $_POST['car_id'];
    $car_reg = $_POST['car_reg'];
    $car_engine = $_POST['car_engine'];

    if (!preg_match("/^[0-9]+$/", $car_engine)) {
        echo "<script>alert('Validation Error: Engine Number must be numeric.'); window.history.back();</script>";
        exit();
    }

    $stmt = $conn->prepare("UPDATE user_cars SET car_reg=?, car_engine=? WHERE id=? AND user_id=?");
    $stmt->bind_param("ssii", $car_reg, $car_engine, $car_id, $user_id);
    $stmt->execute();
    $stmt->close();
    echo "<script>alert('Car details updated!'); window.location.href='profile.php';</script>";
    exit();
}

//Delete Car
if (isset($_POST['delete_car'])) {
    $car_id = $_POST['car_id'];
    $stmt = $conn->prepare("DELETE FROM user_cars WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $car_id, $user_id);
    $stmt->execute();
    $stmt->close();
    echo "<script>alert('Car removed from garage.'); window.location.href='profile.php';</script>";
    exit();
}

$stmt = $conn->prepare("SELECT full_name, email, contact, address FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

$cars_result = $conn->query("SELECT * FROM user_cars WHERE user_id = $user_id");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile & Garage</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background-color: #f4f7f6; padding: 20px; }
        .profile-container { max-width: 800px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        h2, h3 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; margin-top: 30px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 5px; color: #555; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .btn { padding: 10px 15px; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; }
        .btn-primary { background: #007bff; }
        .btn-primary:hover { background: #0056b3; }
        .btn-success { background: #28a745; margin-top: 10px; width: 100%;}
        .btn-success:hover { background: #218838; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .nav-link { display: inline-block; margin-bottom: 20px; color: #007bff; text-decoration: none; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background-color: #f8f9fa; }
        .car-inputs { width: 90%; padding: 8px; }
    </style>
</head>
<body>

<div class="profile-container">
    <a href="user_dashboard.php" class="nav-link">&larr; Back to Dashboard</a>
    
    <h2>Edit Personal Profile</h2>
    <form method="POST">
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" value="<?php echo htmlspecialchars($user_data['full_name']); ?>" required>
        </div>
        <div class="form-group">
            <label>Contact Number</label>
            <input type="text" name="contact" value="<?php echo htmlspecialchars($user_data['contact']); ?>" oninput="validateNumberInput(this)" required>
        </div>
        <div class="form-group">
            <label>Address</label>
            <input type="text" name="address" value="<?php echo htmlspecialchars($user_data['address']); ?>" required>
        </div>
        <button type="submit" name="update_profile" class="btn btn-primary">Save Profile Changes</button>
    </form>

    <h2>My Garage (Manage Cars)</h2>
    
    <table>
        <tr>
            <th>Car Registration No.</th>
            <th>Car Engine No.</th>
            <th>Actions</th>
        </tr>
        <?php while ($car = $cars_result->fetch_assoc()): ?>
        <tr>
            <form method="POST">
                <input type="hidden" name="car_id" value="<?php echo $car['id']; ?>">
                <td><input type="text" name="car_reg" class="car-inputs" value="<?php echo htmlspecialchars($car['car_reg']); ?>" required></td>
                <td><input type="text" name="car_engine" class="car-inputs" value="<?php echo htmlspecialchars($car['car_engine']); ?>" oninput="validateNumberInput(this)" required></td>
                <td>
                    <button type="submit" name="edit_car" class="btn btn-primary">Save</button>
                    <button type="submit" name="delete_car" class="btn btn-danger" onclick="return confirm('Remove this car from your garage?');">Delete</button>
                </td>
            </form>
        </tr>
        <?php endwhile; ?>
    </table>

    <h3>Add a New Car</h3>
    <form method="POST" style="background: #f8f9fa; padding: 15px; border-radius: 5px; border: 1px dashed #ccc;">
        <div class="form-group">
            <label>New Car Registration No.</label>
            <input type="text" name="car_reg" placeholder="e.g. ABC-1234" required>
        </div>
        <div class="form-group">
            <label>New Car Engine No.</label>
            <input type="text" name="car_engine" placeholder="e.g. 98765" oninput="validateNumberInput(this)" required>
        </div>
        <button type="submit" name="add_car" class="btn btn-success">+ Add Car to Garage</button>
    </form>

</div>

<script>
    function validateNumberInput(inputField) {
        inputField.value = inputField.value.replace(/[^0-9]/g, '');
    }
</script>

</body>
</html>