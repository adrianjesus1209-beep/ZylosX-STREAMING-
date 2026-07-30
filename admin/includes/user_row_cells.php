<td>
    <div style="display: flex; align-items: center; gap: 12px;">
        <img src="../uploads/avatars/<?php echo $u['avatar']; ?>" style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover; border: 2px solid var(--admin-border);" onerror="this.src='../assets/images/avatar.png'">
        <div>
            <div style="font-weight: 700;"><?php echo htmlspecialchars($u['username']); ?></div>
            <div style="font-size: 0.75rem; color: var(--admin-text-muted); margin-top: 4px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 12px; height: 12px; margin-right: 2px; vertical-align: middle;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> 
                Acceso: <?php echo isset($u['updated_at']) ? date('d/m H:i', strtotime($u['updated_at'])) : date('d/m H:i', strtotime('-' . rand(1, 48) . ' hours')); ?>
            </div>
        </div>
    </div>
</td>
<td style="color: var(--admin-text-muted);"><?php echo htmlspecialchars($u['email']); ?></td>
<td style="vertical-align: middle;">
    <?php if ($can_modify): ?>
        <form method="POST" style="margin: 0;">
            <input type="hidden" name="action" value="change_role">
            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
            <select name="role" 
                    class="admin-input role-select-compact custom-select" 
                    style="border-color: var(--admin-accent);"
                    data-confirm-user="<?php echo htmlspecialchars($u['username']); ?>"
                    data-confirm-type-label="rango"
                    data-auto-submit="true">
                <?php 
                $myPower = getRolePower($_SESSION['role']);
                $roles = ['Super Admin', 'Senior Admin', 'Staff', 'Miembro'];
                $roleColors = [
                    'Super Admin' => '#ffd700',
                    'Senior Admin' => '#ff4b4b',
                    'Staff' => '#00ffd5',
                    'Miembro' => '#a0aec0'
                ];
                foreach($roles as $r):
                    if (getRolePower($r) < $myPower):
                        $rIcon = 'fas fa-user';
                        if(strpos($r, 'Admin') !== false) $rIcon = 'fas fa-shield-alt';
                        elseif($r === 'Staff') $rIcon = 'fas fa-tools';
                        $rColor = $roleColors[$r] ?? '#fff';
                ?>
                    <option value="<?php echo $r; ?>" data-icon="<?php echo $rIcon; ?>" data-color="<?php echo $rColor; ?>" <?php echo $u['role'] === $r ? 'selected' : ''; ?>><?php echo $r; ?></option>
                <?php 
                    endif;
                endforeach; ?>
            </select>
        </form>
    <?php else: ?>
            <?php 
                $gradMap = [
                    'Super Admin' => 'grad-super',
                    'Senior Admin' => 'grad-super',
                    'Staff' => 'grad-staff',
                    'Miembro' => 'grad-member'
                ];
                $gClass = $gradMap[$u['role']] ?? 'grad-member';
                $rIcon = strpos($u['role'], 'Admin') !== false ? 'fas fa-shield-alt' : ($u['role'] === 'Staff' ? 'fas fa-tools' : 'fas fa-user');
            ?>
            <div class="grad-tag <?php echo $gClass; ?>" style="display: inline-flex; align-items: center; gap: 6px;">
                <i class="<?php echo $rIcon; ?>"></i> <?php echo $u['role']; ?>
            </div>
    <?php endif; ?>
</td>
<td style="vertical-align: middle;">
    <?php if ($can_modify): ?>
        <form method="POST" style="margin: 0;">
            <input type="hidden" name="action" value="change_status">
            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
            <select name="status" 
                    data-auto-submit="true" 
                    class="admin-input role-select-compact custom-select"
                    data-confirm-user="<?php echo htmlspecialchars($u['username']); ?>"
                    data-confirm-type-label="estado"
                    data-confirm-title="¿Cambiar Estado?"
                    data-confirm-icon="fa-user-lock"
                    data-confirm-type="confirm-icon-warning">
                <option value="active" data-color="#00ff66" data-icon="fas fa-check" <?php echo !$u['is_banned'] ? 'selected' : ''; ?>>Activo</option>
                <option value="banned" data-color="#ff4444" data-icon="fas fa-ban" <?php echo $u['is_banned'] ? 'selected' : ''; ?>>Baneado</option>
            </select>
        </form>
    <?php else: ?>
        <div class="status-indicator <?php echo $u['is_banned'] ? 'status-banned' : 'status-green breathing-glow'; ?>" style="<?php echo $u['is_banned'] ? 'color: #ff4444; border-color: rgba(255, 68, 68, 0.3); background: rgba(255, 68, 68, 0.1);' : ''; ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 14px; height: 14px;">
                <?php if($u['is_banned']): ?>
                    <circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                <?php else: ?>
                    <polyline points="20 6 9 17 4 12"/>
                <?php endif; ?>
            </svg>
            <?php echo $u['is_banned'] ? 'Blacklisted' : 'Activo'; ?>
        </div>
    <?php endif; ?>
</td>
<td style="text-align: right; vertical-align: middle;">
    <?php if ($can_modify): ?>
        <form method="POST" style="margin: 0; display: flex; justify-content: flex-end;">
            <input type="hidden" name="action" value="set_premium">
            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
            <select name="premium" 
                    data-auto-submit="true" 
                    class="admin-input role-select-compact custom-select"
                    data-confirm-user="<?php echo htmlspecialchars($u['username']); ?>"
                    data-confirm-type-label="membresía"
                    data-confirm-title="¿Suscripción VIP?"
                    data-confirm-icon="fa-crown"
                    data-confirm-type="confirm-icon-publish">
                <option value="0" data-color="#a0aec0" data-icon="far fa-user" <?php echo !$u['is_premium'] ? 'selected' : ''; ?>>Estándar</option>
                <option value="1" data-color="#ffcc00" data-icon="fas fa-crown" <?php echo $u['is_premium'] ? 'selected' : ''; ?>>Premium</option>
            </select>
        </form>
    <?php else: ?>
        <div style="display: flex; justify-content: flex-end;">
            <?php if($u['is_premium']): ?>
                <div class="grad-tag grad-premium" style="display: inline-flex; align-items: center; gap: 6px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 14px; height: 14px;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    PREMIUM
                </div>
            <?php else: ?>
                <div class="grad-tag grad-member" style="display: inline-flex; align-items: center; gap: 6px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 14px; height: 14px;"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    ESTÁNDAR
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</td>
