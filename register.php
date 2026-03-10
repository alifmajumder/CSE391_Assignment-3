<?php
require 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = $_POST['full_name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $contact = $_POST['contact'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $address = $_POST['address'];
    $car_reg = $_POST['car_reg'];
    $car_engine = $_POST['car_engine'];

    //Number Validation
    if (!preg_match("/^[0-9]+$/", $contact) || !preg_match("/^[0-9]+$/", $car_engine)) {
        echo "<script>
                alert('Validation Error: Phone and Engine Number must contain ONLY numbers!');
                window.history.back();
              </script>";
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO users (full_name, username, email, contact, password, address, car_reg, car_engine) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->bind_param("ssssssss", $full_name, $username, $email, $contact, $password, $address, $car_reg, $car_engine);

    if ($stmt->execute()) {
        echo "<script>
                alert('ID created successfully! Please sign in.');
                window.location.href = 'index.php';
              </script>";
    } else {
        $error_msg = $stmt->error;
        die("Database insertion failed! MySQL Error: " . $error_msg);
    }

    $stmt->close();
    $conn->close();
}
?>