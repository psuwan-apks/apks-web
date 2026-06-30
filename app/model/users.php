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

require_once APPLICATION_PATH . DS . 'model' . DS . 'user.php';

$error = '';
$success = '';

$ACT2PROCESS = get("action", "users-view");

$provider_base = User::get_provider_base_url($config);
$api_url = $provider_base . '/api-users.php';
$client_id = $config['OAUTH_CLIENT_ID'];
$client_secret = $config['OAUTH_CLIENT_SECRET'];
$application = $_POST['application'] ?? $_GET['app'] ?? $_POST['client_id'] ?? 'default_app';

// Helper function to make API requests
function api_users_request(string $method, string $action, array $data = [])
{
    global $api_url, $client_id, $client_secret;
    $url = $api_url . '?action=' . urlencode($action);
    if ($method === 'GET' && !empty($data)) {
        $url .= '&' . http_build_query($data);
    }

    $options = [
        'http' => [
            'method' => $method,
            'header' => "Content-type: application/x-www-form-urlencoded\r\n" .
                "Authorization: Basic " . base64_encode($client_id . ":" . $client_secret) . "\r\n",
            'ignore_errors' => true
        ]
    ];
    if ($method !== 'GET' && !empty($data)) {
        $options['http']['content'] = http_build_query($data);
    }
    $context = stream_context_create($options);
    $response = @file_get_contents($url, false, $context);
    return json_decode($response, true);
}

switch ($ACT2PROCESS):

    default:
    case "users-view":
        // Handle POST requests
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $form_action = get('form_action');

            if ($form_action === 'create_user') {
                $username = trim($_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';
                $confirm = $_POST['confirm'] ?? '';
                $role = trim($_POST['role'] ?? 'user');

                if ($username === '' || $password === '') {
                    $error = 'Username and password are required.';
                } elseif ($password !== $confirm) {
                    $error = 'Passwords do not match.';
                } else {
                    $res = api_users_request('POST', 'create', [
                        'username' => $username,
                        'password' => $password,
                        'application' => $application
                    ]);
                    if (isset($res['status']) && $res['status'] === 'success') {
                        $success = 'User registered successfully.';
                        User::setUserRole($username, $role);
                        log_event('user_admin_create', 'success', "Admin created user: $username with role $role", $_SESSION['username']);
                    } else {
                        $error = $res['error_description'] ?? 'Failed to register user.';
                        log_event('user_admin_create', 'failure', 'Admin failed to register user: ' . $username, $_SESSION['username']);
                    }
                }
            } elseif ($form_action === 'update_user') {
                $username = trim($_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';

                if ($username === '' || $password === '') {
                    $error = 'Username and password are required.';
                } else {
                    $res = api_users_request('POST', 'update', ['username' => $username, 'password' => $password]);
                    if (isset($res['status']) && $res['status'] === 'success') {
                        $success = 'Password updated successfully.';
                        log_event('user_admin_update', 'success', 'Admin updated password for user via API: ' . $username, $_SESSION['username']);
                    } else {
                        $error = $res['error_description'] ?? 'Failed to update password.';
                        log_event('user_admin_update', 'failure', 'Admin failed to update password for user via API: ' . $username, $_SESSION['username']);
                    }
                }
            } elseif ($form_action === 'update_role') {
                $username = trim($_POST['username'] ?? '');
                $role = trim($_POST['role'] ?? '');

                if ($username === '' || $role === '') {
                    $error = 'Username and role are required.';
                } else {
                    User::setUserRole($username, $role);
                    $success = 'User role updated successfully.';
                    log_event('user_admin_update_role', 'success', "Admin updated role for user: $username to $role", $_SESSION['username']);
                }
            } elseif ($form_action === 'delete_user') {
                $username = trim($_POST['username'] ?? '');

                if ($username === '') {
                    $error = 'Username is required.';
                } elseif (strtolower($username) === strtolower($_SESSION['username'])) {
                    $error = 'You cannot delete your own logged-in account!';
                    log_event('user_admin_delete', 'failure', 'Admin attempted to delete their own account', $_SESSION['username']);
                } else {
                    $res = api_users_request('POST', 'delete', ['username' => $username]);
                    if (isset($res['status']) && $res['status'] === 'success') {
                        $success = 'User deleted successfully.';
                        
                        // Clean up local role if present
                        $localUsersFile = APPLICATION_PATH . DS . 'model' . DS . 'users.json';
                        if (file_exists($localUsersFile)) {
                            $localUsers = json_decode(file_get_contents($localUsersFile), true);
                            if (is_array($localUsers)) {
                                $localUsers = array_values(array_filter($localUsers, function($u) use ($username) {
                                    return strtolower($u['username']) !== strtolower($username);
                                }));
                                file_put_contents($localUsersFile, json_encode($localUsers, JSON_PRETTY_PRINT));
                            }
                        }
                        
                        log_event('user_admin_delete', 'success', 'Admin deleted user via API: ' . $username, $_SESSION['username']);
                    } else {
                        $error = $res['error_description'] ?? 'Failed to delete user or user not found.';
                        log_event('user_admin_delete', 'failure', 'Admin failed to delete user via API: ' . $username, $_SESSION['username']);
                    }
                }
            }
        }

        // Fetch roles for UI dropdown selection
        $rolesFile = APPLICATION_PATH . DS . 'model' . DS . 'roles.json';
        $roles_list = [];
        if (file_exists($rolesFile)) {
            $roles_list = json_decode(file_get_contents($rolesFile), true);
            if (!is_array($roles_list)) {
                $roles_list = [];
            }
        }

        // Fetch users
        $search = get('q');
        $res = api_users_request('GET', 'list', ['q' => $search]);
        $users = [];
        if (isset($res['status']) && $res['status'] === 'success' && isset($res['users'])) {
            $users = $res['users'];
            foreach ($users as &$u) {
                $u['role'] = User::getUserRole($u['username']);
            }
            unset($u);
        }

        $view = $config['PATH_TO_VIEW'] . 'users.php';
        break;
endswitch;
