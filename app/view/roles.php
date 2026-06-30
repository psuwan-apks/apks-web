<?php
/** @var string $error */
/** @var string $success */
/** @var array $translations */
/** @var array $roles */
/** @var array $available_actions */

$error = $error ?? '';
$success = $success ?? '';
$roles = $roles ?? [];
$available_actions = $available_actions ?? [];
$translations = $translations ?? [];

// Group actions by page for the permissions modal
$grouped_actions = [];
foreach ($available_actions as $action) {
    $parts = explode(':', $action, 2);
    $page = $parts[0] ?? 'unknown';
    $act = $parts[1] ?? $action;
    $grouped_actions[$page][] = $action;
}
ksort($grouped_actions);
?>

<style>
    .role-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.3rem 0.75rem;
        border-radius: 50px;
        font-size: 0.78rem;
        font-weight: 600;
        letter-spacing: 0.3px;
    }
    .role-badge-admin {
        background: linear-gradient(135deg, rgba(220, 38, 38, 0.08), rgba(220, 38, 38, 0.15));
        color: #dc2626;
        border: 1px solid rgba(220, 38, 38, 0.2);
    }
    .role-badge-default {
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.08), rgba(59, 130, 246, 0.15));
        color: #3b82f6;
        border: 1px solid rgba(59, 130, 246, 0.2);
    }
    .perm-group-header {
        background: linear-gradient(135deg, #f8fafc, #f1f5f9);
        border-radius: 10px;
        padding: 0.6rem 1rem;
        margin-bottom: 0.5rem;
        font-weight: 700;
        font-size: 0.85rem;
        color: #334155;
        text-transform: capitalize;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .perm-group-header i {
        color: #6366f1;
    }
    .perm-check-item {
        padding: 0.4rem 0.75rem;
        border-radius: 8px;
        transition: background 0.15s ease;
    }
    .perm-check-item:hover {
        background: #f8fafc;
    }
    .perm-check-item .form-check-label {
        font-size: 0.82rem;
        color: #475569;
        font-weight: 500;
        cursor: pointer;
        user-select: none;
    }
    .perm-check-item .form-check-input {
        cursor: pointer;
    }
    .perm-check-item .form-check-input:checked {
        background-color: #6366f1;
        border-color: #6366f1;
    }
    .perm-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 28px;
        height: 24px;
        border-radius: 50px;
        font-size: 0.72rem;
        font-weight: 700;
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        color: #fff;
    }
    .perm-count-zero {
        background: linear-gradient(135deg, #94a3b8, #cbd5e1);
    }
    .perm-wildcard {
        background: linear-gradient(135deg, #f59e0b, #f97316);
    }
    .btn-perm {
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        color: #fff;
        border: 0;
        border-radius: 50px;
        padding: 0.35rem 0.85rem;
        font-size: 0.78rem;
        font-weight: 600;
        transition: all 0.2s ease;
    }
    .btn-perm:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.35);
        color: #fff;
    }
    .select-all-link {
        font-size: 0.78rem;
        font-weight: 600;
        color: #6366f1;
        cursor: pointer;
        text-decoration: none;
        transition: color 0.15s ease;
    }
    .select-all-link:hover {
        color: #4f46e5;
        text-decoration: underline;
    }
</style>

<div class="container py-4">
    <!-- SweetAlert notifications -->
    <?php if ($error): ?>
        <script>
            window.addEventListener('DOMContentLoaded', () => {
                Swal.fire({
                    icon: 'error',
                    title: '<?php echo htmlspecialchars($translations['ERROR'] ?? 'Error'); ?>',
                    text: <?php echo json_encode($error); ?>,
                    confirmButtonColor: '#6366f1'
                });
            });
        </script>
    <?php endif; ?>
    <?php if ($success): ?>
        <script>
            window.addEventListener('DOMContentLoaded', () => {
                Swal.fire({
                    icon: 'success',
                    title: '<?php echo htmlspecialchars($translations['SUCCESS'] ?? 'Success'); ?>',
                    text: <?php echo json_encode($success); ?>,
                    confirmButtonColor: '#6366f1',
                    timer: 3000,
                    timerProgressBar: true
                });
            });
        </script>
    <?php endif; ?>

    <div class="row">
        <!-- Left Column: Roles Table -->
        <div class="col-lg-8 mb-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3 border-light d-flex justify-content-between align-items-center">
                    <h5 class="m-0 fw-bold text-dark d-flex align-items-center">
                        <i class="fa-thin fa-shield-halved text-info me-2 fs-4"></i>
                        <?php echo htmlspecialchars($translations['ROLES_LIST'] ?? 'System Roles'); ?>
                    </h5>
                    <span class="badge bg-info-subtle text-info rounded-pill px-3 py-1 fw-semibold small">
                        <?php echo count($roles); ?> <?php echo htmlspecialchars($translations['ROLES_COUNT'] ?? 'roles'); ?>
                    </span>
                </div>

                <div class="card-body p-0">
                    <?php if (empty($roles)): ?>
                        <div class="text-center py-5">
                            <i class="fa-thin fa-shield-slash text-muted mb-3" style="font-size: 4rem;"></i>
                            <p class="text-secondary mb-0"><?php echo htmlspecialchars($translations['NO_ROLES'] ?? 'No roles found.'); ?></p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4"><?php echo htmlspecialchars($translations['ROLE_NAME'] ?? 'Role'); ?></th>
                                        <th><?php echo htmlspecialchars($translations['ROLE_DESC'] ?? 'Description'); ?></th>
                                        <th class="text-center"><?php echo htmlspecialchars($translations['ROLE_PERMISSIONS'] ?? 'Permissions'); ?></th>
                                        <th class="text-end pe-4"><?php echo htmlspecialchars($translations['ACTIONS'] ?? 'Actions'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($roles as $role): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center">
                                                    <div class="bg-info-subtle text-info rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                        <i class="fa-thin fa-shield fs-5"></i>
                                                    </div>
                                                    <div>
                                                        <span class="role-badge <?php echo $role['name'] === 'admin' ? 'role-badge-admin' : 'role-badge-default'; ?>">
                                                            <i class="fa-thin <?php echo $role['name'] === 'admin' ? 'fa-crown' : 'fa-user-shield'; ?>"></i>
                                                            <?php echo htmlspecialchars($role['name']); ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="text-secondary small">
                                                    <?php echo htmlspecialchars($role['description'] ?? '—'); ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <?php
                                                $perms = $role['permissions'] ?? [];
                                                $isWildcard = in_array('*', $perms, true);
                                                $permCount = $isWildcard ? 'ALL' : count($perms);
                                                $countClass = $isWildcard ? 'perm-wildcard' : ($permCount === 0 ? 'perm-count-zero' : '');
                                                ?>
                                                <span class="perm-count <?php echo $countClass; ?>">
                                                    <?php echo $permCount; ?>
                                                </span>
                                            </td>
                                            <td class="text-end pe-4">
                                                <div class="d-flex justify-content-end gap-2">
                                                    <!-- Edit Permissions -->
                                                    <button type="button"
                                                            class="btn btn-perm edit-perm-btn"
                                                            data-role-name="<?php echo htmlspecialchars($role['name']); ?>"
                                                            data-role-perms="<?php echo htmlspecialchars(json_encode($role['permissions'] ?? [])); ?>"
                                                            <?php echo $role['name'] === 'admin' ? 'disabled title="Admin always has full access"' : ''; ?>>
                                                        <i class="fa-thin fa-list-check me-1"></i> <?php echo htmlspecialchars($translations['EDIT_PERMISSIONS'] ?? 'Permissions'); ?>
                                                    </button>

                                                    <!-- Edit Description -->
                                                    <button type="button"
                                                            class="btn btn-outline-primary btn-sm rounded-pill px-3 edit-role-btn"
                                                            data-role-name="<?php echo htmlspecialchars($role['name']); ?>"
                                                            data-role-desc="<?php echo htmlspecialchars($role['description'] ?? ''); ?>">
                                                        <i class="fa-thin fa-pen me-1"></i> <?php echo htmlspecialchars($translations['EDIT'] ?? 'Edit'); ?>
                                                    </button>

                                                    <!-- Delete -->
                                                    <?php if ($role['name'] !== 'admin'): ?>
                                                        <form method="post" class="d-inline delete-role-form">
                                                            <input type="hidden" name="form_action" value="delete_role">
                                                            <input type="hidden" name="role_name" value="<?php echo htmlspecialchars($role['name']); ?>">
                                                            <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3 delete-role-btn">
                                                                <i class="fa-thin fa-trash me-1"></i> <?php echo htmlspecialchars($translations['DELETE'] ?? 'Delete'); ?>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Available Actions Card -->
            <div class="card border-0 shadow-sm rounded-4 mt-4">
                <div class="card-header bg-white py-3 border-light">
                    <h5 class="m-0 fw-bold text-dark d-flex align-items-center">
                        <i class="fa-thin fa-radar text-warning me-2 fs-4"></i>
                        <?php echo htmlspecialchars($translations['SCANNED_ACTIONS'] ?? 'Scanned Actions'); ?>
                        <span class="badge bg-warning-subtle text-warning rounded-pill px-3 py-1 fw-semibold small ms-2">
                            <?php echo count($available_actions); ?> <?php echo htmlspecialchars($translations['ACTIONS_FOUND'] ?? 'found'); ?>
                        </span>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        <?php foreach ($grouped_actions as $page => $acts): ?>
                            <div class="col-12">
                                <div class="perm-group-header">
                                    <i class="fa-thin fa-folder-open"></i>
                                    <?php echo htmlspecialchars($page); ?>.php
                                    <span class="badge bg-white text-secondary border rounded-pill ms-auto small"><?php echo count($acts); ?></span>
                                </div>
                                <div class="d-flex flex-wrap gap-2 mb-3 ms-3">
                                    <?php foreach ($acts as $act): ?>
                                        <span class="badge bg-light text-dark border rounded-pill px-2 py-1 small fw-normal">
                                            <i class="fa-thin fa-bolt text-warning me-1"></i>
                                            <?php echo htmlspecialchars($act); ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Add Role Form -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3 border-light">
                    <h5 class="m-0 fw-bold text-dark d-flex align-items-center">
                        <i class="fa-thin fa-shield-plus text-success me-2 fs-4"></i>
                        <?php echo htmlspecialchars($translations['ROLE_ADD'] ?? 'Create New Role'); ?>
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form method="post">
                        <input type="hidden" name="form_action" value="create_role">

                        <div class="mb-3">
                            <label for="role_name" class="form-label fw-semibold text-secondary small">
                                <?php echo htmlspecialchars($translations['ROLE_NAME'] ?? 'Role Name'); ?>
                            </label>
                            <input type="text" class="form-control rounded-3" id="role_name" name="role_name" required
                                   placeholder="e.g. editor, viewer, manager"
                                   pattern="[a-z0-9_]+" title="Lowercase letters, numbers, and underscores only">
                        </div>

                        <div class="mb-4">
                            <label for="role_description" class="form-label fw-semibold text-secondary small">
                                <?php echo htmlspecialchars($translations['ROLE_DESC'] ?? 'Description'); ?>
                            </label>
                            <textarea class="form-control rounded-3" id="role_description" name="role_description"
                                      rows="3" placeholder="Describe what this role can do..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-success w-100 py-2 rounded-pill fw-semibold shadow-sm">
                            <i class="fa-thin fa-shield-plus me-1"></i> <?php echo htmlspecialchars($translations['ROLE_ADD'] ?? 'Create Role'); ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Edit Role Description -->
<div class="modal fade" id="editRoleModal" tabindex="-1" aria-labelledby="editRoleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-light py-3">
                <h5 class="modal-title fw-bold text-dark" id="editRoleModalLabel">
                    <i class="fa-thin fa-pen text-primary me-2"></i>
                    <?php echo htmlspecialchars($translations['ROLE_EDIT'] ?? 'Edit Role'); ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post">
                <div class="modal-body p-4">
                    <input type="hidden" name="form_action" value="update_role">
                    <input type="hidden" name="original_name" id="edit-role-name">

                    <div class="mb-3">
                        <label class="form-label fw-semibold text-secondary small"><?php echo htmlspecialchars($translations['ROLE_NAME'] ?? 'Role Name'); ?></label>
                        <input type="text" class="form-control rounded-3 bg-light" id="edit-role-display-name" readonly>
                    </div>

                    <div class="mb-2">
                        <label for="edit-role-desc" class="form-label fw-semibold text-secondary small"><?php echo htmlspecialchars($translations['ROLE_DESC'] ?? 'Description'); ?></label>
                        <textarea class="form-control rounded-3" id="edit-role-desc" name="role_description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-light py-3">
                    <button type="button" class="btn btn-link text-secondary text-decoration-none rounded-pill px-4" data-bs-dismiss="modal">
                        <?php echo htmlspecialchars($translations['CANCEL'] ?? 'Cancel'); ?>
                    </button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold shadow-sm">
                        <i class="fa-thin fa-check me-1"></i> <?php echo htmlspecialchars($translations['UPDATE'] ?? 'Update'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Permissions -->
<div class="modal fade" id="permissionsModal" tabindex="-1" aria-labelledby="permissionsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-light py-3">
                <h5 class="modal-title fw-bold text-dark" id="permissionsModalLabel">
                    <i class="fa-thin fa-list-check text-primary me-2"></i>
                    <?php echo htmlspecialchars($translations['EDIT_PERMISSIONS'] ?? 'Edit Permissions'); ?>
                    — <span id="perm-modal-role-display" class="text-info"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post">
                <div class="modal-body p-4" style="max-height: 60vh; overflow-y: auto;">
                    <input type="hidden" name="form_action" value="update_permissions">
                    <input type="hidden" name="perm_role_name" id="perm-role-name">

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-secondary small fw-semibold">
                            <?php echo htmlspecialchars($translations['SELECT_PERMISSIONS'] ?? 'Select which actions this role can access:'); ?>
                        </span>
                        <div class="d-flex gap-3">
                            <a href="#" class="select-all-link" id="selectAllPerms">
                                <i class="fa-thin fa-check-double me-1"></i><?php echo htmlspecialchars($translations['SELECT_ALL'] ?? 'Select All'); ?>
                            </a>
                            <a href="#" class="select-all-link text-danger" id="deselectAllPerms">
                                <i class="fa-thin fa-xmark me-1"></i><?php echo htmlspecialchars($translations['DESELECT_ALL'] ?? 'Deselect All'); ?>
                            </a>
                        </div>
                    </div>

                    <?php foreach ($grouped_actions as $page => $acts): ?>
                        <div class="mb-3">
                            <div class="perm-group-header">
                                <i class="fa-thin fa-folder-open"></i>
                                <?php echo htmlspecialchars($page); ?>.php
                                <span class="badge bg-white text-secondary border rounded-pill ms-auto small"><?php echo count($acts); ?></span>
                            </div>
                            <?php foreach ($acts as $act): ?>
                                <div class="perm-check-item form-check ms-2">
                                    <input class="form-check-input perm-checkbox" type="checkbox"
                                           name="permissions[]"
                                           value="<?php echo htmlspecialchars($act); ?>"
                                           id="perm-<?php echo htmlspecialchars(str_replace(':', '-', $act)); ?>">
                                    <label class="form-check-label" for="perm-<?php echo htmlspecialchars(str_replace(':', '-', $act)); ?>">
                                        <i class="fa-thin fa-bolt text-warning me-1"></i>
                                        <?php echo htmlspecialchars($act); ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="modal-footer border-light py-3">
                    <button type="button" class="btn btn-link text-secondary text-decoration-none rounded-pill px-4" data-bs-dismiss="modal">
                        <?php echo htmlspecialchars($translations['CANCEL'] ?? 'Cancel'); ?>
                    </button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold shadow-sm" style="background: linear-gradient(135deg, #6366f1, #8b5cf6); border: 0;">
                        <i class="fa-thin fa-check me-1"></i> <?php echo htmlspecialchars($translations['SAVE_PERMISSIONS'] ?? 'Save Permissions'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // ── Edit Role Modal ─────────────────────────────────────────────
    var editRoleModalEl = document.getElementById('editRoleModal');
    var editRoleModal = new bootstrap.Modal(editRoleModalEl);

    document.querySelectorAll('.edit-role-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            var name = this.getAttribute('data-role-name');
            var desc = this.getAttribute('data-role-desc');
            document.getElementById('edit-role-name').value = name;
            document.getElementById('edit-role-display-name').value = name;
            document.getElementById('edit-role-desc').value = desc;
            editRoleModal.show();
        });
    });

    // ── Permissions Modal ───────────────────────────────────────────
    var permModalEl = document.getElementById('permissionsModal');
    var permModal = new bootstrap.Modal(permModalEl);

    document.querySelectorAll('.edit-perm-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            var name = this.getAttribute('data-role-name');
            var perms = JSON.parse(this.getAttribute('data-role-perms') || '[]');

            document.getElementById('perm-role-name').value = name;
            document.getElementById('perm-modal-role-display').textContent = name;

            // Reset all checkboxes
            document.querySelectorAll('.perm-checkbox').forEach(function(cb) {
                cb.checked = perms.includes(cb.value);
            });

            permModal.show();
        });
    });

    // Select All / Deselect All
    document.getElementById('selectAllPerms').addEventListener('click', function(e) {
        e.preventDefault();
        document.querySelectorAll('.perm-checkbox').forEach(function(cb) { cb.checked = true; });
    });
    document.getElementById('deselectAllPerms').addEventListener('click', function(e) {
        e.preventDefault();
        document.querySelectorAll('.perm-checkbox').forEach(function(cb) { cb.checked = false; });
    });

    // ── Delete Role Confirm ─────────────────────────────────────────
    document.querySelectorAll('.delete-role-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            var form = this.closest('form');
            var roleName = form.querySelector('input[name="role_name"]').value;

            Swal.fire({
                title: '<?php echo htmlspecialchars($translations['DELETE_CONFIRM_TITLE'] ?? 'Are you sure?'); ?>',
                text: '<?php echo htmlspecialchars($translations['DELETE_ROLE_TEXT'] ?? 'This will permanently delete this role.'); ?>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<?php echo htmlspecialchars($translations['YES_DELETE'] ?? 'Yes, delete it!'); ?>',
                cancelButtonText: '<?php echo htmlspecialchars($translations['CANCEL'] ?? 'Cancel'); ?>'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
});
</script>
