<?php
session_start();
require 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $role = $_POST['role'];
    $username = $_POST['username'];
    $password = $_POST['password'];

    if ($role === 'admin') {
        $stmt = $conn->prepare("SELECT id, password FROM admins WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if ($password === $row['password']) {
                $_SESSION['admin_id'] = $row['id'];
                $_SESSION['role'] = 'admin';
                header("Location: admin_dashboard.php");
                exit();
            } else {
                echo "<script>alert('Invalid Admin Password!'); window.location.href='index.php';</script>";
            }
        } else {
            echo "<script>alert('Admin Username not found!'); window.location.href='index.php';</script>";
        }
        $stmt->close();
        
    } elseif ($role === 'user') {
        $stmt = $conn->prepare("SELECT id, password FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['role'] = 'user';
                header("Location: user_dashboard.php");
                exit();
            } else {
                echo "<script>alert('Invalid User Password!'); window.location.href='index.php';</script>";
            }
        } else {
            echo "<script>alert('User not found!'); window.location.href='index.php';</script>";
        }
        $stmt->close();
    }
}
$conn->close();
?>