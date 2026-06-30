<?php
global $config;

// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ensure user is logged in
if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']) {
    $current_url = 'index.php?' . $_SERVER['QUERY_STRING'];
    header('Location: ./index.php?page=user&action=user-login&redirect=' . urlencode($current_url));
    exit;
}

// Ensure user is admin
if (strtolower($_SESSION['username'] ?? '') !== 'admin') {
    header('HTTP/1.0 404 Not Found');
    $view = $config['PATH_TO_VIEW'] . '404.php';
    return;
}

$error = '';
$success = '';

$rolesFile = APPLICATION_PATH . DS . 'model' . DS . 'roles.json';

// ─── Helper: Load roles from JSON ───────────────────────────────────
function load_roles(string $file): array {
    if (!file_exists($file)) {
        return [];
    }
    $data = json_decode(file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

// ─── Helper: Save roles to JSON ─────────────────────────────────────
function save_roles(string $file, array $roles): void {
    file_put_contents($file, json_encode($roles, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// ─── Helper: Scan model folder for available page:action pairs ──────
function scan_model_actions(): array {
    $modelDir = APPLICATION_PATH . DS . 'model';
    $actions = [];

    foreach (glob($modelDir . DS . '*.php') as $filePath) {
        $basename = basename($filePath, '.php');
        // Skip non-page files (user.php is the User class + router, we use its page name "user")
        if ($basename === 'index' || $basename === 'roles') {
            continue;
        }

        $content = file_get_contents($filePath);
        // Match case statements: case "action-name": or case 'action-name':
        if (preg_match_all('/case\s+["\']([^"\']+)["\']\s*:/i', $content, $matches)) {
            foreach ($matches[1] as $action) {
                $key = $basename . ':' . $action;
                if (!in_array($key, $actions, true)) {
                    $actions[] = $key;
                }
            }
        }
    }

    sort($actions);
    return $actions;
}

$ACT2PROCESS = get("action", "roles-view");

switch ($ACT2PROCESS):

    default:
    case "roles-view":
        // Handle POST requests
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $form_action = get('form_action');

            if ($form_action === 'create_role') {
                $roleName = strtolower(trim($_POST['role_name'] ?? ''));
                $roleDesc = trim($_POST['role_description'] ?? '');

                if ($roleName === '') {
                    $error = 'Role name is required.';
                } elseif (!preg_match('/^[a-z0-9_]+$/', $roleName)) {
                    $error = 'Role name must contain only lowercase letters, numbers, and underscores.';
                } else {
                    $roles = load_roles($rolesFile);
                    // Check for duplicates
                    $exists = false;
                    foreach ($roles as $r) {
                        if ($r['name'] === $roleName) {
                            $exists = true;
                            break;
                        }
                    }
                    if ($exists) {
                        $error = 'A role with this name already exists.';
                    } else {
                        $roles[] = [
                            'name' => $roleName,
                            'description' => $roleDesc,
                            'permissions' => []
                        ];
                        save_roles($rolesFile, $roles);
                        $success = "Role '$roleName' created successfully.";
                        log_event('role_create', 'success', "Created role: $roleName", $_SESSION['username']);
                    }
                }

            } elseif ($form_action === 'update_role') {
                $originalName = trim($_POST['original_name'] ?? '');
                $roleDesc = trim($_POST['role_description'] ?? '');

                if ($originalName === '') {
                    $error = 'Role name is required.';
                } else {
                    $roles = load_roles($rolesFile);
                    $found = false;
                    foreach ($roles as &$r) {
                        if ($r['name'] === $originalName) {
                            $r['description'] = $roleDesc;
                            $found = true;
                            break;
                        }
                    }
                    unset($r);
                    if ($found) {
                        save_roles($rolesFile, $roles);
                        $success = "Role '$originalName' updated successfully.";
                        log_event('role_update', 'success', "Updated role description: $originalName", $_SESSION['username']);
                    } else {
                        $error = 'Role not found.';
                    }
                }

            } elseif ($form_action === 'delete_role') {
                $roleName = trim($_POST['role_name'] ?? '');

                if ($roleName === '') {
                    $error = 'Role name is required.';
                } elseif ($roleName === 'admin') {
                    $error = 'Cannot delete the admin role.';
                } else {
                    $roles = load_roles($rolesFile);
                    $roles = array_values(array_filter($roles, function ($r) use ($roleName) {
                        return $r['name'] !== $roleName;
                    }));
                    save_roles($rolesFile, $roles);
                    $success = "Role '$roleName' deleted successfully.";
                    log_event('role_delete', 'success', "Deleted role: $roleName", $_SESSION['username']);
                }

            } elseif ($form_action === 'update_permissions') {
                $roleName = trim($_POST['perm_role_name'] ?? '');
                $permissions = $_POST['permissions'] ?? [];

                if ($roleName === '') {
                    $error = 'Role name is required.';
                } else {
                    $roles = load_roles($rolesFile);
                    $found = false;
                    foreach ($roles as &$r) {
                        if ($r['name'] === $roleName) {
                            // Admin always keeps wildcard
                            if ($roleName === 'admin') {
                                $r['permissions'] = ['*'];
                            } else {
                                $r['permissions'] = is_array($permissions) ? array_values($permissions) : [];
                            }
                            $found = true;
                            break;
                        }
                    }
                    unset($r);
                    if ($found) {
                        save_roles($rolesFile, $roles);
                        $success = "Permissions updated for role '$roleName'.";
                        log_event('role_permissions', 'success', "Updated permissions for role: $roleName", $_SESSION['username']);
                    } else {
                        $error = 'Role not found.';
                    }
                }
            }
        }

        // Load data for view
        $roles = load_roles($rolesFile);
        $available_actions = scan_model_actions();

        $view = $config['PATH_TO_VIEW'] . 'roles.php';
    break;
endswitch;
