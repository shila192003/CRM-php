<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teamleader') {
    header('Location: teamleader_login.php');
    exit;
}

$message = '';

if (isset($_POST['upload']) && isset($_FILES['csv_file'])) {
    if ($_FILES['csv_file']['error'] == 0) {
        $file = $_FILES['csv_file']['tmp_name'];
        
        if (($handle = fopen($file, "r")) !== FALSE) {
            $count = 0;
            $skipped = 0;
            
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if (count($data) >= 8 && !empty(trim($data[0]))) {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO applications (application_id, location, card_type, income, data_type, language, name, phone_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([
                            trim($data[0]),
                            trim($data[1]),
                            trim($data[2]),
                            trim($data[3]),
                            trim($data[4]),
                            trim($data[5]),
                            trim($data[6]),
                            trim($data[7])
                        ]);
                        $count++;
                    } catch(Exception $e) {
                        $skipped++;
                    }
                } else {
                    $skipped++;
                }
            }
            fclose($handle);
            
            $message = "Upload completed successfully! $count records added";
            if ($skipped > 0) {
                $message .= ", $skipped records skipped";
            }
        } else {
            $message = "Error: Could not read file";
        }
    } else {
        $message = "Error: File upload failed";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Upload Data</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div style="padding: 20px;">
        <h2>Upload CSV Data</h2>
        
        <?php if ($message): ?>
            <div class="<?= strpos($message, 'Error') === 0 ? 'error' : 'success' ?>">
                <?= $message ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <p><strong>CSV Format:</strong> ApplicationID, Location, CardType, Income, DataType, Language, Name, PhoneNumber</p>
            <p><strong>Example:</strong> APP001, Mumbai, Credit, 50000, Lead, English, John Doe, 9876543210</p>
            
            <input type="file" name="csv_file" accept=".csv" required style="margin: 10px 0;">
            <br>
            <button type="submit" name="upload" class="login-btn">Upload Data</button>
        </form>
    </div>
</body>
</html>