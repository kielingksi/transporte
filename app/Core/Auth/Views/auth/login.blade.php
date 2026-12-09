<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="dark">
    <title>Login - Gestão Empresa</title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- AdminLTE -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    
    <style>
        :root {
            --bg: #0b1220;
            --surface: #152238;
            --text: #ffffff;
            --muted: #d6e4ff;
            --border: #7eb6ff;
            --focus: #ffe066;
            --btn: #1e6fff;
        }

        html, body, .login-page {
            background: #0b1220 !important;
            color: var(--text) !important;
            font-size: 18px !important;
            line-height: 1.5 !important;
        }

        .login-page {
            position: relative;
            overflow: hidden;
        }

        .fundo-entrada-telefonia,
        .fundo-entrada-transporte {
            position: fixed;
            top: 0;
            bottom: 0;
            width: 52%;
            background-size: cover;
            background-position: center;
            opacity: 0.82;
            filter: brightness(1.7) contrast(1.12) saturate(1.15);
            pointer-events: none;
            z-index: 0;
        }

        .fundo-entrada-telefonia {
            left: 0;
            background-image: url('{{ asset('img/entrada/fundo-telefonia.jpg') }}');
            -webkit-mask-image: linear-gradient(to right, #000 68%, transparent 100%);
            mask-image: linear-gradient(to right, #000 68%, transparent 100%);
        }

        .fundo-entrada-transporte {
            right: 0;
            background-image: url('{{ asset('img/entrada/fundo-transportadora.jpg') }}');
            -webkit-mask-image: linear-gradient(to left, #000 68%, transparent 100%);
            mask-image: linear-gradient(to left, #000 68%, transparent 100%);
        }

        .login-box { background: transparent !important; width: 420px; max-width: 95%; position: relative; z-index: 1; }

        .login-logo a {
            color: #ffffff !important;
            font-size: 2rem !important;
            font-weight: 700 !important;
        }

        .card, .login-card-body {
            background: var(--surface) !important;
            border: 2px solid var(--border) !important;
            border-radius: 12px !important;
            color: var(--text) !important;
        }

        .login-box-msg, .icheck-primary label, label {
            color: #ffffff !important;
            font-size: 1.05rem !important;
            font-weight: 600 !important;
        }

        .form-control {
            background: #0b1220 !important;
            border: 2px solid var(--border) !important;
            color: #ffffff !important;
            font-size: 1.125rem !important;
            min-height: 48px !important;
            padding: 12px 14px !important;
        }

        .form-control::placeholder { color: #b8c9e8 !important; opacity: 1 !important; }

        .form-control:focus, .btn:focus, #togglePassword:focus, a:focus, input:focus {
            outline: 3px solid var(--focus) !important;
            outline-offset: 2px !important;
            box-shadow: none !important;
            border-color: var(--focus) !important;
        }

        .input-group-text {
            background: #0b1220 !important;
            border: 2px solid var(--border) !important;
            border-left: none !important;
            color: #ffe066 !important;
        }

        #togglePassword { cursor: pointer !important; min-width: 48px; min-height: 48px; }
        #togglePassword .fa-eye, #togglePassword .fa-eye-slash { color: #ffe066 !important; }

        .btn-primary {
            background: var(--btn) !important;
            border: 2px solid #9ec5ff !important;
            color: #ffffff !important;
            font-size: 1.125rem !important;
            font-weight: 700 !important;
            min-height: 48px !important;
        }

        .btn-primary:hover, .btn-primary:focus {
            background: #3d86ff !important;
            color: #ffffff !important;
        }

        .alert-success { background: #0f3d24 !important; border: 2px solid #7CFFB2 !important; color: #ffffff !important; }
        .alert-danger { background: #5c1010 !important; border: 2px solid #ff8a8a !important; color: #ffffff !important; }
        .invalid-feedback { color: #ffb4b4 !important; font-size: 1rem !important; font-weight: 700 !important; display: block; }

        .close { color: #ffffff !important; opacity: 1 !important; }
        .sr-only {
            position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
            overflow: hidden; clip: rect(0,0,0,0); border: 0;
        }

        html {
            -webkit-text-size-adjust: 100%;
            text-size-adjust: 100%;
        }

        @media (max-width: 575.98px) {
            html, body, .login-page {
                font-size: 16px !important;
            }

            .login-box {
                width: 100% !important;
                max-width: 100%;
                margin: 12px auto;
                padding: 0 10px;
            }

            .login-logo a {
                font-size: 1.5rem !important;
            }

            .form-control,
            .btn-primary {
                font-size: 1rem !important;
            }
        }
    </style>
</head>
<body class="hold-transition login-page">
<div class="fundo-entrada-telefonia" aria-hidden="true"></div>
<div class="fundo-entrada-transporte" aria-hidden="true"></div>
<div class="login-box">
    <div class="login-logo">
        <a href="{{ route('site') }}"><b>Gestão</b>Empresa</a>
    </div>
    
    <div class="card">
        <div class="card-body login-card-body">
            <p class="login-box-msg">Faça login para iniciar sua sessão</p>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            <form action="{{ route('login') }}" method="post">
                @csrf
                
                <div class="form-group mb-3">
                    <label for="cpf">CPF</label>
                    <div class="input-group">
                        <input type="text" class="form-control @error('cpf') is-invalid @enderror"
                               placeholder="000.000.000-00" name="cpf" id="cpf" value="{{ old('cpf') }}"
                               maxlength="14" autocomplete="username" required
                               aria-required="true" aria-describedby="cpf-ajuda @error('cpf') cpf-erro @enderror">
                        <div class="input-group-append">
                            <div class="input-group-text" aria-hidden="true">
                                <span class="fas fa-user"></span>
                            </div>
                        </div>
                    </div>
                    <small id="cpf-ajuda" class="d-block mt-1" style="color:#d6e4ff;">Informe o CPF com 11 dígitos.</small>
                    @error('cpf')
                        <div class="invalid-feedback" id="cpf-erro" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label for="password">Senha</label>
                    <div class="input-group">
                        <input type="password" class="form-control @error('password') is-invalid @enderror"
                               placeholder="Digite sua senha" name="password" id="password" required
                               autocomplete="current-password" aria-required="true">
                        <div class="input-group-append">
                            <div class="input-group-text" aria-hidden="true">
                                <span class="fas fa-lock"></span>
                            </div>
                            <button type="button" class="input-group-text" id="togglePassword"
                                    aria-label="Mostrar senha" aria-pressed="false">
                                <span class="fas fa-eye" id="eyeIcon" aria-hidden="true"></span>
                            </button>
                        </div>
                    </div>
                    @error('password')
                        <div class="invalid-feedback" role="alert">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="row">
                    <div class="col-8">
                        <div class="icheck-primary">
                            <input type="checkbox" id="remember" name="remember">
                            <label for="remember">
                                Lembrar-me
                            </label>
                        </div>
                    </div>
                    <div class="col-4">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-sign-in-alt me-1"></i>Entrar
                        </button>
                    </div>
                </div>
            </form>

            <p class="text-center mt-3 mb-0">
                <a href="{{ route('site') }}" style="color:#9ec5ff;font-weight:700;">Voltar ao site</a>
            </p>

        </div>
    </div>
</div>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Bootstrap 4 -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>

<script>
$(document).ready(function() {
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
    
    // Aplicar máscara de CPF no campo de login
    function aplicarMascaraCPF(campo) {
        var valor = campo.value.replace(/\D/g, ''); // Remove tudo que não é dígito
        
        if (valor.length <= 11) {
            // Aplica máscara: 000.000.000-00
            valor = valor.replace(/(\d{3})(\d)/, '$1.$2');
            valor = valor.replace(/(\d{3})(\d)/, '$1.$2');
            valor = valor.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        }
        
        campo.value = valor;
    }
    
    // Aplicar máscara enquanto digita
    $('#cpf').on('input', function() {
        aplicarMascaraCPF(this);
    });
    
    // Aplicar máscara ao colar texto
    $('#cpf').on('paste', function(e) {
        var campo = this;
        setTimeout(function() {
            aplicarMascaraCPF(campo);
        }, 10);
    });
    
    // Aplicar máscara ao carregar se já tiver valor (caso de erro de validação)
    if ($('#cpf').val()) {
        aplicarMascaraCPF($('#cpf')[0]);
    }
    
    // Mostrar/Ocultar senha
    $('#togglePassword').on('click', function() {
        var passwordField = $('#password');
        var eyeIcon = $('#eyeIcon');
        
        if (passwordField.attr('type') === 'password') {
            passwordField.attr('type', 'text');
            eyeIcon.removeClass('fa-eye').addClass('fa-eye-slash');
            $(this).attr('aria-label', 'Ocultar senha').attr('aria-pressed', 'true');
        } else {
            passwordField.attr('type', 'password');
            eyeIcon.removeClass('fa-eye-slash').addClass('fa-eye');
            $(this).attr('aria-label', 'Mostrar senha').attr('aria-pressed', 'false');
        }
    });
});
</script>
</body>
</html>
