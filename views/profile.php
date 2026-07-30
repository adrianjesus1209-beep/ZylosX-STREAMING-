<?php
// views/profile.php
requireLogin();

$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT avatar, username, display_name, email, role FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    echo "<p>Error: Usuario no encontrado.</p>";
    return;
}

$defaultAvatar = 'assets/images/avatar.png';
$avatarPath = get_avatar_url($userId, $user['avatar']);
?>
<!-- Cropper.js -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>

<!-- Cropping Modal -->
<div id="cropper-overlay" class="overlay-container" style="z-index: 2000;">
    <div class="overlay-content cropping-modal-box">
        <div class="login-header">
            <h2>Recortar Imagen</h2>
            <button class="close-overlay" onclick="closeCropper()">&times;</button>
        </div>
        <div class="cropping-body">
            <div class="img-container">
                <img id="cropper-image" src="">
            </div>
            <div class="cropping-actions">
                <button type="button" class="btn-cancel" onclick="closeCropper()">Cancelar</button>
                <button type="button" class="btn-crop-confirm" onclick="applyCrop()">Aplicar Recorte</button>
            </div>
        </div>
    </div>
</div>

<section class="profile-section">
    <div class="profile-header">

        <h1>Mi Cuenta</h1>
        <div class="profile-tabs-v2">
            <button class="tab-btn-v2 active" data-tab="datos">Datos</button>
            <button class="tab-btn-v2" data-tab="password">Contraseña</button>
        </div>
    </div>

    <div id="datos" class="tab-content-v2 active">
        <!-- Contenido de Datos (ya existente) -->
        <div class="edit-profile-wrapper">
            <h2 class="edit-title">Editar perfil</h2>
            
            <div class="avatar-upload-horizontal">
                <div class="avatar-wrapper-v2">
                    <?php 
                    $isPlaceholder = $avatarPath === $defaultAvatar;
                    $isDataUri = strpos($avatarPath, 'data:image') === 0;
                    $finalAvatarSrc = $avatarPath . ($isDataUri ? '' : '?t=' . time());
                    ?>
                    <div id="default-avatar-placeholder" class="default-avatar-icon" style="font-size: 3.5rem; <?php echo ($isPlaceholder ? '' : 'display:none;'); ?>">
                        <i class="fas fa-user"></i>
                    </div>
                    <?php echo render_picture($finalAvatarSrc, 'Avatar Profile', '', 'profile-preview', ($isPlaceholder ? 'display:none;' : '')); ?>
                    <label for="avatar-input" class="edit-icon-v2"><i class="fas fa-pencil-alt"></i></label>
                    <input type="file" id="avatar-input" hidden accept="image/*" onchange="previewImage(this)">
                </div>
                <div class="upload-text">
                    <p class="upload-title">Subir foto de perfil</p>
                    <p class="upload-hint">Solo imágenes, máximo 1 MB</p>
                </div>
            </div>

            <form id="profile-form" onsubmit="handleUpdateProfile(event)" class="modern-profile-form">
                <div class="form-group-v2">
                    <label>Nombre de usuario</label>
                    <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" placeholder="Nombre de usuario">
                </div>
                
                <div class="form-group-v2">
                    <label>Nombre para mostrar</label>
                    <input type="text" name="display_name" value="<?php echo htmlspecialchars($user['display_name'] ?? ''); ?>" placeholder="Tu nombre público">
                </div>

                <div class="form-group-v2">
                    <label>Correo electrónico</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" placeholder="adrianjesus1209@gmail.com">
                    <p class="form-help">Si cambias tu correo, recibirás un nuevo correo de verificación.</p>
                </div>

                <div id="profile-message" class="login-feedback"></div>

                <button type="submit" class="btn-update-profile">Actualizar Perfil</button>
            </form>

            <?php if (isset($user['role']) && strpos($user['role'], 'Admin') !== false): ?>
            <div style="margin-top: 2.5rem; padding-top: 2rem; border-top: 1px solid rgba(255, 255, 255, 0.05);">
                <a href="admin/index.php" class="btn-update-profile" style="display: block; text-align: center; background: linear-gradient(135deg, #ff416c, #ff4b2b); text-decoration: none; box-shadow: 0 4px 15px rgba(255, 65, 108, 0.4);">
                    <i class="fas fa-shield-alt" style="margin-right: 8px;"></i> Entrar al Panel de Administración
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="password" class="tab-content-v2">
        <div class="edit-profile-wrapper">
            <h2 class="edit-title">Cambiar contraseña</h2>
            <p style="color: #8b949e; margin-bottom: 2rem; font-size: 0.9rem;">Protege tu cuenta con una contraseña segura de al menos 8 caracteres.</p>

            <form id="password-form" onsubmit="handleUpdatePassword(event)" class="modern-profile-form">
                <div class="form-group-v2">
                    <label>Contraseña actual</label>
                    <div class="password-wrapper-v2">
                        <input type="password" name="current_password" id="current-password" required placeholder="••••••••">
                        <i class="far fa-eye-slash toggle-password-v2" onclick="togglePasswordVisibility('current-password', this)"></i>
                    </div>
                </div>
                
                <div class="form-group-v2">
                    <label>Nueva contraseña</label>
                    <div class="password-wrapper-v2">
                        <input type="password" name="new_password" id="new-password" required placeholder="Mínimo 8 caracteres">
                        <i class="far fa-eye-slash toggle-password-v2" onclick="togglePasswordVisibility('new-password', this)"></i>
                    </div>
                </div>

                <div class="form-group-v2">
                    <label>Confirmar nueva contraseña</label>
                    <div class="password-wrapper-v2">
                        <input type="password" name="confirm_password" id="confirm-password" required placeholder="Repite la nueva contraseña">
                        <i class="far fa-eye-slash toggle-password-v2" onclick="togglePasswordVisibility('confirm-password', this)"></i>
                    </div>
                </div>

                <div id="password-message" class="login-feedback"></div>

                <button type="submit" class="btn-update-profile">Actualizar Contraseña</button>
            </form>
        </div>
    </div>
</section>



<script>
let cropper = null;
let croppedBlob = null;

function previewImage(input) {
    const msgEl = document.getElementById('profile-message');
    msgEl.className = 'login-feedback';
    msgEl.innerHTML = '';

    if (input.files && input.files[0]) {
        const file = input.files[0];
        
        // 1. Validate Type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            msgEl.textContent = 'Formato no permitido. Usa JPG, PNG o WEBP.';
            msgEl.classList.add('error');
            input.value = '';
            return;
        }

        // 2. Validate Size (1MB)
        if (file.size > 1 * 1024 * 1024) {
            msgEl.textContent = 'La imagen es muy pesada (máximo 1MB).';
            msgEl.classList.add('error');
            input.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            const cropperImg = document.getElementById('cropper-image');
            cropperImg.src = e.target.result;
            
            // Open Modal
            document.getElementById('cropper-overlay').style.display = 'flex';
            
            // Init Cropper
            if (cropper) cropper.destroy();
            cropper = new Cropper(cropperImg, {
                aspectRatio: 1, // Circular avatars are usually 1:1
                viewMode: 1,
                dragMode: 'move',
                autoCropArea: 1,
                restore: false,
                guides: false,
                center: false,
                highlight: false,
                cropBoxMovable: true,
                cropBoxResizable: true,
                toggleDragModeOnDblclick: false,
            });
        };
        reader.readAsDataURL(file);
    }
}

function closeCropper() {
    document.getElementById('cropper-overlay').style.display = 'none';
    if (cropper) cropper.destroy();
    document.getElementById('avatar-input').value = '';
}

function applyCrop() {
    if (!cropper) return;
    
    // Get cropped canvas
    const canvas = cropper.getCroppedCanvas({
        width: 400, // Reasonable size for profile pic
        height: 400,
        imageSmoothingEnabled: true,
        imageSmoothingQuality: 'high',
    });
    
    // Preview locally
    const previewImg = document.getElementById('profile-preview');
    const placeholder = document.getElementById('default-avatar-placeholder');
    if (previewImg) {
        previewImg.src = canvas.toDataURL('image/jpeg', 0.9);
        previewImg.style.display = 'block';
    }
    if (placeholder) {
        placeholder.style.display = 'none';
    }
    
    // Store as blob for upload
    canvas.toBlob((blob) => {
        croppedBlob = blob;
        document.getElementById('cropper-overlay').style.display = 'none';
        if (cropper) cropper.destroy();
    }, 'image/jpeg', 0.9);
}

async function handleUpdateProfile(e) {
    e.preventDefault();
    const form = e.target;
    const msgEl = document.getElementById('profile-message');
    const submitBtn = form.querySelector('.btn-update-profile');
    
    msgEl.className = 'login-feedback';
    msgEl.innerHTML = '';
    submitBtn.disabled = true;
    submitBtn.classList.add('saving');
    const originalText = 'Actualizar Perfil';
    submitBtn.textContent = 'Actualizando...';

    const formData = new FormData(form);
    
    // Use cropped blob if available
    if (croppedBlob) {
        formData.append('avatar', croppedBlob, 'profile_pic.jpg');
    }

    try {
        const response = await fetch('ajax/update_profile.php', {
            method: 'POST',
            body: formData
        });
        
        const text = await response.text();
        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            throw new Error('Error en la respuesta del servidor.');
        }

        if (data.success) {
            msgEl.textContent = data.message;
            msgEl.classList.add('success');
            
            // Reset blob after success
            croppedBlob = null;
            
            // Success animation on button
            submitBtn.textContent = '¡Hecho! ✓';
            submitBtn.classList.remove('saving');
            submitBtn.classList.add('success-state');
            
            // Update other avatars in UI
            const headerAvatars = document.querySelectorAll('.header-avatar-v2, .menu-avatar-v2');
            headerAvatars.forEach(img => {
                if (data.avatar_url) {
                    img.src = data.avatar_url + '?t=' + new Date().getTime();
                }
            });

            // Update header display name
            const headerNameEl = document.getElementById('header-display-name-v2');
            if (headerNameEl) {
                headerNameEl.textContent = formData.get('display_name') || formData.get('username') || 'Usuario';
            }

            setTimeout(() => {
                submitBtn.classList.remove('success-state');
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }, 3000);

        } else {
            msgEl.textContent = data.message;
            msgEl.classList.add('error');
            submitBtn.disabled = false;
            submitBtn.classList.remove('saving');
            submitBtn.textContent = originalText;
        }
    } catch (err) {
        msgEl.textContent = err.message || 'Error de conexión.';
        msgEl.classList.add('error');
        submitBtn.disabled = false;
        submitBtn.classList.remove('saving');
        submitBtn.textContent = originalText;
    }
}

// Tab Switching logic
document.querySelectorAll('.tab-btn-v2').forEach(btn => {
    btn.addEventListener('click', () => {
        const target = btn.getAttribute('data-tab');
        
        // Buttons
        document.querySelectorAll('.tab-btn-v2').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        
        // Content
        document.querySelectorAll('.tab-content-v2').forEach(c => c.classList.remove('active'));
        document.getElementById(target).classList.add('active');
    });
});

async function handleUpdatePassword(e) {
    e.preventDefault();
    const form = e.target;
    const msgEl = document.getElementById('password-message');
    const submitBtn = form.querySelector('.btn-update-profile');
    
    msgEl.className = 'login-feedback';
    msgEl.innerHTML = '';
    
    // Quick validation
    const newPass = form.new_password.value;
    const confirmPass = form.confirm_password.value;
    
    if (newPass.length < 8) {
        msgEl.textContent = 'La nueva contraseña debe tener al menos 8 caracteres.';
        msgEl.classList.add('error');
        return;
    }
    
    if (newPass !== confirmPass) {
        msgEl.textContent = 'Las contraseñas nuevas no coinciden.';
        msgEl.classList.add('error');
        return;
    }

    submitBtn.disabled = true;
    submitBtn.classList.add('saving');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'Procesando...';

    const formData = new FormData(form);

    try {
        const response = await fetch('ajax/update_password.php', {
            method: 'POST',
            body: formData
        });
        
        const text = await response.text();
        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            throw new Error('Error en la respuesta del servidor.');
        }

        if (data.success) {
            msgEl.textContent = data.message;
            msgEl.classList.add('success');
            form.reset();
            
            submitBtn.textContent = '¡Hecho! ✓';
            submitBtn.classList.remove('saving');
            submitBtn.classList.add('success-state');
            
            setTimeout(() => {
                submitBtn.classList.remove('success-state');
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }, 3000);
        } else {
            msgEl.textContent = data.message;
            msgEl.classList.add('error');
            submitBtn.disabled = false;
            submitBtn.classList.remove('saving');
            submitBtn.textContent = originalText;
        }
    } catch (err) {
        msgEl.textContent = err.message || 'Error de conexión.';
        msgEl.classList.add('error');
        submitBtn.disabled = false;
        submitBtn.classList.remove('saving');
        submitBtn.textContent = originalText;
    }
}
</script>
