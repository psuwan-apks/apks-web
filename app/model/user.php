<?php

class User {
    private static string $dataFile = __DIR__ . '/users.json';

    // Load all users from JSON file, seeding default users if empty/not exists
    private static function loadUsers(): array {
        if (!file_exists(self::$dataFile)) {
            // Seed default hardcoded users
            $defaultUsers = [
                [
                    'username' => 'nimda',
                    'password_hash' => password_hash('nimda123', PASSWORD_DEFAULT)
                ],
                [
                    'username' => 'resu',
                    'password_hash' => password_hash('p@assw0rd', PASSWORD_DEFAULT)
                ]
            ];
            self::saveUsers($defaultUsers);
            return $defaultUsers;
        }
        $json = file_get_contents(self::$dataFile);
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }

    // Save all users to JSON file
    private static function saveUsers(array $users): void {
        $json = json_encode($users, JSON_PRETTY_PRINT);
        file_put_contents(self::$dataFile, $json);
    }

    // Find a user by username
    public static function findByUsername(string $username): ?array {
        $users = self::loadUsers();
        foreach ($users as $user) {
            if (strtolower($user['username']) === strtolower($username)) {
                return $user;
            }
        }
        return null;
    }

    // Get role for a given user
    public static function getUserRole(string $username): string {
        $users = self::loadUsers();
        foreach ($users as $user) {
            if (strtolower($user['username']) === strtolower($username)) {
                return $user['role'] ?? 'user';
            }
        }
        return 'user';
    }

    // Set role for a given user
    public static function setUserRole(string $username, string $role): bool {
        $users = self::loadUsers();
        $found = false;
        foreach ($users as &$user) {
            if (strtolower($user['username']) === strtolower($username)) {
                $user['role'] = $role;
                $found = true;
                break;
            }
        }
        unset($user);
        if (!$found) {
            $users[] = [
                'username' => $username,
                'password_hash' => '',
                'role' => $role
            ];
        }
        self::saveUsers($users);
        return true;
    }

    // Authenticate a user by username and password
    public static function authenticate(string $username, string $password): bool {
        $user = self::findByUsername($username);
        if ($user && password_verify($password, $user['password_hash'])) {
            return true;
        }
        return false;
    }

    // Create a new user with hashed password
    public static function createUser(string $username, string $password, string $application = 'default_app'): bool {
        // Prevent duplicate usernames
        if (self::findByUsername($username) !== null) {
            return false;
        }
        $users = self::loadUsers();
        $users[] = [
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'application' => $application,
            'role' => 'user'
        ];
        self::saveUsers($users);
        // Also persist to the central database
        try {
            $pdo = db_connected();
            $stmt = $pdo->prepare("INSERT INTO `tbl4users_users` (`username`, `password_hash`, `application`) VALUES (:username, :password_hash, :application)");
            $stmt->execute([
                ':username' => $username,
                ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ':application' => $application,
            ]);
        } catch (PDOException $e) {
            // Silently ignore DB errors for now
        }
        return true;
    }

    // Get the current absolute URL to public_html index
    public static function get_current_absolute_url() {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https" : "http";
        $host = $_SERVER['HTTP_HOST'];
        $scriptName = $_SERVER['SCRIPT_NAME'];
        $dir = dirname($scriptName);
        $dir = str_replace('\\', '/', $dir);
        if ($dir === '/' || $dir === '\\') {
            $dir = '';
        }
        return $protocol . "://" . $host . $dir . '/index.php';
    }

    // Get the absolute base URL of the central identity provider
    public static function get_provider_base_url(array $config) {
        if (!empty($config['OAUTH_PROVIDER_URL'])) {
            return rtrim($config['OAUTH_PROVIDER_URL'], '/');
        }
        
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https" : "http";
        $host = $_SERVER['HTTP_HOST'];
        $scriptName = $_SERVER['SCRIPT_NAME'];
        $script_dir = dirname($scriptName);
        $script_dir = str_replace('\\', '/', $script_dir);
        
        if (strpos($script_dir, '/apks-erp/public_html') !== false) {
            $provider_dir = str_replace('/apks-erp/public_html', '/apks-users/public_html', $script_dir);
            return $protocol . "://" . $host . $provider_dir;
        }
        
        if (strpos($host, ':') !== false) {
            $parts = explode(':', $host);
            if ($parts[0] === 'localhost' || $parts[0] === '127.0.0.1') {
                return $protocol . "://" . $parts[0] . ":8000";
            }
        }
        
        return "http://localhost:8000";
    }

    // Sync client redirect URI in central DB
    public static function sync_oauth_client_redirect(string $client_id, string $redirect_uri) {
        try {
            $pdo = new PDO('mysql:host=localhost;port=3306;dbname=db4apks_webapp;charset=utf8mb4', 'root', '@dmin1234S', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 2
            ]);
            $stmt = $pdo->prepare("UPDATE `tbl4users_oauth_clients` SET `redirect_uri` = :uri WHERE `client_id` = :client_id");
            $stmt->execute([
                ':uri' => $redirect_uri,
                ':client_id' => $client_id
            ]);
        } catch (Throwable $e) {
            // Silently ignore DB errors
        }
    }
}

global $config;

$current_view = $config['PATH_TO_VIEW'].DS.'user'.DS;

$ACT2PROCESS = get("action");

switch ($ACT2PROCESS):
    default:
    case "user-login":
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $error = $_GET['error'] ?? '';
        // Map common OAuth error codes to friendly messages
        if ($error === 'invalid_state') {
            $error = 'Security check failed. Please try again.';
        } elseif ($error === 'token_exchange_failed') {
            $error = 'Failed to connect to the Identity Provider.';
        } elseif ($error === 'access_denied') {
            $error = 'Authentication denied by central server.';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            if (User::authenticate($username, $password)) {
                log_event('user_login', 'success', 'User logged in: ' . $username, $username);
                $_SESSION['loggedin'] = true;
                $_SESSION['username'] = $username;
                $_SESSION['USER'] = ['username' => $username];
                header('Location: ./index.php');
                exit;
            } else {
                log_event('user_login', 'failure', 'Login failed for: ' . $username, $username);
                $error = 'Invalid username or password.';
            }
        }
        $view = $current_view . "user-login.php";
        break;

    case "user-register":
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $error = '';
        $success = '';

        // Initialize API configuration for user registration
        $provider_base = User::get_provider_base_url($config);
        $api_url = $provider_base . '/api-users.php';
        $client_id = $config['OAUTH_CLIENT_ID'];
        $client_secret = $config['OAUTH_CLIENT_SECRET'];

        // Helper function to make API requests (reused from users.php)
        function api_users_request(string $method, string $action, array $data = []) {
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
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Debug: capture incoming client_id and application params
            $client_id_debug = $_POST['client_id'] ?? $_GET['client_id'] ?? '';
            log_event('user_register', 'info', 'Received client_id param: ' . $client_id_debug, $client_id_debug);

            $pdo = db_connected();
            $client_id_param = trim($client_id_debug);
            if ($client_id_param !== '') {
                $stmt = $pdo->prepare('SELECT `name` FROM tbl4users_oauth_clients WHERE client_id = ?');
                $stmt->execute([$client_id_param]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row && !empty($row['name'])) {
                    $application = $row['name'];
                    log_event('user_register', 'info', 'Resolved application name from client_id: ' . $application, $application);
                } else {
                    log_event('user_register', 'warning', 'Client ID lookup failed or no name found for client_id: ' . $client_id_param, $client_id_param);
                    $application = !empty($_POST['application']) ? $_POST['application'] : (!empty($_GET['app']) ? $_GET['app'] : 'apks-erp');
                }
            } else {
                $application = !empty($_POST['application']) ? $_POST['application'] : (!empty($_GET['app']) ? $_GET['app'] : 'apks-erp');
                log_event('user_register', 'info', 'No client_id provided, using fallback application: ' . $application, $application);
            }
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirm = $_POST['confirm'] ?? '';

            if ($username === '' || $password === '') {
                $error = 'Username and password are required.';
            } elseif ($password !== $confirm) {
                $error = 'Passwords do not match.';
            } else {
                $res = api_users_request('POST', 'create', ['username' => $username, 'password' => $password, 'application' => $application]);
                if (isset($res['status']) && $res['status'] === 'success') {
                    log_event('user_register', 'success', 'User registered successfully via API: ' . $username, $username);
                    
                    // Save to local users.json so subsequent logins work
                    User::createUser($username, $password, $application);

                    // Auto-login after registration
                    $_SESSION['loggedin'] = true;
                    $_SESSION['username'] = $username;
                    $_SESSION['USER'] = ['username' => $username];
                    $success = 'Registration successful. Redirecting...';
                    header('Location: ./index.php');
                    exit;
                } else {
                    $error = $res['error_description'] ?? 'Failed to register user. Username may already exist.';
                    log_event('user_register', 'failure', 'Registration via API failed for: ' . $username, $username);
                }
            }
        }
        $view = $current_view . "user-register.php";
        break;

    case "oauth-login":
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $state = bin2hex(random_bytes(16));
        $_SESSION['oauth_state'] = $state;
        
        $client_id = $config['OAUTH_CLIENT_ID'];
        $redirect_uri = User::get_current_absolute_url();
        
        // Sync redirect uri
        User::sync_oauth_client_redirect($client_id, $redirect_uri);
        
        $provider_url = User::get_provider_base_url($config) . '/index.php?' . http_build_query([
            'page' => 'oauth',
            'action' => 'authorize',
            'client_id' => $client_id,
            'redirect_uri' => $redirect_uri,
            'response_type' => 'code',
            'scope' => 'profile',
            'state' => $state
        ]);
        
        header('Location: ' . $provider_url);
        exit;
        break;

    case "oauth-callback":
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $code = get('code');
        $state = get('state');
        $error_param = get('error');

        if (!empty($error_param)) {
            header('Location: ./index.php?page=user&action=user-login&error=' . urlencode($error_param));
            exit;
        }

        if (empty($code)) {
            header('Location: ./index.php?page=user&action=user-login');
            exit;
        }

        $saved_state = $_SESSION['oauth_state'] ?? '';
        if (empty($state) || $state !== $saved_state) {
            header('Location: ./index.php?page=user&action=user-login&error=invalid_state');
            exit;
        }
        unset($_SESSION['oauth_state']);

        $client_id = $config['OAUTH_CLIENT_ID'];
        $client_secret = $config['OAUTH_CLIENT_SECRET'];
        $redirect_uri = User::get_current_absolute_url();
        $provider_base = User::get_provider_base_url($config);

        // Token Exchange
        $tokenEndpoint = $provider_base . '/oauth-token.php';
        $postFields = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirect_uri,
            'client_id' => $client_id,
            'client_secret' => $client_secret
        ];

        $opts = [
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
                'content' => http_build_query($postFields),
                'ignore_errors' => true
            ]
        ];
        
        $context = stream_context_create($opts);
        $tokenResponse = @file_get_contents($tokenEndpoint, false, $context);
        
        if (!$tokenResponse) {
            header('Location: ./index.php?page=user&action=user-login&error=token_exchange_failed');
            exit;
        }

        $tokenData = json_decode($tokenResponse, true);
        $accessToken = $tokenData['access_token'] ?? '';
        
        if (empty($accessToken)) {
            $err_desc = $tokenData['error_description'] ?? $tokenData['error'] ?? 'token_exchange_empty';
            header('Location: ./index.php?page=user&action=user-login&error=' . urlencode($err_desc));
            exit;
        }

        // Fetch User Info
        $userinfoEndpoint = $provider_base . '/oauth-userinfo.php';
        $optsInfo = [
            'http' => [
                'method' => 'GET',
                'header' => "Authorization: Bearer " . $accessToken . "\r\n",
                'ignore_errors' => true
            ]
        ];
        $contextInfo = stream_context_create($optsInfo);
        $userinfoResponse = @file_get_contents($userinfoEndpoint, false, $contextInfo);
        
        if (!$userinfoResponse) {
            header('Location: ./index.php?page=user&action=user-login&error=userinfo_fetch_failed');
            exit;
        }

        $userData = json_decode($userinfoResponse, true);
        $username = $userData['username'] ?? '';

        if (empty($username)) {
            header('Location: ./index.php?page=user&action=user-login&error=invalid_userinfo');
            exit;
        }

        // Session setup
        $_SESSION['loggedin'] = true;
        $_SESSION['username'] = $username;
        $_SESSION['USER'] = ['username' => $username];
        $_SESSION['oauth_access_token'] = $accessToken;

        log_event('user_login', 'success', 'User logged in via APKS Central OAuth SSO: ' . $username, $username);

        header('Location: ./index.php');
        exit;
        break;
        
endswitch;
?>