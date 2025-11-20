<?php
// pages/verify.php
session_start();
// The Student class extends Database, so including Student.php is usually enough
require_once '../classes/Student.php'; 

// Instantiate Student to access the database connection
$student_db = new Student();
$db_conn = $student_db->connect(); // Assuming connect() returns the PDO/MySQLi connection

if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];

    try {
        // 1. Find the user with the token
        // We use is_verified = 0 and the token to prevent verified accounts from being re-verified
        $sql = "SELECT id FROM users WHERE verification_token = :token AND is_verified = 0";
        $stmt = $db_conn->prepare($sql);
        $stmt->bindParam(":token", $token);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $user_id = $user['id'];
            
            // 2. Verify the account: set is_verified = 1 and clear the token
            $update_sql = "UPDATE users SET is_verified = 1, verification_token = NULL WHERE id = :id";
            $update_stmt = $db_conn->prepare($update_sql);
            $update_stmt->bindParam(":id", $user_id);

            if ($update_stmt->execute()) {
                $_SESSION['flash_message'] = ['type' => 'success', 'content' => "✅ Success! Your account has been verified. You may now log in."];
            } else {
                $_SESSION['flash_message'] = ['type' => 'error', 'content' => "❌ Verification failed due to a database error. Please contact support."];
            }
        } else {
            // Token is invalid, expired, or user is already verified
            $_SESSION['flash_message'] = ['type' => 'warning', 'content' => "⚠️ Invalid verification link. The link may have expired or your account is already verified."];
        }
    } catch (PDOException $e) {
        // Log error and set generic message
        error_log("Verification Error: " . $e->getMessage());
        $_SESSION['flash_message'] = ['type' => 'error', 'content' => "❌ A server error occurred during verification."];
    }
} else {
    $_SESSION['flash_message'] = ['type' => 'error', 'content' => "❌ No verification token provided."];
}

// Redirect to the login page after processing
header("Location: login.php");
exit;
?>