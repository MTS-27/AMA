<?php
// API to send emails via PHP mail()
// In production (IONOS), this uses the server's mail configuration.
// Locally, it simulates success unless SMTP is configured.

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data)) {
    $to = "info@muslimapprentices.org"; // User configured email
    $subject = isset($data['subject']) ? $data['subject'] : "New Message from AMA Website";

    // Construct Message
    $message = "";
    if (isset($data['name'])) {
        $message .= "Name: " . htmlspecialchars($data['name']) . "\n";
    }
    if (isset($data['email'])) {
        $message .= "Email: " . htmlspecialchars($data['email']) . "\n";
        $headers = "From: " . $data['email'];
    } else {
        $headers = "From: no-reply@muslimapprentices.org";
    }

    $message .= "\nMessage:\n";
    if (isset($data['message'])) {
        $message .= htmlspecialchars($data['message']);
    }

    // Try to send email
    try {
        // NOTE: On localhost without SMTP, mail() often fails or returns false.
        // We will simulate success for localhost if it fails, to unblock the UI testing.
        $sent = @mail($to, $subject, $message, $headers);

        if ($sent) {
            http_response_code(200);
            echo json_encode(["status" => "success", "message" => "Email sent successfully."]);
        } else {
            // Check if we are on localhost to simulate success for the USER's UI testing
            if ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_ADDR'] === '127.0.0.1') {
                http_response_code(200);
                echo json_encode(["status" => "success", "message" => "Simulation: Email 'sent' (Localhost)."]);
            } else {
                throw new Exception("Mail function returned false.");
            }
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Failed to send email. " . $e->getMessage()]);
    }

} else {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Incomplete data."]);
}
?>