<?php
session_start();
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Workshop - Authentication</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #e9ecef; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .form-container { background-color: #ffffff; padding: 30px; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); width: 400px; }
        h2 { text-align: center; color: #333333; margin-bottom: 20px; }
        .input-group { margin-bottom: 15px; }
        .input-group input { width: 100%; padding: 10px; border: 1px solid #ced4da; border-radius: 5px; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background-color: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; font-weight: bold; }
        button:hover { background-color: #0056b3; }
        .toggle-text { text-align: center; margin-top: 15px; font-size: 14px; color: #6c757d; }
        .toggle-text span { color: #007bff; cursor: pointer; text-decoration: underline; }
        #register-section { display: none; }
        .role-selector { display: flex; margin-bottom: 15px; border: 1px solid #ced4da; border-radius: 5px; overflow: hidden; }
        .role-selector input[type="radio"] { display: none; }
        .role-selector label { flex: 1; text-align: center; padding: 10px; cursor: pointer; background-color: #f8f9fa; color: #495057; font-weight: bold; transition: background-color 0.3s, color 0.3s; }
        .role-selector input[type="radio"]:checked + label { background-color: #007bff; color: white; }
    </style>
</head>
<body>

    <div class="form-container">
        <div id="login-section">
            <h2>Sign In</h2>
            <form action="login.php" method="POST">
                <div class="role-selector">
                <input type="radio" id="role-user" name="role" value="user" required>
                <label for="role-user">User</label>
                <input type="radio" id="role-admin" name="role" value="admin" required>
                <label for="role-admin">Admin</label></div>
                <div class="input-group"><input type="text" name="username" placeholder="Username" required></div>
                <div class="input-group"><input type="password" name="password" placeholder="Password" required></div>
                <button type="submit">Login</button>
            </form>
            <div class="toggle-text">Don't have an ID? <span onclick="toggleForms()">Create one</span></div>
        </div>

        <div id="register-section">
            <h2>Create ID</h2>
            <form action="register.php" method="POST">
                <div class="input-group"><input type="text" name="full_name" placeholder="Full Name" required></div>
                <div class="input-group"><input type="text" name="username" placeholder="Username" required></div>
                <div class="input-group"><input type="email" name="email" placeholder="Email Address" required></div>
                <div class="input-group"><input type="text" name="contact" placeholder="Contact Number" oninput="validateNumberInput(this)" required></div>
                <div class="input-group"><input type="password" name="password" placeholder="Password" required></div>
                <div class="input-group"><input type="text" name="address" placeholder="Address" required></div>
                <div class="input-group"><input type="text" name="car_reg" placeholder="Car Registration Number" required></div>
                <div class="input-group"><input type="text" name="car_engine" placeholder="Car Engine Number" oninput="validateNumberInput(this)" required></div>
                <button type="submit">Register</button>
            </form>
            <div class="toggle-text">Already have an ID? <span onclick="toggleForms()">Sign In</span></div>
        </div>
    </div>

    <script>
        function toggleForms() {
            var loginDiv = document.getElementById('login-section');
            var registerDiv = document.getElementById('register-section');
            
            if (loginDiv.style.display === 'none') {
                loginDiv.style.display = 'block';
                registerDiv.style.display = 'none';
            } else {
                loginDiv.style.display = 'none';
                registerDiv.style.display = 'block';
            }
        }

        function validateNumberInput(inputField) {
            inputField.value = inputField.value.replace(/[^0-9]/g, '');
        }

    </script>

</body>
</html>