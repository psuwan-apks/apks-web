<?php
// Session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Read from model scope
$error = $error ?? '';
$translations = $translations ?? [];
?>

<style>
    .login-wrapper {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: calc(100vh - 220px);
        padding: 1rem;
    }

    .login-card {
        width: 100%;
        max-width: 440px;
        background: #ffffff;
        border-radius: 20px;
        overflow: hidden;
        border: 0;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08) !important;
        animation: cardFadeIn 0.5s ease-out;
    }

    @keyframes cardFadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .login-card-header {
        background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
        color: #ffffff;
        padding: 2.25rem 2rem 2rem;
        text-align: center;
        position: relative;
    }

    .login-brand-icon {
        width: 60px;
        height: 60px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        margin-bottom: 0.85rem;
        backdrop-filter: blur(8px);
    }

    .login-card-header h3 {
        font-size: 1.35rem;
        font-weight: 700;
        margin: 0;
        letter-spacing: 0.5px;
    }

    .login-card-header p {
        font-size: 0.85rem;
        margin: 0.25rem 0 0;
        color: rgba(255, 255, 255, 0.7);
    }

    .login-card-body {
        padding: 2.25rem 2rem;
    }

    .sso-btn {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        color: white !important;
        border: 0;
        border-radius: 12px;
        padding: 0.85rem 1.5rem;
        font-weight: 600;
        font-size: 0.95rem;
        width: 100%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        box-shadow: 0 4px 15px rgba(56, 239, 125, 0.25);
        text-decoration: none;
    }

    .sso-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(56, 239, 125, 0.4);
    }

    .sso-btn:active {
        transform: translateY(0);
    }

    .divider-container {
        display: flex;
        align-items: center;
        text-align: center;
        margin: 1.75rem 0;
    }

    .divider-container::before,
    .divider-container::after {
        content: '';
        flex: 1;
        border-bottom: 1px solid rgba(0, 0, 0, 0.08);
    }

    .divider-text {
        padding: 0 0.75rem;
        font-size: 0.8rem;
        color: #94a3b8;
        text-transform: uppercase;
        font-weight: 600;
        letter-spacing: 0.5px;
    }

    .form-group-custom {
        margin-bottom: 1.25rem;
        position: relative;
    }

    .form-group-custom label {
        font-size: 0.85rem;
        font-weight: 600;
        color: #475569;
        margin-bottom: 0.4rem;
        display: block;
    }

    .input-icon-wrapper {
        position: relative;
    }

    .input-icon-wrapper i {
        position: absolute;
        left: 1rem;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.95rem;
    }

    .form-input-custom {
        width: 100%;
        padding: 0.75rem 1rem 0.75rem 2.5rem;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        font-size: 0.9rem;
        color: #334155;
        background-color: #f8fafc;
        transition: all 0.3s ease;
    }

    .form-input-custom:focus {
        border-color: #4b6cb7;
        background-color: #ffffff;
        box-shadow: 0 0 0 3px rgba(75, 108, 183, 0.15);
        outline: none;
    }

    .btn-submit-custom {
        background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
        color: #ffffff;
        border: 0;
        border-radius: 10px;
        padding: 0.8rem 1.5rem;
        font-weight: 600;
        font-size: 0.95rem;
        width: 100%;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(75, 108, 183, 0.2);
    }

    .btn-submit-custom:hover {
        box-shadow: 0 8px 20px rgba(75, 108, 183, 0.35);
        transform: translateY(-1px);
    }

    .btn-submit-custom:active {
        transform: translateY(0);
    }

    .login-error-alert {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-radius: 8px;
        padding: 0.65rem 0.85rem;
        margin-bottom: 1.25rem;
        color: #dc2626;
        font-size: 0.85rem;
    }

    .login-card-footer {
        text-align: center;
        margin-top: 1.5rem;
        font-size: 0.85rem;
    }

    .login-card-footer a {
        color: #4b6cb7;
        text-decoration: none;
        font-weight: 600;
        transition: color 0.2s ease;
    }

    .login-card-footer a:hover {
        color: #182848;
        text-decoration: underline;
    }
</style>

<div class="login-wrapper">
    <div class="login-card">
        <div class="login-card-header">
            <div class="login-brand-icon">
                <i class="fa-thin fa-shield-keyhole"></i>
            </div>
            <h3><?php echo htmlspecialchars($translations['LOGIN_PAGE_HEADER']); ?></h3>
            <p><?php echo htmlspecialchars($translations['APP_NAME']); ?></p>
        </div>
        <div class="login-card-body">
            <?php if (!empty($error)): ?>
                <div class="login-error-alert">
                    <i class="fa-solid fa-circle-exclamation text-danger"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <!-- Central OAuth SSO Login -->
            <a href="?page=user&action=oauth-login" class="sso-btn">
                <i class="fa-thin fa-key"></i>
                <span><?php echo htmlspecialchars($translations['LOGIN_SSO_BTN']); ?></span>
            </a>

            <div class="divider-container">
                <span class="divider-text"><?php echo htmlspecialchars($translations['OR_DIVIDER']); ?></span>
            </div>

            <!-- Local login -->
            <form method="post" action="">
                <div class="form-group-custom">
                    <label for="username"><?php echo htmlspecialchars($translations['USERNAME']); ?>:</label>
                    <div class="input-icon-wrapper">
                        <i class="fa-thin fa-user"></i>
                        <input type="text" name="username" id="username" class="form-input-custom" required placeholder="Enter username">
                    </div>
                </div>
                <div class="form-group-custom">
                    <label for="password"><?php echo htmlspecialchars($translations['PASSWORD']); ?>:</label>
                    <div class="input-icon-wrapper">
                        <i class="fa-thin fa-lock"></i>
                        <input type="password" name="password" id="password" class="form-input-custom" required placeholder="Enter password">
                    </div>
                </div>
                <button type="submit" class="btn-submit-custom">
                    <i class="fa-thin fa-right-to-bracket me-1"></i> Login
                </button>
            </form>

            <div class="login-card-footer">
                <a href="?page=user&action=user-register">
                    <i class="fa-thin fa-user-plus me-1"></i> <?php echo htmlspecialchars($translations['NO_ACCOUNT_REGISTER']); ?>
                </a>
            </div>
        </div>
    </div>
</div>
