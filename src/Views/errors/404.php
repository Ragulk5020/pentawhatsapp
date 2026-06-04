<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Outfit', sans-serif;
        }

        body {
            background-color: #F0F2F5;
            color: #111B21;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            text-align: center;
            padding: 20px;
        }

        .error-code {
            font-size: 7.5rem;
            font-weight: 700;
            color: #075E54;
            line-height: 1;
            margin-bottom: 10px;
            text-shadow: 0 4px 10px rgba(7, 94, 84, 0.15);
        }

        .error-title {
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .error-desc {
            font-size: 1rem;
            color: #54656F;
            max-width: 450px;
            margin-bottom: 30px;
            line-height: 1.5;
        }

        .btn-home {
            padding: 12px 24px;
            background-color: #075E54;
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(7, 94, 84, 0.2);
        }

        .btn-home:hover {
            background-color: #128C7E;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>
    <div class="error-code">404</div>
    <h1 class="error-title">Page Not Found</h1>
    <p class="error-desc">The requested resource could not be found or you may not have authorization to view it. Please check the URL or contact your systems administrator.</p>
    <a href="<?= base_url() ?>" class="btn-home">Return to Dashboard</a>
</body>
</html>
