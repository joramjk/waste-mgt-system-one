<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}
include('../db_connect.php');

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = intval($_POST['request_id']);
    $amount = floatval($_POST['amount']);
    $method = $conn->real_escape_string($_POST['method']);
    $transaction = $conn->real_escape_string($_POST['reference']);

    if ($amount <= 0 || $request_id <= 0) {
        header("Location: payment.php?error=1");
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO payments (user_id, request_id, amount, payment_method, payment_status, transaction_id) VALUES (?, ?, ?, ?, 'Paid', ?)");
    $stmt->bind_param("iidss", $user_id, $request_id, $amount, $method, $transaction);

    if ($stmt->execute()) {
        // Update waste request status
        $conn->query("UPDATE waste_requests SET status='Paid' WHERE request_id=$request_id");
        header("Location: payment.php?success=1");
    } else {
        header("Location: payment.php?error=1");
    }
    $stmt->close();
}
?>
