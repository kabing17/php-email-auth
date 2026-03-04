<?php
require_once __DIR__ . '/../db.php';
require __DIR__ . '/../../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
class User {
 private $conn;
 public function __construct($conn) {
 $this->conn = $conn;
 }
 /* REGISTER USER */
 public function register($email, $password) {
 $stmt = $this->conn->prepare("SELECT id FROM users WHERE email = ?");
 $stmt->bind_param("s", $email);
 $stmt->execute();
 $stmt->store_result();
 if ($stmt->num_rows > 0) {
 return "Email already registered!";
 }
 $stmt->close();
 $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
 $verificationCode = bin2hex(random_bytes(16));
 $stmt = $this->conn->prepare(
 "INSERT INTO users (email, password, verification_code, is_verified)
 VALUES (?, ?, ?, 0)"
 );
 $stmt->bind_param("sss", $email, $hashedPassword, $verificationCode);
 if ($stmt->execute()) {
 $mail = new PHPMailer(true);
 try {
 $mail->isSMTP();
 $mail->Host = 'smtp.gmail.com';
 $mail->SMTPAuth = true;
 $mail->Username = 'mariannepantinople45@gmail.com';
 $mail->Password = 'exlf vtqs pytr kfcz';
 $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
 $mail->Port = 587;
 $mail->setFrom('mariannepantinople45@gmail.com', 'Email Auth System');
 $mail->addAddress($email);
 $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
 $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
 $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
 $basePath = $basePath === '/' ? '' : $basePath;
 $verificationLink = "{$scheme}://{$host}{$basePath}/index.php?action=verify&code={$verificationCode}";
 $mail->isHTML(true);
 $mail->Subject = 'Verify Your Email';
 $mail->Body = "
 <h3>Email Verification</h3>
 <p>Click below to verify your account:</p>
 <a href='$verificationLink'>Verify Account</a>
 ";
 $mail->send();
 return true;
 } catch (Exception $e) {
 return "Mailer Error: {$mail->ErrorInfo}";
 }
 }
 return "Registration failed.";
 }
 /* VERIFY ACCOUNT */
 public function verify($code) {
 $stmt = $this->conn->prepare(
 "UPDATE users SET is_verified = 1 WHERE verification_code = ?"
 );
 $stmt->bind_param("s", $code);
 if ($stmt->execute() && $stmt->affected_rows > 0) {
 return true;
 }
 return false;
 }
 /* LOGIN USER */
 public function login($email, $password) {
 $stmt = $this->conn->prepare("SELECT * FROM users WHERE email = ?");
 $stmt->bind_param("s", $email);
 $stmt->execute();
 $result = $stmt->get_result();
 if ($result->num_rows === 1) {
 $user = $result->fetch_assoc();
 if (password_verify($password, $user['password'])) {
    if ($user['is_verified'] == 1) {
 return $user;
 } else {
 return "Please verify your email first.";
 }
 } else {
 return "Incorrect password.";
 }
 }
 return "Email not found.";
 }
}
?>


