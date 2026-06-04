<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Company Connect</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('css/variables.css') ?>">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Outfit', sans-serif;
        }

        body {
            background-color: var(--bg-primary);
            color: var(--text-primary);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 220px;
            background-color: var(--primary-color);
            z-index: 1;
        }

        .login-container {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 450px;
            background: var(--bg-panel);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 40px;
            border: 1px solid var(--border-color);
        }

        .login-header {
            text-align: center;
            margin-bottom: 25px;
        }

        .login-logo {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 10px;
        }

        .login-logo span {
            color: var(--accent-color);
        }

        .login-subtitle {
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .form-input {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            outline: none;
            background: var(--bg-input);
            color: var(--text-primary);
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .form-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(7, 94, 84, 0.15);
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background-color: var(--primary-color);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(7, 94, 84, 0.2);
            margin-bottom: 15px;
        }

        .btn-submit:hover {
            background-color: var(--secondary-color);
        }

        .back-link {
            display: block;
            text-align: center;
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.2s ease;
        }

        .back-link:hover {
            color: var(--primary-color);
            text-decoration: underline;
        }

        .error-banner {
            background-color: rgba(220, 53, 69, 0.1);
            border-left: 4px solid #dc3545;
            color: #dc3545;
            padding: 12px;
            border-radius: 4px;
            font-size: 0.85rem;
            margin-bottom: 20px;
        }

        .success-banner {
            background-color: rgba(37, 211, 102, 0.1);
            border-left: 4px solid var(--accent-color);
            color: #128c7e;
            padding: 12px;
            border-radius: 4px;
            font-size: 0.85rem;
            margin-bottom: 20px;
            display: none;
        }

        .loading-spinner {
            display: inline-block;
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 0.8s ease-in-out infinite;
            margin-right: 8px;
            vertical-align: middle;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>

    <div class="login-container">
        <div class="login-header">
            <h1 class="login-logo">Company<span>Connect</span></h1>
            <p class="login-subtitle">Set New Account Password</p>
        </div>

        <div id="errorBanner" class="error-banner" style="display: <?= $isValid ? 'none' : 'block' ?>;">
            <?= $isValid ? '' : 'This password reset link is invalid or has expired.' ?>
        </div>
        <div id="successBanner" class="success-banner"></div>

        <?php if ($isValid): ?>
        <form id="resetForm" method="POST">
            <input type="hidden" name="email" value="<?= Validator::escape($email) ?>">
            <input type="hidden" name="expires" value="<?= $expires ?>">
            <input type="hidden" name="token" value="<?= Validator::escape($token) ?>">

            <div class="form-group">
                <label class="form-label" for="password">New Password</label>
                <input class="form-input" type="password" id="password" name="password" required placeholder="Minimum 6 characters">
            </div>

            <div class="form-group">
                <label class="form-label" for="confirm_password">Confirm New Password</label>
                <input class="form-input" type="password" id="confirm_password" name="confirm_password" required placeholder="Re-enter password">
            </div>

            <button type="submit" class="btn-submit" id="btnSubmit">Reset Password</button>
        </form>
        <?php endif; ?>

        <a href="<?= base_url('login') ?>" class="back-link" style="margin-top: 15px;">Back to Login</a>
    </div>

    <?php if ($isValid): ?>
    <script>
        document.getElementById('resetForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const btn = document.getElementById('btnSubmit');
            const errorBanner = document.getElementById('errorBanner');
            const successBanner = document.getElementById('successBanner');
            
            errorBanner.style.display = 'none';
            successBanner.style.display = 'none';
            btn.disabled = true;
            btn.innerHTML = '<span class="loading-spinner"></span>Updating...';

            const formData = new FormData(this);
            const data = {};
            formData.forEach((val, key) => data[key] = val);

            try {
                const response = await fetch('<?= base_url('reset-password') ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(data)
                });

                const result = await response.json();
                
                if (response.ok) {
                    successBanner.textContent = result.message;
                    successBanner.style.display = 'block';
                    document.getElementById('resetForm').style.display = 'none';
                    btn.disabled = false;
                    btn.textContent = 'Reset Password';
                } else {
                    errorBanner.textContent = result.errors.password || result.errors.confirm_password || result.errors.form || 'An error occurred resetting password.';
                    errorBanner.style.display = 'block';
                    btn.disabled = false;
                    btn.textContent = 'Reset Password';
                }
            } catch (err) {
                console.error(err);
                errorBanner.textContent = 'A system or network error occurred.';
                errorBanner.style.display = 'block';
                btn.disabled = false;
                btn.textContent = 'Reset Password';
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>
