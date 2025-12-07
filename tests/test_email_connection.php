<?php
/**
 * Email Connection Test Script
 * Tests the SMTP configuration details extracted from EmailVerificationManager.php
 * independently to verify if emails can be actually sent.
 */

// Load Composer autoloader
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

echo "🚀 Starting Email Configuration Test...\n";
echo "======================================\n";

$mail = new PHPMailer(true);

try {
    // ---------------------------------------------------------
    // Configuration from functions/EmailVerificationManager.php
    // ---------------------------------------------------------
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'vb48gointomasterlevel@gmail.com';
    $mail->Password   = 'znou lgeq lvwh kwgm';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    // Enable Verbose Debug Output
    // 0 = off, 1 = client messages, 2 = client and server messages
    $mail->SMTPDebug = 2; 
    $mail->Debugoutput = function($str, $level) {
        echo "  [SMTP Debug] $str\n";
    };

    // Recipients
    $mail->setFrom('vb48gointomasterlevel@gmail.com', 'System Tester');
    // Sending to self for safety
    $testEmail = 'vb48gointomasterlevel@gmail.com'; 
    $mail->addAddress($testEmail, 'Test User');

    // Content
    $mail->isHTML(true);
    $mail->Subject = 'Test Email Connection';
    $mail->Body    = 'This is a test email to verify the SMTP connection settings are correct. Time: ' . date('Y-m-d H:i:s');
    $mail->AltBody = 'This is the plain text version of the test email.';

    echo "Attempting to connect to {$mail->Host}...\n";
    
    $mail->send();
    
    echo "\n✅ SUCCESS: Email sent successfully to $testEmail\n";
    echo "This confirms that your SMTP credentials (gmail) are working correctly.\n";

} catch (Exception $e) {
    echo "\n❌ FAILED: Email could not be sent.\n";
    echo "Mailer Error: {$mail->ErrorInfo}\n";
    
    // Common troubleshooting advice
    if (strpos($mail->ErrorInfo, 'Username and Password not accepted') !== false) {
        echo "\n💡 TIP: It looks like an Authentication Error.\n";
        echo "   - Check if your App Password is correct.\n";
        echo "   - Ensure 2-Factor Authentication is enabled on the Gmail account.\n";
    } elseif (strpos($mail->ErrorInfo, 'connect to') !== false) {
        echo "\n💡 TIP: Could not connect to host.\n";
        echo "   - Check your internet connection.\n";
        echo "   - Firewalls might be blocking port 587.\n";
    }
}
