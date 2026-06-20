<?php
session_start();

$valid_username = "admin";
$valid_password = "admin";

$error = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if ($username == $valid_username && $password == $valid_password) {
        $_SESSION['loggedin'] = true;
        $_SESSION['username'] = $username;
        header("Location: home.php"); 
        exit;
    } else {
        $error = "Username atau password salah.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@100..900&display=swap">
    <title>Login page</title>
    <style>
        * {
            font-family: "Montserrat";
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #373A40;
            margin: 0;
            padding: 0;
        }

        .wrapper {
            display: flex;
            justify-content: center;
            align-items: center; 
            height: 80vh;
        }

        .navbar {
            background-color: #EEEEEE;
            display: flex;
            padding: 10px 20px;
            color: #373A40;
            text-align: center;
            font-family: 'Roboto', sans-serif; 
        }

        .navbar svg {
            margin-right: 10px;
            width: 3%;
            margin-left: 15px;
        }

        .main-container {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 50px;
        }

        .login-container {
            width: 100%;
            height: 380px;
            padding: 20px;
            background-color: #fff;
            border-radius: 20px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .login-container label {
            display: block;
            margin-bottom: 8px;
            font-size: 1.5em; 
        }

        .login-container h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
            font-size: 2em; 
        }

        form {
            text-align: center;
            margin-right: 20px;
        }

        label {
            display: block;
            margin-bottom: 10px;
            color: #555;
        }

        .form-admin {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .form-admin input {
            width: 80%;
            height: 40px; 
            padding: 10px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 20px;
            color: #333;
            font-size: 1.2em; 
        }

        input[type="submit"] {
            width: 85%;
            height: 50px; 
            padding: 10px;
            background-color: #007bff;
            color: #fff;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            font-size: 1.5em; 
        }

        input[type="submit"]:hover {
            background-color: #0056b3;
        }

        .error {
            color: red;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><!--!Font Awesome Free 6.5.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M160 80c0-26.5 21.5-48 48-48h32c26.5 0 48 21.5 48 48V432c0 26.5-21.5 48-48 48H208c-26.5 0-48-21.5-48-48V80zM0 272c0-26.5 21.5-48 48-48H80c26.5 0 48 21.5 48 48V432c0 26.5-21.5 48-48 48H48c-26.5 0-48-21.5-48-48V272zM368 96h32c26.5 0 48 21.5 48 48V432c0 26.5-21.5 48-48 48H368c-26.5 0-48-21.5-48-48V144c0-26.5 21.5-48 48-48z"/></svg>
        <h1>Superstore Analysis</h1>
    </div>
    <div class="wrapper">
        <div class="main-container">
            <div class="login-container">
                <h2>Login Account</h2>
                <?php if (!empty($error)): ?>
                <p class="error"><?php echo $error; ?></p>
                <?php endif; ?>
                <div class="form-admin">
                    <form method="post" action="">
                        <input type="text" id="username" name="username" placeholder="Username">
                        <input type="password" id="password" name="password" placeholder="Password">
                        <input type="submit" value="Login">
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
