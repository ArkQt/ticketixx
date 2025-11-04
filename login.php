<?php
session_start();
require_once 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Only access $_POST when the form is submitted
    $input = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = $_POST['password'] ?? '';

    $conn = getDBConnection();

    if (!filter_var($input, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } else {
        // Use prepared statement to query by email
        $stmt = $conn->prepare("SELECT * FROM USER_ACCOUNT WHERE email = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $input);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();

                // Compare passwords using password_verify for hashed passwords
                if (password_verify($password, $row['user_password'])) {
                    // Ensure email verified
                    $verifyStmt = $conn->prepare("SELECT 1 FROM email_verifications WHERE acc_id = ? AND used_at IS NOT NULL ORDER BY used_at DESC LIMIT 1");
                    if ($verifyStmt) {
                        $verifyStmt->bind_param("i", $row['acc_id']);
                        $verifyStmt->execute();
                        $verifiedRes = $verifyStmt->get_result();
                        $isVerified = $verifiedRes && $verifiedRes->num_rows > 0;
                        $verifyStmt->close();
                    } else {
                        $isVerified = false;
                    }

                    if (!$isVerified) {
                        $error_message = "Please verify your email before logging in. Check your inbox.";
                    } else {
                    // Set session variables
                    $_SESSION['user_id'] = $row['acc_id'];
                    $_SESSION['user_name'] = $row['fullName'];
                    $_SESSION['logged_in'] = true;

                    // Update user status to online
                    $update_query = "UPDATE USER_ACCOUNT SET user_status = 'online' WHERE acc_id = " . (int)$row['acc_id'];
                    $conn->query($update_query);

                    // Redirect to homepage
                    header("Location: TICKETIX NI CLAIRE.php");
                    exit();
                    }
                } else {
                    $error_message = "Invalid password.";
                }
            } else {
                $error_message = "No user found.";
            }

            $stmt->close();
        } else {
            $error_message = "Login error. Please try again later.";
        }
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" type="image/png" href="brand x.png">

  <title>Login - Ticketix</title>
  <style>
    body {
      background-color: black;
      color: white;
      font-family: 'Montserrat', Helvetica, sans-serif;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      height: 100vh;
      margin: 0;
    }

    h2 {
      margin-bottom: 20px;
      color: white;
    }

    form {
      display: flex;
      flex-direction: column;
      background: linear-gradient(to bottom, #00BFFF, #3C50B2);
      padding: 30px;
      border-radius: 10px;
      width: 300px;
    }

    input {
      margin: 10px 0;
      padding: 10px;
      border: none;
      border-radius: 5px;
    }

    button {
      padding: 10px;
      background-color: #00BFFF;
      border: none;
      border-radius: 5px;
      font-weight: bold;
      cursor: pointer;
    }

    button:hover {
      background-color: #3C50B2;
    }

    a {
      color: white;
      text-decoration: none;
      text-align: center;
      margin-top: 10px;
    }

    a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <h2>Login to Ticketix</h2>
  <?php if (isset($error_message)): ?>
    <div style="color: red; text-align: center; margin-bottom: 10px;"><?php echo $error_message; ?></div>
  <?php endif; ?>
  <form action="login.php" method="POST">
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit">Login</button>
    <a href="signup.html">Don't have an account? Sign up</a>
    <a href="forgotpassword.php">Forgot Password</a>
    <a href="TICKETIX NI CLAIRE.php">Back to Home</a>
  </form>
</body>
</html>
