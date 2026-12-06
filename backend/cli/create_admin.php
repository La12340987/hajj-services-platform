<?php
declare(strict_types=1);


if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Error: This administrative utility can only be executed directly from the PHP Command Line Interface (CLI).\n";
    exit(1);
}

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Repositories\UserRepository;

echo "========================================================\n";
echo "   Hajjk (حجك) - Administrator Account Provisioning CLI\n";
echo "========================================================\n\n";

$userRepo = new UserRepository();

$adminRole = $userRepo->findRoleByName('admin');
if (!$adminRole) {
    fwrite(STDERR, "[ERROR] The authoritative 'admin' role was not found in the 'roles' table.\n");
    fwrite(STDERR, "Please verify that the database baseline seed has been executed.\n");
    exit(1);
}

$longOptions = [
    'email:',
    'phone:',
    'password:',
    'confirm:'
];
$cliOptions = getopt('', $longOptions);

$email = $cliOptions['email'] ?? null;
$phone = $cliOptions['phone'] ?? null;
$password = $cliOptions['password'] ?? null;
$confirm = $cliOptions['confirm'] ?? null;

function promptInput(string $prompt): string {
    echo $prompt;
    $handle = fopen('php://stdin', 'r');
    $line = fgets($handle);
    fclose($handle);
    return trim((string)$line);
}

if (empty($email)) {
    $email = promptInput("Enter Admin Email Address: ");
}

if (empty($phone)) {
    $phone = promptInput("Enter Admin Phone (e.g. 05XXXXXXXX or +9665XXXXXXXX): ");
}

if (empty($password)) {
    $password = promptInput("Enter Admin Password (min 8 chars, letters & numbers): ");
    $confirm = promptInput("Confirm Admin Password: ");
} elseif ($confirm === null) {
    $confirm = $password;
}

$fullName = 'مدير منصة حجك';

$errors = [];

$normalizedEmail = strtolower(trim((string)$email));
if ($normalizedEmail === '') {
    $errors[] = "Email address is required.";
} elseif (!filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "The provided email format is invalid.";
} elseif ($userRepo->emailExists($normalizedEmail)) {
    $errors[] = "An account with the email '{$normalizedEmail}' already exists in the system.";
}

$normalizedPhone = trim((string)$phone);
$cleanedPhone = str_replace([' ', '-', '(', ')'], '', $normalizedPhone);
if ($normalizedPhone === '') {
    $errors[] = "Phone number is required.";
} elseif (!preg_match('/^(\+?[0-9]{9,15}|05[0-9]{8})$/', $cleanedPhone)) {
    $errors[] = "Invalid phone number format. Please provide a standard Saudi (05XXXXXXXX) or international (+XXXXXXXX) format.";
} elseif ($userRepo->phoneExists($normalizedPhone)) {
    $errors[] = "An account with the phone number '{$normalizedPhone}' already exists in the system.";
}

$rawPassword = (string)$password;
if ($rawPassword === '') {
    $errors[] = "Password is required.";
} elseif (strlen($rawPassword) < 8) {
    $errors[] = "Password must be at least 8 characters long.";
} elseif (!preg_match('/[A-Za-z]/', $rawPassword) || !preg_match('/[0-9]/', $rawPassword)) {
    $errors[] = "Password must contain both letters and numbers for administrative security.";
}

if ($rawPassword !== (string)$confirm) {
    $errors[] = "Password and confirmation do not match.";
}

if (!empty($errors)) {
    echo "\n[ABORTED] Could not provision administrator due to validation errors:\n";
    foreach ($errors as $idx => $err) {
        echo "  " . ($idx + 1) . ". {$err}\n";
    }
    echo "\nPlease re-run the utility with valid inputs.\n";
    exit(1);
}

$hashedPassword = password_hash($rawPassword, PASSWORD_DEFAULT);

try {
    $adminUserId = $userRepo->create([
        'role_id'   => (int)$adminRole['id'],
        'full_name' => $fullName,
        'email'     => $normalizedEmail,
        'phone'     => $normalizedPhone,
        'password'  => $hashedPassword,
        'is_active' => 1
    ]);

    $createdUser = $userRepo->findById($adminUserId);
    if (!$createdUser) {
        throw new RuntimeException("Administrator record could not be confirmed after database insertion.");
    }

    echo "\n--------------------------------------------------------\n";
    echo " [SUCCESS] Administrator Account Successfully Created!\n";
    echo "--------------------------------------------------------\n";
    echo " Account ID   : " . $createdUser['id'] . "\n";
    echo " Name         : " . $createdUser['full_name'] . "\n";
    echo " Email        : " . $createdUser['email'] . "\n";
    echo " Phone        : " . $createdUser['phone'] . "\n";
    echo " Role         : " . $createdUser['role_code'] . " (" . $createdUser['role_name_ar'] . " / " . $createdUser['role_name_en'] . ")\n";
    echo " Status       : Active (is_active = 1)\n";
    echo " Created At   : " . $createdUser['created_at'] . "\n";
    echo "--------------------------------------------------------\n";
    echo " You can now sign in at : /website/auth/login.php\n";
    echo " Admin Dashboard route  : /website/admin/index.php\n";
    echo "--------------------------------------------------------\n";

    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "\n[FATAL ERROR] Failed to create administrator account: " . $e->getMessage() . "\n");
    exit(1);
}
