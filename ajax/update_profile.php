<?php
// ajax/update_profile.php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions_images.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'No autorizado.']);
    exit();
}

$userId = $_SESSION['user_id'];
$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$displayName = trim($_POST['display_name'] ?? '');

if (empty($username)) {
    echo json_encode(['success' => false, 'message' => 'El nombre de usuario no puede estar vacío.']);
    exit();
}

// 1. Fetch current user data and check for username uniqueness
$stmt = $pdo->prepare("SELECT id, avatar FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Usuario no encontrado.']);
    exit();
}

// Check if username is taken by another user
$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
$stmt->execute([$username, $userId]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Ese nombre de usuario ya está en uso.']);
    exit();
}

try {
    $pdo->beginTransaction();

    // 2. Handle Profile Picture Upload
    $newAvatar = $user['avatar'];
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['avatar']['tmp_name'];
        $fileName = $_FILES['avatar']['name'];
        $fileSize = $_FILES['avatar']['size'];
        $fileType = $_FILES['avatar']['type'];
        
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));
        
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($fileExtension, $allowedExtensions)) {
            if ($fileSize <= 1 * 1024 * 1024) { // 1MB Limit
                $newFileName = 'avatar_' . $userId . '_' . time() . '.' . $fileExtension;
                $uploadPath = '../uploads/avatars/' . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $uploadPath)) {
                    // Trigger async AVIF/WebP generation
                    process_image_background($uploadPath);

                    if (!empty($user['avatar'])) {
                        $oldAvatarPath = '../uploads/avatars/' . $user['avatar'];
                        if (file_exists($oldAvatarPath)) {
                            unlink($oldAvatarPath);
                        }
                    }
                    $newAvatar = $newFileName;
                } else {
                    throw new Exception('Error al mover el archivo subido.');
                }
            } else {
                throw new Exception('El archivo es demasiado grande (Máx 1MB).');
            }
        } else {
            throw new Exception('Extensión de archivo no permitida (Solo JPG, PNG, WEBP).');
        }
    }

    // 3. Update Username, Email, Display Name and Avatar
    $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, display_name = ?, avatar = ? WHERE id = ?");
    $stmt->execute([$username, $email, $displayName, $newAvatar, $userId]);

    // Update Session
    $_SESSION['username'] = $username;
    $_SESSION['email'] = $email;
    $_SESSION['display_name'] = $displayName;
    $_SESSION['avatar'] = $newAvatar;

    $pdo->commit();
    
    $avatarUrl = 'uploads/avatars/' . $newAvatar;
    $msg = ($newAvatar !== $user['avatar']) ? 'Imagen de perfil y datos actualizados.' : 'Perfil actualizado correctamente.';
    
    echo json_encode([
        'success' => true, 
        'message' => $msg,
        'avatar_url' => $avatarUrl
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
