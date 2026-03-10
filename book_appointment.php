<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $car_id = $_POST['car_id'];
    $mechanic_id = $_POST['mechanic_id'];
    $appointment_date = $_POST['appointment_date'];

    // CHECK 1: Same car/same day
    $stmt1 = $conn->prepare("SELECT COUNT(*) as car_bookings FROM appointments WHERE car_id = ? AND appointment_date = ? AND status = 'active'");
    $stmt1->bind_param("is", $car_id, $appointment_date);
    $stmt1->execute();
    $row1 = $stmt1->get_result()->fetch_assoc();

    if ($row1['car_bookings'] > 0) {
        echo "<script>alert('This specific car is already booked for service on this date!'); window.location.href='user_dashboard.php?date=$appointment_date';</script>";
        exit();
    }
    $stmt1->close();

    // CHECK 2: same mechanic
    $stmt2 = $conn->prepare("SELECT COUNT(*) as mech_user_bookings FROM appointments WHERE user_id = ? AND mechanic_id = ? AND appointment_date = ? AND status = 'active'");
    $stmt2->bind_param("iis", $user_id, $mechanic_id, $appointment_date);
    $stmt2->execute();
    $row2 = $stmt2->get_result()->fetch_assoc();

    if ($row2['mech_user_bookings'] > 0) {
        echo "<script>alert('You have already assigned a car to this mechanic today. Please choose a different mechanic for this car.'); window.location.href='user_dashboard.php?date=$appointment_date';</script>";
        exit();
    }
    $stmt2->close();

    // CHECK 3: mechanic full
    $stmt3 = $conn->prepare("SELECT COUNT(*) as total_bookings FROM appointments WHERE mechanic_id = ? AND appointment_date = ? AND status = 'active'");
    $stmt3->bind_param("is", $mechanic_id, $appointment_date);
    $stmt3->execute();
    $row3 = $stmt3->get_result()->fetch_assoc();

    if ($row3['total_bookings'] >= 4) {
        echo "<script>alert('This mechanic is fully occupied. Please choose another.'); window.location.href='user_dashboard.php?date=$appointment_date';</script>";
        exit();
    }
    $stmt3->close();

    // APPROVAL
    $stmt4 = $conn->prepare("INSERT INTO appointments (user_id, car_id, mechanic_id, appointment_date) VALUES (?, ?, ?, ?)");
    $stmt4->bind_param("iiis", $user_id, $car_id, $mechanic_id, $appointment_date);
    
    if ($stmt4->execute()) {
        echo "<script>alert('Appointment approved successfully!'); window.location.href='user_dashboard.php?date=$appointment_date';</script>";
    } else {
        echo "<script>alert('Error booking appointment.'); window.location.href='user_dashboard.php?date=$appointment_date';</script>";
    }
    $stmt4->close();
}
$conn->close();
?>