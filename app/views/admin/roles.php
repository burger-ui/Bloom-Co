<?php
$e = static fn($v): string => siteEscape((string)$v);
$user = $_SESSION['bloomco_user'] ?? [];
$initial = mb_strtoupper(mb_substr((string)($user['name'] ?? 'A'),0,1,'UTF-8'),'UTF-8');
$csrfField = '<input type="hidden" name="csrf" value="'.$e($csrf).'" />';
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin &amp; User Roles — BloomCo</title>
<?php renderStorefrontHead(false); ?>
<link rel="stylesheet" href="<?= storeAsset('assets/css/admin-products.css') ?>">
<link rel="stylesheet" href="<?= storeAsset('assets/css/admin-manage.css') ?>">
<link rel="stylesheet" href="<?= storeAsset('assets/css/admin-dashboard.css') ?>">
<link rel="stylesheet" href="<?= storeAsset('assets/css/admin-roles.css') ?>">
</head>
<body class="ap-body">
<div class="ap-shell">
<?php renderAdminSidebar('roles'); ?>
<main class="ap-main ad-scope roles-page" id="main">
<header class="ap-topbar"><div class="ap-user"><span class="ap-avatar"><?= $e($initial) ?></span><span><?= $e($user['name'] ?? 'Admin') ?></span></div></header>
<div class="roles-content">
<?php if ($notice): ?><p class="ap-alert ap-alert-ok" role="status"><?= $e($notice) ?></p><?php endif; ?>
<?php if ($error): ?><p class="ap-alert ap-alert-error" role="alert"><?= $e($error) ?></p><?php endif; ?>
<section class="roles-section" aria-labelledby="accountsTitle">
<div class="roles-section-head"><div><h1 id="accountsTitle">Admin Accounts</h1><p>Manage administrator accounts and assigned roles.</p></div>
<button class="ap-btn ap-btn-primary" type="button" onclick="document.getElementById('newAccount').showModal()">＋ Add Admin Account</button></div>
<div class="roles-table-card">
<div class="roles-table-heading"><h2>Admin Accounts</h2><span class="roles-count"><?= count($accounts) ?> Accounts</span>
<input type="search" id="accountSearch" placeholder="Search by name or email..." aria-label="Search accounts"></div>
<div class="roles-table-scroll"><table class="roles-table" id="accountsTable">
<thead><tr><th>Name</th><th>Assigned Role</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($accounts as $account): $roleLabel=$roles[$account['role']] ?? 'Staff'; ?>
<tr data-search="<?= $e(mb_strtolower($account['full_name'].' '.$account['email'])) ?>">
<td><div class="roles-person"><span class="roles-person-avatar"><?= $e(mb_strtoupper(mb_substr($account['full_name'],0,1))) ?></span><span><strong><?= $e($account['full_name']) ?></strong><small><?= $e($account['email']) ?></small></span></div></td>
<td><span class="role-pill role-<?= $e($account['role']) ?>"><?= $e($roleLabel) ?></span></td>
<td><span class="status-pill <?= (int)$account['is_active'] ? 'is-active':'is-inactive' ?>"><?= (int)$account['is_active'] ? 'Active':'Inactive' ?></span></td>
<td><div class="roles-actions"><button type="button" class="roles-icon-btn" aria-label="Edit <?= $e($account['full_name']) ?>" onclick="document.getElementById('editAccount<?= (int)$account['id'] ?>').showModal()"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4z"/></svg></button>
<?php if ((int)$account['id'] !== (int)($user['id'] ?? 0)): ?><form method="post" onsubmit="return confirm('Delete this admin account?')"><?= $csrfField ?><input type="hidden" name="action" value="delete_account"><input type="hidden" name="id" value="<?= (int)$account['id'] ?>"><button class="roles-icon-btn danger" type="submit" aria-label="Delete <?= $e($account['full_name']) ?>"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M6 6l1 14h10l1-14"/></svg></button></form><?php endif; ?></div></td>
</tr>
<dialog class="roles-dialog" id="editAccount<?= (int)$account['id'] ?>"><form method="post" class="roles-form">
<?= $csrfField ?><input type="hidden" name="action" value="save_account"><input type="hidden" name="id" value="<?= (int)$account['id'] ?>">
<div class="roles-dialog-head"><h2>Edit Admin Account</h2><button type="button" onclick="this.closest('dialog').close()" aria-label="Close">×</button></div>
<label>Full Name<input name="full_name" maxlength="150" required value="<?= $e($account['full_name']) ?>"></label>
<label>Email Address<input type="email" name="email" maxlength="254" required value="<?= $e($account['email']) ?>"></label>
<label>Assigned Role<select name="role"><?php foreach($roles as $rk=>$rl): ?><option value="<?= $e($rk) ?>"<?= $account['role']===$rk?' selected':'' ?>><?= $e($rl) ?></option><?php endforeach; ?></select></label>
<label>New Password <small>(leave blank to keep current password)</small><input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password"></label>
<label class="roles-check"><input type="checkbox" name="is_active" value="1"<?= (int)$account['is_active']?' checked':'' ?>> Account is active</label>
<div class="roles-dialog-actions"><button type="button" class="ap-btn ap-btn-ghost" onclick="this.closest('dialog').close()">Cancel</button><button class="ap-btn ap-btn-primary" type="submit">Save Changes</button></div>
</form></dialog>
<?php endforeach; ?>
<?php if (!$accounts): ?><tr><td colspan="4" class="roles-empty">No admin accounts yet. Add your first account to get started.</td></tr><?php endif; ?>
</tbody></table></div></div>
</section>
<section class="roles-section permission-section" aria-labelledby="permissionTitle">
<div class="roles-section-head"><div><h2 id="permissionTitle">Role Permission Matrix</h2><p>Select a role to configure access permissions.</p></div></div>
<form method="post" class="permission-form"><?= $csrfField ?><input type="hidden" name="action" value="save_permissions">
<div class="permission-tabs" role="tablist" aria-label="Role">
<?php $firstRole = true; foreach ($roles as $roleKey=>$roleName): ?><button type="button" role="tab" class="permission-tab" id="permTab-<?= $e($roleKey) ?>" aria-controls="permPanel-<?= $e($roleKey) ?>" aria-selected="<?= $firstRole?'true':'false' ?>" tabindex="<?= $firstRole?'0':'-1' ?>" data-role="<?= $e($roleKey) ?>"><?= $e($roleName) ?></button><?php $firstRole = false; endforeach; ?>
</div>
<div class="permission-grid">
<?php foreach ($roles as $roleKey=>$roleName): ?>
<article class="permission-card <?= $roleKey==='admin'?'permission-super':'' ?>" id="permPanel-<?= $e($roleKey) ?>" role="tabpanel" aria-labelledby="permTab-<?= $e($roleKey) ?>">
<header><h3>Role Permission Matrix</h3><p>Select a role to configure access permissions</p><div class="permission-role"><?= $e($roleName) ?></div></header>
<?php foreach($permissions as $key=>[$label,$description]):
$enabled = $roleKey==='admin' ? true : (bool)($permissionState[$roleKey][$key] ?? false); ?>
<label class="permission-row"><span class="permission-toggle-wrap"><input type="checkbox" name="permissions[<?= $e($roleKey) ?>][<?= $e($key) ?>]" value="1" <?= $enabled?'checked':'' ?> <?= $roleKey==='admin'?'disabled':'' ?>><span class="permission-toggle"></span></span>
<span class="permission-copy"><strong><?= $e($label) ?></strong><small><?= $e($description) ?></small></span></label>
<?php endforeach; ?>
<?php if($roleKey==='admin'): ?><p class="permission-lock-note">Super Admin has full access to all dashboard features.</p><?php endif; ?>
</article>
<?php endforeach; ?>
</div><div class="permission-save"><p>Changes apply to Staff and Florist permissions.</p><button type="submit" class="ap-btn ap-btn-primary">Save Permissions</button></div>
</form>
</section>
</div>
</main></div>
<dialog class="roles-dialog" id="newAccount"><form method="post" class="roles-form">
<?= $csrfField ?><input type="hidden" name="action" value="save_account"><input type="hidden" name="id" value="0">
<div class="roles-dialog-head"><h2>Add Admin Account</h2><button type="button" onclick="this.closest('dialog').close()" aria-label="Close">×</button></div>
<label>Full Name<input name="full_name" maxlength="150" required></label>
<label>Email Address<input type="email" name="email" maxlength="254" required></label>
<label>Assigned Role<select name="role" required><?php foreach($roles as $rk=>$rl): ?><option value="<?= $e($rk) ?>"><?= $e($rl) ?></option><?php endforeach; ?></select></label>
<label>Password<input type="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password"></label>
<label class="roles-check"><input type="checkbox" name="is_active" value="1" checked> Account is active</label>
<div class="roles-dialog-actions"><button type="button" class="ap-btn ap-btn-ghost" onclick="this.closest('dialog').close()">Cancel</button><button class="ap-btn ap-btn-primary" type="submit">Create Account</button></div>
</form></dialog>
<script>
(() => {
  const tabs = [...document.querySelectorAll('.permission-tab')], panels = [...document.querySelectorAll('.permission-card')];
  if (!tabs.length) return;
  document.querySelector('.permission-section').classList.add('permission-tabbed');
  const show = (role) => {
    tabs.forEach((t) => { const on = t.dataset.role === role; t.setAttribute('aria-selected', String(on)); t.tabIndex = on ? 0 : -1; });
    panels.forEach((p) => { p.hidden = p.id !== 'permPanel-' + role; });
  };
  tabs.forEach((t, i) => {
    t.addEventListener('click', () => show(t.dataset.role));
    t.addEventListener('keydown', (e) => {
      const next = e.key === 'ArrowRight' ? (i + 1) % tabs.length : e.key === 'ArrowLeft' ? (i + tabs.length - 1) % tabs.length : -1;
      if (next >= 0) { e.preventDefault(); tabs[next].focus(); show(tabs[next].dataset.role); }
    });
  });
  show(tabs[0].dataset.role);
})();
document.getElementById('accountSearch')?.addEventListener('input',function(){const q=this.value.toLowerCase();document.querySelectorAll('#accountsTable tbody tr[data-search]').forEach(row=>row.hidden=!row.dataset.search.includes(q));});
</script>
</body></html>
