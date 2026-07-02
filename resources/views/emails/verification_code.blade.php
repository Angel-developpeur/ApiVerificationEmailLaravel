<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Código de Verificación</title>
    <style>
        body {
            font-family: 'Outfit', 'Inter', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #f3f4f6;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
        }
        .container {
            max-width: 600px;
            margin: 40px auto;
            padding: 20px;
        }
        .card {
            background-color: #ffffff;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border: 1px solid #e5e7eb;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo {
            font-size: 24px;
            font-weight: 800;
            color: #4f46e5;
            letter-spacing: -0.05em;
        }
        h1 {
            color: #111827;
            font-size: 22px;
            font-weight: 700;
            text-align: center;
            margin-top: 0;
            margin-bottom: 12px;
        }
        p {
            color: #4b5563;
            font-size: 16px;
            line-height: 1.5;
            margin-top: 0;
            margin-bottom: 24px;
            text-align: center;
        }
        .code-container {
            background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%);
            border: 2px dashed #8b5cf6;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            margin-bottom: 30px;
        }
        .code {
            font-size: 36px;
            font-weight: 800;
            letter-spacing: 0.25em;
            color: #5b21b6;
            margin: 0;
        }
        .footer {
            text-align: center;
            font-size: 13px;
            color: #9ca3af;
            margin-top: 30px;
            line-height: 1.4;
        }
        .footer a {
            color: #4f46e5;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="header">
                <span class="logo">Laravel API</span>
            </div>
            <h1>Verifica tu dirección de correo</h1>
            <p>Has solicitado un código de verificación de correo electrónico. Utiliza el siguiente código para completar el proceso. Este código es válido por 30 minutos.</p>
            <div class="code-container">
                <div class="code">{{ $code }}</div>
            </div>
            <p style="font-size: 14px; margin-bottom: 0;">Si no solicitaste este código, puedes ignorar este mensaje de forma segura.</p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} Laravel API. Todos los derechos reservados.<br>
            Este es un correo automático, por favor no respondas a este mensaje.
        </div>
    </div>
</body>
</html>
