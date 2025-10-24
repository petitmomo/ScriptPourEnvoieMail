<?php
// ----------------------
// 1️⃣ Headers CORS en premier
// ----------------------
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// ----------------------
// 2️⃣ Répondre aux préflight OPTIONS et sortir immédiatement
// ----------------------
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    echo json_encode(['status' => 'ok']);
    exit();
}

// ----------------------
// 3️⃣ Ensuite seulement, charger Dotenv et PHPMailer
// ----------------------
require __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Dotenv\Dotenv;

// Charger Dotenv uniquement si le fichier existe
$dotenvPath = __DIR__ . '/.env';
if (file_exists($dotenvPath)) {
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->load();
} else {
    echo json_encode(['status' => 'error', 'message' => '.env introuvable']);
    exit();
}

// ----------------------
// 4️⃣ Récupérer les variables d'environnement
// ----------------------
$emailUser = $_ENV['EMAIL_USER'] ?? '';
$emailAppPassword = $_ENV['EMAIL_APP_PASSWORD'] ?? '';
$destination = $_ENV['DESTINATION_EMAIL'] ?? '';

// ----------------------
// 5️⃣ Lire les données envoyées par le frontend
// ----------------------
$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Aucune donnée reçue']);
    exit();
}

// ----------------------
// 6️⃣ PHPMailer pour envoyer le mail
// ----------------------
try {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = $emailUser;
    $mail->Password   = $emailAppPassword;
    $mail->SMTPSecure = 'tls';
    $mail->Port       = 587;
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom($emailUser, 'Portfolio');
    $mail->addAddress($destination);

    $mail->isHTML(true);
    $mail->Subject = "Demande de service : " . htmlspecialchars($data['service']);
    $mail->Body = "
        <h2>Nouvelle demande de service</h2>
        <p><strong>Nom :</strong> {$data['nom']}</p>
        <p><strong>Téléphone :</strong> {$data['telephone']}</p>
        <p><strong>Email :</strong> {$data['email']}</p>
        <p><strong>Service :</strong> {$data['service']}</p>
        <p><strong>Description :</strong><br>" . nl2br(htmlspecialchars($data['description'])) . "</p>
    ";

    $mail->send();
    echo json_encode(['success' => true, 'message' => 'Demande envoyée avec succès ✅']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur PHPMailer: ' . $mail->ErrorInfo]);
}
