<?php
session_start();

if (isset($_SESSION["id_usuario"])) {
    header("Location: views/dashboard.php");
    exit;
}

$error = $_GET["error"] ?? "";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Peluquería App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">

    <style>
        body {
            min-height: 100vh;
            margin: 0;
            background: linear-gradient(135deg, #111827 0%, #1f2937 45%, #374151 100%);
        }

        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }

        .login-box {
            width: 100%;
            max-width: 480px;
        }

        .login-logo-wrap {
            display: flex;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        .login-logo {
            height: 74px;
            width: auto;
            display: block;
        }

        .login-card {
            background: #ffffff;
            border: 0;
            border-radius: 2rem;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.20);
            overflow: hidden;
        }

        .login-card .card-body {
            padding: 2.2rem;
        }

        .login-title {
            font-size: clamp(2rem, 5vw, 3rem);
            font-weight: 700;
            text-align: center;
            color: #0f172a;
            margin-bottom: .5rem;
        }

        .login-subtitle {
            text-align: center;
            color: #6b7280;
            font-size: 1.05rem;
            margin-bottom: 2rem;
        }

        .form-label {
            font-weight: 600;
            color: #374151;
            margin-bottom: .6rem;
        }

        .form-control {
            min-height: 54px;
            border-radius: 1rem;
            padding: 0.9rem 1rem;
            font-size: 1rem;
        }

        .form-control:focus {
            border-color: #111827;
            box-shadow: 0 0 0 0.2rem rgba(17, 24, 39, 0.10);
        }

        .password-group .form-control {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        .toggle-password-btn {
            min-width: 90px;
            border-top-right-radius: 1rem;
            border-bottom-right-radius: 1rem;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
            font-size: 1rem;
            color: #6b7280;
        }

        .btn-login {
            min-height: 56px;
            border-radius: 1.2rem;
            font-size: 1.05rem;
            font-weight: 600;
            background: linear-gradient(90deg, #1f2937 0%, #111827 100%);
            border: none;
        }

        .btn-login:hover {
            opacity: 0.95;
        }

        .login-footer-text {
            text-align: center;
            color: #6b7280;
            margin-top: 1.6rem;
            margin-bottom: 0;
            font-size: 1rem;
        }

        @media (max-width: 575.98px) {
            .login-box {
                max-width: 100%;
            }

            .login-logo {
                height: 64px;
            }

            .login-card {
                border-radius: 1.8rem;
            }

            .login-card .card-body {
                padding: 1.6rem;
            }

            .login-subtitle {
                font-size: 1rem;
            }

            .toggle-password-btn {
                min-width: 82px;
            }
        }
    </style>
</head>
<body>

<div class="login-wrapper">
    <div class="login-box">

        <!-- LOGO FUERA DE LA TARJETA -->
        <div class="login-logo-wrap">
            <img src="assets/img/logo.png" alt="Logo Peluquería App" class="login-logo">
        </div>

        <div class="card login-card">
            <div class="card-body">
                <h1 class="login-title">Iniciar Sesión</h1>
                <p class="login-subtitle">Accede al sistema de gestión de peluquería</p>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form action="controllers/AuthController.php" method="POST">
                    <input type="hidden" name="accion" value="login">

                    <div class="mb-4">
                        <label for="email" class="form-label">Correo electrónico</label>
                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            placeholder="ejemplo@correo.com"
                            required
                        >
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Contraseña</label>
                        <div class="input-group password-group">
                            <input
                                type="password"
                                class="form-control"
                                id="password"
                                name="password"
                                placeholder="Introduce tu contraseña"
                                required
                            >
                            <button type="button" class="btn btn-outline-secondary toggle-password-btn" id="togglePassword">
                                Ver
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-dark w-100 btn-login">Entrar</button>
                </form>

                <p class="login-footer-text">
                </p>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const passwordInput = document.getElementById("password");
    const toggleButton = document.getElementById("togglePassword");

    toggleButton.addEventListener("click", function () {
        const isPassword = passwordInput.type === "password";
        passwordInput.type = isPassword ? "text" : "password";
        toggleButton.textContent = isPassword ? "Ocultar" : "Ver";
    });
});
</script>

</body>
</html>