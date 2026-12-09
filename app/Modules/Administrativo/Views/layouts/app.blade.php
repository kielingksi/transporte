@php
use Illuminate\Support\Facades\Auth;

// Verificar perfil do usuário para controle de acesso
$userPerfil = function_exists('perfilDoUsuario') ? perfilDoUsuario(Auth::user()) : (Auth::user()->perfil ?? Auth::user()->access_level ?? null);
$isMaster = function_exists('usuarioEhMaster') ? usuarioEhMaster(Auth::user()) : ($userPerfil === 'master');
$isParceiro = ($userPerfil === 'parceiro');
$isEmpresa = ($userPerfil === 'empresa');
$isAdmin = ($userPerfil === 'admin');
$empresaUsuario = Auth::user()->empresa ?? null;
$nomeEmpresaUsuario = $empresaUsuario
    ? ($empresaUsuario->nome_fantasia ?: ($empresaUsuario->razao_social ?? null))
    : null;
$isEmbeddedFrame = request()->boolean('embedded');
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="dark">
    <script>
        try {
            if (localStorage.getItem('temaSistema') === 'azul' || localStorage.getItem('temaSistema') === 'claro') {
                document.documentElement.classList.add('tema-azul');
            }
        } catch (e) {}
    </script>
    <title>@yield('title', 'Gestão Empresa')</title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- Theme style -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
    <!-- Select2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
    
    <!-- Custom Background Color -->
    <style>
        html, body, .wrapper, .content-wrapper, .content, .container-fluid, .main-footer {
            background-color: #0b1220 !important;
            color: #ffffff !important;
        }

        body {
            font-size: 16px !important;
            line-height: 1.5 !important;
        }

        a:focus, button:focus, .nav-link:focus, .form-control:focus, .btn:focus, input:focus {
            outline: 3px solid #ffe066 !important;
            outline-offset: 2px !important;
        }

        .card, .card-body, .card-header, .card-footer {
            background-color: #152238 !important;
            color: #ffffff !important;
            border-color: #7eb6ff !important;
        }

        .card-title, h1, h2, h3, .breadcrumb, .breadcrumb-item, .breadcrumb-item.active {
            color: #ffffff !important;
        }

        .table {
            border-collapse: collapse !important;
            border: 1px solid #7eb6ff !important;
            color: #ffffff !important;
        }

        .table thead th {
            background-color: #0b1220 !important;
            color: #ffe066 !important;
            border: 1px solid #7eb6ff !important;
            font-weight: bold !important;
            font-size: 16px !important;
            padding: 12px 8px !important;
        }

        .table tbody tr:nth-child(even) {
            background-color: #152238 !important;
            color: #ffffff !important;
        }

        .table tbody tr:nth-child(odd) {
            background-color: #1c2e4a !important;
            color: #ffffff !important;
        }

        .table tbody td, .table-borderless td {
            border-color: #3d5578 !important;
            color: #ffffff !important;
            font-size: 16px !important;
            padding: 10px 8px !important;
        }

        .table tbody tr:hover {
            background-color: #27436b !important;
        }

        .alert-success { background: #0f3d24 !important; border: 2px solid #7CFFB2 !important; color: #ffffff !important; }
        .alert-danger { background: #5c1010 !important; border: 2px solid #ff8a8a !important; color: #ffffff !important; }
        .alert-info { background: #12345c !important; border: 2px solid #7eb6ff !important; color: #ffffff !important; }

        .form-control, .form-control:focus {
            background: #0b1220 !important;
            color: #ffffff !important;
            border: 2px solid #7eb6ff !important;
            font-size: 16px !important;
        }

        .btn { min-height: 44px; font-weight: 700; }
        .badge-primary { background: #1e6fff !important; color: #ffffff !important; font-size: 0.95rem; }
        .text-muted { color: #d6e4ff !important; }
        .dropdown-menu { background: #152238 !important; border: 1px solid #7eb6ff !important; }
        .dropdown-item { color: #ffffff !important; }
        .dropdown-item:hover, .dropdown-item:focus { background: #27436b !important; color: #ffe066 !important; }

        .skip-link {
            position: absolute; left: -999px; top: 8px; z-index: 2000;
            background: #ffe066; color: #000; padding: 8px 16px; font-weight: 700;
        }
        .skip-link:focus { left: 8px; }

        /* Fundo principal do sistema */
        
        /* Sidebar - Azul Marinho */
        .main-sidebar {
            background-color: #000080 !important; /* Azul marinho */
        }
        
        .sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link.active {
            background-color: #000080 !important;
            color: #ffffff !important;
        }
        
        .sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link:hover {
            background-color: #000080 !important;
            color: #ffffff !important;
        }
        
        .sidebar-dark-primary .nav-sidebar .nav-link {
            color: #ffffff !important;
        }
        
        .sidebar-dark-primary .nav-sidebar .nav-link:hover {
            color: #ffffff !important;
        }
        
        .sidebar-dark-primary .nav-sidebar .nav-treeview .nav-link {
            color: #ffffff !important;
        }
        
        .sidebar-dark-primary .nav-sidebar .nav-treeview .nav-link:hover {
            background-color: #000080 !important;
            color: #ffffff !important;
        }
        
        .sidebar-dark-primary .nav-sidebar .nav-treeview .nav-link.active {
            background-color: #000080 !important;
            color: #ffffff !important;
        }
        
        .sidebar-dark-primary .nav-sidebar .nav-header {
            color: #ffffff !important;
        }
        
        .sidebar-dark-primary .brand-link {
            background-color: #000080 !important;
            color: #ffffff !important;
        }
        
        .sidebar-dark-primary .brand-link:hover {
            background-color: #000080 !important;
            color: #ffffff !important;
        }
        
        /* Menu Cadastro - Cores originais */
        .nav-sidebar .nav-item:has(.nav-link:contains("Cadastro")) .nav-link {
            background-color: #007bff !important; /* Azul original */
            color: #ffffff !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Cadastro")) .nav-link:hover {
            background-color: #0056b3 !important; /* Azul mais escuro no hover */
            color: #ffffff !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Cadastro")) .nav-link.active {
            background-color: #007bff !important;
            color: #ffffff !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Cadastro")) .nav-treeview .nav-link {
            background-color: #007bff !important;
            color: #ffffff !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Cadastro")) .nav-treeview .nav-link:hover {
            background-color: #0056b3 !important;
            color: #ffffff !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Cadastro")) .nav-treeview .nav-link.active {
            background-color: #007bff !important;
            color: #ffffff !important;
        }
        
        /* Separadores cinzas */
        .nav-sidebar .nav-item:has(.nav-link:contains("Cadastro"))::before {
            content: '';
            display: block;
            height: 1px;
            background-color: #6c757d;
            margin: 8px 0;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Cadastro"))::after {
            content: '';
            display: block;
            height: 1px;
            background-color: #6c757d;
            margin: 8px 0;
        }
        
        /* Menu Telecom - Cores originais */
        .nav-sidebar .nav-item:has(.nav-link:contains("Telecom")) .nav-link {
            background-color: #28a745 !important; /* Verde original */
            color: #ffffff !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Telecom")) .nav-link:hover {
            background-color: #1e7e34 !important; /* Verde mais escuro no hover */
            color: #ffffff !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Telecom")) .nav-link.active {
            background-color: #28a745 !important;
            color: #ffffff !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Telecom")) .nav-treeview .nav-link {
            background-color: #28a745 !important;
            color: #ffffff !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Telecom")) .nav-treeview .nav-link:hover {
            background-color: #1e7e34 !important;
            color: #ffffff !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Telecom")) .nav-treeview .nav-link.active {
            background-color: #28a745 !important;
            color: #ffffff !important;
        }
        
        /* Separador para Telecom */
        .nav-sidebar .nav-item:has(.nav-link:contains("Telecom"))::before {
            content: '';
            display: block;
            height: 1px;
            background-color: #6c757d;
            margin: 8px 0;
        }
        
        /* Molduras brancas para categorias */
        .nav-sidebar .nav-item:has(.nav-link:contains("Cadastro")) {
            border: 1px solid #ffffff !important;
            border-radius: 4px !important;
            margin: 4px 8px !important;
            background-color: transparent !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Telecom")) {
            border: 1px solid #ffffff !important;
            border-radius: 4px !important;
            margin: 4px 8px !important;
            background-color: transparent !important;
        }
        
        /* Submenus com fundo azul celeste */
        .nav-sidebar .nav-item:has(.nav-link:contains("Cadastro")) .nav-treeview {
            background-color: #87ceeb !important; /* Azul celeste */
            border-radius: 0 0 4px 4px !important;
            margin-top: -1px !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Telecom")) .nav-treeview {
            background-color: #87ceeb !important; /* Azul celeste */
            border-radius: 0 0 4px 4px !important;
            margin-top: -1px !important;
        }
        
        /* Links dos submenus */
        .nav-sidebar .nav-item:has(.nav-link:contains("Cadastro")) .nav-treeview .nav-link {
            background-color: transparent !important;
            color: #000000 !important; /* Texto preto para contraste */
            padding: 8px 20px !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Cadastro")) .nav-treeview .nav-link:hover {
            background-color: #b0e0e6 !important; /* Azul celeste mais claro no hover */
            color: #000000 !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Cadastro")) .nav-treeview .nav-link.active {
            background-color: #b0e0e6 !important;
            color: #000000 !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Telecom")) .nav-treeview .nav-link {
            background-color: transparent !important;
            color: #000000 !important; /* Texto preto para contraste */
            padding: 8px 20px !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Telecom")) .nav-treeview .nav-link:hover {
            background-color: #b0e0e6 !important; /* Azul celeste mais claro no hover */
            color: #000000 !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Telecom")) .nav-treeview .nav-link.active {
            background-color: #b0e0e6 !important;
            color: #000000 !important;
        }
        
        /* Ícones de seta nos submenus */
        .nav-sidebar .nav-item:has(.nav-link:contains("Cadastro")) .nav-treeview .nav-icon {
            font-family: "Font Awesome 5 Free" !important;
            font-weight: 900 !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Cadastro")) .nav-treeview .nav-icon::before {
            content: "\f061" !important; /* Seta para direita */
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Telecom")) .nav-treeview .nav-icon {
            font-family: "Font Awesome 5 Free" !important;
            font-weight: 900 !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Telecom")) .nav-treeview .nav-icon::before {
            content: "\f061" !important; /* Seta para direita */
        }
        
        /* Menu Logística - Cores originais */
        .nav-sidebar .nav-item:has(.nav-link:contains("Logística")) .nav-link {
            background-color: #ffc107 !important; /* Amarelo original */
            color: #000000 !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Logística")) .nav-link:hover {
            background-color: #e0a800 !important; /* Amarelo mais escuro no hover */
            color: #000000 !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Logística")) .nav-link.active {
            background-color: #ffc107 !important;
            color: #000000 !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Logística")) .nav-treeview .nav-link {
            background-color: #ffc107 !important;
            color: #000000 !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Logística")) .nav-treeview .nav-link:hover {
            background-color: #e0a800 !important;
            color: #000000 !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Logística")) .nav-treeview .nav-link.active {
            background-color: #ffc107 !important;
            color: #000000 !important;
        }
        
        /* Separador para Logística */
        .nav-sidebar .nav-item:has(.nav-link:contains("Logística"))::before {
            content: '';
            display: block;
            height: 1px;
            background-color: #6c757d;
            margin: 8px 0;
        }
        
        /* Moldura branca para Logística */
        .nav-sidebar .nav-item:has(.nav-link:contains("Logística")) {
            border: 1px solid #ffffff !important;
            border-radius: 4px !important;
            margin: 4px 8px !important;
            background-color: transparent !important;
        }
        
        /* Submenus com fundo azul celeste */
        .nav-sidebar .nav-item:has(.nav-link:contains("Logística")) .nav-treeview {
            background-color: #87ceeb !important; /* Azul celeste */
            border-radius: 0 0 4px 4px !important;
            margin-top: -1px !important;
        }
        
        /* Links dos submenus */
        .nav-sidebar .nav-item:has(.nav-link:contains("Logística")) .nav-treeview .nav-link {
            background-color: transparent !important;
            color: #000000 !important; /* Texto preto para contraste */
            padding: 8px 20px !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Logística")) .nav-treeview .nav-link:hover {
            background-color: #b0e0e6 !important; /* Azul celeste mais claro no hover */
            color: #000000 !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Logística")) .nav-treeview .nav-link.active {
            background-color: #b0e0e6 !important;
            color: #000000 !important;
        }
        
        /* Ícones de seta nos submenus */
        .nav-sidebar .nav-item:has(.nav-link:contains("Logística")) .nav-treeview .nav-icon {
            font-family: "Font Awesome 5 Free" !important;
            font-weight: 900 !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Logística")) .nav-treeview .nav-icon::before {
            content: "\f061" !important; /* Seta para direita */
        }
        
        /* Menu Configurações - Cor roxa */
        .nav-sidebar .nav-item:has(.nav-link:contains("Configurações")) .nav-link {
            background-color: #6f42c1 !important; /* Roxo */
            color: #ffffff !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Configurações")) .nav-link:hover {
            background-color: #5a32a3 !important; /* Roxo mais escuro no hover */
            color: #ffffff !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Configurações")) .nav-link.active {
            background-color: #6f42c1 !important;
            color: #ffffff !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Configurações")) .nav-treeview .nav-link {
            background-color: #6f42c1 !important;
            color: #ffffff !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Configurações")) .nav-treeview .nav-link:hover {
            background-color: #5a32a3 !important;
            color: #ffffff !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Configurações")) .nav-treeview .nav-link.active {
            background-color: #6f42c1 !important;
            color: #ffffff !important;
        }
        
        /* Separador para Configurações */
        .nav-sidebar .nav-item:has(.nav-link:contains("Configurações"))::before {
            content: '';
            display: block;
            height: 1px;
            background-color: #6c757d;
            margin: 8px 0;
        }
        
        /* Moldura branca para Configurações */
        .nav-sidebar .nav-item:has(.nav-link:contains("Configurações")) {
            border: 1px solid #ffffff !important;
            border-radius: 4px !important;
            margin: 4px 8px !important;
            background-color: transparent !important;
        }
        
        /* Submenus com fundo roxo claro */
        .nav-sidebar .nav-item:has(.nav-link:contains("Configurações")) .nav-treeview {
            background-color: #d1c4e9 !important; /* Roxo claro */
            border-radius: 0 0 4px 4px !important;
            margin-top: -1px !important;
        }
        
        /* Links dos submenus */
        .nav-sidebar .nav-item:has(.nav-link:contains("Configurações")) .nav-treeview .nav-link {
            background-color: transparent !important;
            color: #000000 !important; /* Texto preto para contraste */
            padding: 8px 20px !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Configurações")) .nav-treeview .nav-link:hover {
            background-color: #b39ddb !important; /* Roxo claro mais escuro no hover */
            color: #000000 !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Configurações")) .nav-treeview .nav-link.active {
            background-color: #b39ddb !important;
            color: #000000 !important;
        }
        
        /* Ícones de seta nos submenus */
        .nav-sidebar .nav-item:has(.nav-link:contains("Configurações")) .nav-treeview .nav-icon {
            font-family: "Font Awesome 5 Free" !important;
            font-weight: 900 !important;
        }
        
        .nav-sidebar .nav-item:has(.nav-link:contains("Configurações")) .nav-treeview .nav-icon::before {
            content: "\f061" !important; /* Seta para direita */
        }

        html {
            -webkit-text-size-adjust: 100%;
            text-size-adjust: 100%;
        }

        html, body {
            overflow-x: hidden;
        }

        img, svg, video, canvas {
            max-width: 100%;
            height: auto;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .content .table {
            width: 100%;
        }

        #btn-preview-celular.ativo {
            color: #ffe066 !important;
        }

        #btn-preview-celular .rotulo-preview-celular {
            font-weight: 700;
            margin-left: 6px;
        }

        body.menu-lateral-oculto .main-sidebar {
            display: none !important;
        }

        body.menu-lateral-oculto .main-header,
        body.menu-lateral-oculto .content-wrapper,
        body.menu-lateral-oculto .main-footer {
            margin-left: 0 !important;
        }

        body.menu-lateral-oculto [data-widget="pushmenu"] {
            display: none !important;
        }

        body.embedded-frame .skip-link,
        body.embedded-frame .main-header,
        body.embedded-frame .main-sidebar,
        body.embedded-frame .main-footer {
            display: none !important;
        }

        body.embedded-frame .content-wrapper,
        body.embedded-frame .content,
        body.embedded-frame .container-fluid {
            margin: 0 !important;
            padding: 0 !important;
        }

        body.embedded-frame .content-wrapper {
            min-height: 100vh !important;
        }

        body.preview-celular {
            background: #05080f !important;
        }

        body.preview-celular .wrapper {
            max-width: 390px;
            width: 390px;
            margin: 16px auto 32px;
            min-height: 700px;
            max-height: calc(100vh - 32px);
            overflow: auto;
            -webkit-overflow-scrolling: touch;
            border: 10px solid #1b2333;
            border-radius: 28px;
            box-shadow: 0 0 0 2px #7eb6ff, 0 18px 40px rgba(0, 0, 0, 0.45);
            background: #0b1220;
        }

        body.preview-celular .main-header,
        body.preview-celular .content-wrapper,
        body.preview-celular .main-footer {
            margin-left: 0 !important;
        }

        body.preview-celular .main-sidebar {
            margin-left: -250px;
        }

        body.preview-celular.sidebar-open .main-sidebar {
            margin-left: 0;
        }

        @media (max-width: 991.98px) {
            .content {
                padding: 8px !important;
            }

            .container-fluid {
                padding-left: 8px !important;
                padding-right: 8px !important;
            }

            .main-footer {
                font-size: 12px;
                text-align: center;
            }

            .brand-text {
                font-size: 0.95rem;
            }
        }

        @media (max-width: 767.98px) {
            #btn-preview-celular {
                display: none !important;
            }

            body {
                font-size: 15px !important;
            }

            .btn {
                min-height: 40px;
            }

            .table thead th,
            .table tbody td,
            .table-borderless td {
                font-size: 13px !important;
                padding: 8px 6px !important;
                white-space: nowrap;
            }

            #navbarDropdown small {
                display: none !important;
            }

            .content-header h1,
            h1.m-0 {
                font-size: 1.2rem !important;
            }

            .navbar-nav .nav-link {
                padding: 0.45rem 0.6rem;
            }

            .dropdown-menu {
                max-width: calc(100vw - 24px);
            }
        }

        @media (max-width: 575.98px) {
            .main-header .navbar-nav .nav-link {
                font-size: 14px;
            }

            .card-header,
            .card-body,
            .card-footer {
                padding: 12px !important;
            }
        }

        .main-header.navbar {
            background-color: #000080 !important;
        }

        #troca-tema-sistema {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-left: 8px;
        }

        #troca-tema-sistema .rotulo-tema {
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        #troca-tema-sistema .btn-tema {
            min-height: 28px !important;
            height: 28px;
            padding: 0 10px !important;
            font-size: 12px !important;
            font-weight: 700;
            line-height: 26px;
            border-radius: 4px;
            border: 1px solid rgba(255, 255, 255, 0.55) !important;
            background: transparent !important;
            color: #ffffff !important;
        }

        #troca-tema-sistema .btn-tema.ativo[data-tema="escuro"] {
            background: #161b2c !important;
            box-shadow: inset 0 0 0 2px #7b61ff;
        }

        #troca-tema-sistema .btn-tema.ativo[data-tema="claro"] {
            background: #ffffff !important;
            color: #4318ff !important;
            box-shadow: inset 0 0 0 2px #4318ff;
        }
    </style>
    
</head>
<body class="hold-transition sidebar-mini dark-mode menu-lateral-oculto{{ !empty($isEmbeddedFrame) ? ' embedded-frame' : '' }}">
<script>
    try {
        if (localStorage.getItem('temaSistema') === 'azul' || localStorage.getItem('temaSistema') === 'claro') {
            document.body.classList.add('tema-azul');
            document.body.classList.remove('dark-mode');
        }
    } catch (e) {}
</script>
<a class="skip-link" href="#conteudo-principal">Ir para o conteúdo principal</a>
<div class="wrapper">

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-dark">
        <!-- Left navbar links -->
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link text-white" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="{{ route('home') }}" class="nav-link text-white">Início</a>
            </li>
            <li class="nav-item">
                <a href="#" class="nav-link text-white" id="btn-preview-celular" role="button" title="Visualizar como no celular" aria-pressed="false">
                    <i class="fas fa-mobile-alt"></i>
                    <span class="rotulo-preview-celular d-none d-md-inline">Celular</span>
                </a>
            </li>
            <li class="nav-item" id="troca-tema-sistema">
                <span class="rotulo-tema d-none d-md-inline">Apresentação</span>
                <button type="button" class="btn-tema ativo" id="btn-tema-escuro" data-tema="escuro" title="Apresentação escura, azul-marinho com roxo">Escuro</button>
                <button type="button" class="btn-tema" id="btn-tema-azul" data-tema="claro" title="Apresentação clara, fundo branco com azul">Claro</button>
            </li>
        </ul>

        <!-- Right navbar links -->
        <ul class="navbar-nav ml-auto">
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle text-white" href="#" id="navbarDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <div class="d-flex flex-column align-items-start">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-user-circle me-2"></i>
                            {{ Auth::user()->name ?? 'Usuário' }}
                        </div>
                        <small class="text-light" style="font-size: 0.75rem; margin-left: 1.5rem; line-height: 1.2;">
                            {{ Auth::user()->access_level_name ?? 'Nível não definido' }}
                        </small>
                        @if(!empty($nomeEmpresaUsuario))
                        <small class="text-light" style="font-size: 0.7rem; margin-left: 1.5rem; line-height: 1.2; opacity: 0.9;">
                            {{ $nomeEmpresaUsuario }}
                        </small>
                        @endif
                    </div>
                </a>
                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdown">
                    @php
                        $podeAcessosTopo = !$isAdmin
                            && Route::has('home.cadastro')
                            && (
                                !function_exists('hasPermission')
                                || hasPermission('view_cadastro')
                                || hasPermission('view_users')
                                || hasPermission('view_access_levels')
                            );
                    @endphp
                    @if($podeAcessosTopo)
                        <a class="dropdown-item {{ request()->routeIs('home.cadastro') || request()->routeIs('users.*') || request()->routeIs('access-levels.*') ? 'active' : '' }}" href="{{ route('home.cadastro') }}">
                            <i class="fas fa-id-card me-2"></i>Acessos
                        </a>
                    @endif
                    <a class="dropdown-item {{ request()->routeIs('conta.troca-senha*') ? 'active' : '' }}" href="{{ route('conta.troca-senha') }}">
                        <i class="fas fa-key me-2"></i>Troca senha
                    </a>
                    <div class="dropdown-divider"></div>
                    <form id="form-logout" action="{{ route('logout') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="dropdown-item" id="btn-logout">
                            <i class="fas fa-sign-out-alt me-2"></i>Sair
                        </button>
                    </form>
                </div>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" data-widget="fullscreen" href="#" role="button">
                    <i class="fas fa-expand-arrows-alt"></i>
                </a>
            </li>
        </ul>
    </nav>

    <!-- Main Sidebar Container -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <!-- Brand Logo -->
        <a href="{{ route('home') }}" class="brand-link">
            <img src="https://adminlte.io/themes/v3/dist/img/AdminLTELogo.png" alt="AdminLTE Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
            <span class="brand-text font-weight-light">Gestão Empresa</span>
        </a>

        <!-- Sidebar -->
        <div class="sidebar">
            <!-- Sidebar user panel (optional) -->
            <div class="user-panel mt-3 pb-3 mb-3 d-flex">
                <div class="image">
                    @switch(Auth::user()->access_level ?? 'user')
                        @case('admin')
                            <img src="https://adminlte.io/themes/v3/dist/img/user2-160x160.jpg" class="img-circle elevation-2" alt="Admin">
                            @break
                        @case('manager')
                            <img src="https://adminlte.io/themes/v3/dist/img/user3-128x128.jpg" class="img-circle elevation-2" alt="Manager">
                            @break
                        @default
                            <img src="https://adminlte.io/themes/v3/dist/img/user1-128x128.jpg" class="img-circle elevation-2" alt="User">
                    @endswitch
                </div>
                <div class="info">
                    <a href="#" class="d-block">{{ Auth::user()->name ?? 'Usuário' }}</a>
                    <small class="text-muted">
                        @php $nivel = Auth::user()->access_level ?? 'user'; @endphp
                        @switch($nivel)
                            @case('master')
                                <span class="badge badge-danger">Master</span>
                                @break
                            @case('admin')
                                <span class="badge badge-danger">Administrador</span>
                                @break
                            @case('manager')
                                <span class="badge badge-warning">Gerente</span>
                                @break
                            @default
                                <span class="badge badge-info">{{ Auth::user()->access_level_name ?? 'Usuário' }}</span>
                        @endswitch
                    </small>
                    @if(!empty($nomeEmpresaUsuario))
                    <small class="d-block text-muted" style="font-size: 0.75rem; line-height: 1.2; margin-top: 2px;">
                        {{ $nomeEmpresaUsuario }}
                    </small>
                    @endif
                </div>
            </div>

            <!-- Sidebar Menu -->
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                    <li class="nav-item">
                        <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-home"></i>
                            <p>Home</p>
                        </a>
                    </li>

                    @if(!$isAdmin && hasPermission('view_cadastro'))
                    <li class="nav-item {{ request()->routeIs('users.*') || request()->routeIs('access-levels.*') || request()->routeIs('home.cadastro') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->routeIs('users.*') || request()->routeIs('access-levels.*') || request()->routeIs('home.cadastro') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-clipboard-list"></i>
                            <p>
                                Cadastro
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            @if(hasPermission('view_users'))
                            <li class="nav-item">
                                <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                                    <i class="fas fa-arrow-right nav-icon"></i>
                                    <p>Usuários</p>
                                </a>
                            </li>
                            @endif
                            @if(hasPermission('view_access_levels'))
                            <li class="nav-item">
                                <a href="{{ route('access-levels.index') }}" class="nav-link {{ request()->routeIs('access-levels.*') ? 'active' : '' }}">
                                    <i class="fas fa-arrow-right nav-icon"></i>
                                    <p>Níveis de Acesso</p>
                                </a>
                            </li>
                            @endif
                        </ul>
                    </li>
                    @endif

                    @if(!$isAdmin && (hasPermission('view_telecom') || hasPermission('view_tratar_telecom')))
                    <li class="nav-item {{ request()->routeIs('tratar-telecom.*') || request()->routeIs('transportadora.*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->routeIs('tratar-telecom.*') || request()->routeIs('transportadora.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-handshake"></i>
                            <p>
                                Convenos
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            @if(hasPermission('view_tratar_telecom'))
                            <li class="nav-item">
                                <a href="{{ route('tratar-telecom.index') }}" class="nav-link {{ request()->routeIs('tratar-telecom.*') ? 'active' : '' }}">
                                    <i class="fas fa-arrow-right nav-icon"></i>
                                    <p>Telefonia</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('transportadora.index') }}" class="nav-link {{ request()->routeIs('transportadora.*') ? 'active' : '' }}">
                                    <i class="fas fa-arrow-right nav-icon"></i>
                                    <p>Transportadora</p>
                                </a>
                            </li>
                            @endif
                        </ul>
                    </li>
                    @endif
                </ul>
            </nav>
        </div>
    </aside>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Content Header -->
        @hasSection('page-title')
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">@yield('page-title')</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            @yield('breadcrumb')
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Main content -->
        <section class="content" id="conteudo-principal" tabindex="-1">
            <div class="container-fluid">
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

                @yield('content')
            </div>
        </section>
    </div>
    @include('partials.modal-progresso-exportacao')
    @include('partials.modal-progresso-operacao')

    <!-- Footer -->
    <footer class="main-footer">
        <strong>Copyright &copy; 2025 <a href="#">Gestão Empresa</a>.</strong>
        Todos os direitos reservados.
        <div class="float-right d-none d-sm-inline-block">
            <b>Versão</b> 1.0.0
        </div>
    </footer>
</div>

<style id="tema-azul-sistema">
    html:not(.tema-azul),
    html:not(.tema-azul) body,
    html:not(.tema-azul) body.dark-mode,
    html:not(.tema-azul) .wrapper,
    html:not(.tema-azul) .content-wrapper,
    html:not(.tema-azul) .content,
    html:not(.tema-azul) .container-fluid,
    html:not(.tema-azul) .main-footer {
        background: #0b0f19 !important;
        background-color: #0b0f19 !important;
        color: #e8eef9 !important;
    }

    html:not(.tema-azul) .card,
    html:not(.tema-azul) .modal-content,
    html:not(.tema-azul) .small-box,
    html:not(.tema-azul) .info-box {
        background: #161b2c !important;
        background-color: #161b2c !important;
        color: #e8eef9 !important;
        border: 1px solid #e4d4ff !important;
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.28) !important;
    }

    html:not(.tema-azul) .card-body,
    html:not(.tema-azul) .card-footer {
        background: #161b2c !important;
        background-color: #161b2c !important;
        color: #e8eef9 !important;
        border-color: #2a3148 !important;
        box-shadow: none !important;
    }

    html:not(.tema-azul) .card-header,
    html:not(.tema-azul) .modal-header,
    html:not(.tema-azul) .modal-footer {
        background: #12172a !important;
        color: #e8eef9 !important;
        border-color: #2a3148 !important;
    }

    html:not(.tema-azul) .card-title,
    html:not(.tema-azul) .card-header .card-title,
    html:not(.tema-azul) h1,
    html:not(.tema-azul) h2,
    html:not(.tema-azul) h3,
    html:not(.tema-azul) h4,
    html:not(.tema-azul) h5,
    html:not(.tema-azul) h6,
    html:not(.tema-azul) label,
    html:not(.tema-azul) .text-muted,
    html:not(.tema-azul) .main-footer,
    html:not(.tema-azul) #titulo-destaque-consulta-transportes-home,
    html:not(.tema-azul) #titulo-destaque-cadastro-home,
    html:not(.tema-azul) #painel-historico-home .card-title,
    html:not(.tema-azul) #painel-evolucao-home .card-title {
        color: #e8eef9 !important;
    }

    html:not(.tema-azul) .home-acesso-rapido .card-header {
        background: #12172a !important;
        border-bottom: 1px solid #2a3148 !important;
    }

    html:not(.tema-azul) .home-acesso-rapido .card-header .card-title,
    html:not(.tema-azul) .home-acesso-rapido .card-header .card-title i {
        color: #e8eef9 !important;
    }

    html:not(.tema-azul) .home-acesso-rapido > .btn:nth-child(4n+1) {
        background: #7b61ff !important;
        border-color: #7b61ff !important;
        color: #ffffff !important;
    }

    html:not(.tema-azul) .home-acesso-rapido > .btn:nth-child(4n+2) {
        background: #22d3ee !important;
        border-color: #22d3ee !important;
        color: #0b0f19 !important;
    }

    html:not(.tema-azul) .home-acesso-rapido > .btn:nth-child(4n+3) {
        background: #f472b6 !important;
        border-color: #f472b6 !important;
        color: #1b1020 !important;
    }

    html:not(.tema-azul) .home-acesso-rapido > .btn:nth-child(4n+4) {
        background: #312e81 !important;
        border-color: #4338ca !important;
        color: #e8eef9 !important;
    }

    html:not(.tema-azul) .table {
        color: #e8eef9 !important;
        border: 1px solid #e4d4ff !important;
    }

    html:not(.tema-azul) .table th,
    html:not(.tema-azul) .table td {
        border-color: #e4d4ff !important;
    }

    html:not(.tema-azul) .table thead th {
        background: #1c2340 !important;
        color: #a78bfa !important;
        border-color: #e4d4ff !important;
    }

    html:not(.tema-azul) .table tbody tr:nth-child(odd) td,
    html:not(.tema-azul) .table tbody tr:nth-child(odd) th,
    html:not(.tema-azul) .table-striped tbody tr:nth-of-type(odd) td,
    html:not(.tema-azul) .table-striped tbody tr:nth-of-type(odd) th {
        background: #12172a !important;
        color: #e8eef9 !important;
        border-color: #e4d4ff !important;
    }

    html:not(.tema-azul) .table tbody tr:nth-child(even) td,
    html:not(.tema-azul) .table tbody tr:nth-child(even) th,
    html:not(.tema-azul) .table-striped tbody tr:nth-of-type(even) td,
    html:not(.tema-azul) .table-striped tbody tr:nth-of-type(even) th {
        background: #1a2140 !important;
        color: #e8eef9 !important;
        border-color: #e4d4ff !important;
    }

    html:not(.tema-azul) .table tbody tr:hover td,
    html:not(.tema-azul) .table tbody tr:hover th {
        background: #243056 !important;
        color: #ffffff !important;
    }

    html:not(.tema-azul) .table tfoot td,
    html:not(.tema-azul) .table tfoot th,
    html:not(.tema-azul) #tabela-historico-home tbody tr.linha-posicao-resumo-home td,
    html:not(.tema-azul) #tabela-historico-home tbody tr.linha-total-geral-home td {
        background: #0d47a1 !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        font-size: 22px !important;
        border-color: #0d47a1 !important;
    }

    html:not(.tema-azul) .form-control,
    html:not(.tema-azul) .custom-select,
    html:not(.tema-azul) .custom-file-label,
    html:not(.tema-azul) .select2-container--default .select2-selection--single,
    html:not(.tema-azul) .select2-container--default .select2-selection--multiple,
    html:not(.tema-azul) .select2-container--bootstrap-5 .select2-selection {
        background: #12172a !important;
        color: #e8eef9 !important;
        border: 2px solid #e4d4ff !important;
    }

    html:not(.tema-azul) .select2-dropdown,
    html:not(.tema-azul) .dropdown-menu {
        background: #161b2c !important;
        color: #e8eef9 !important;
        border: 1px solid #e4d4ff !important;
    }

    html:not(.tema-azul) .dropdown-item,
    html:not(.tema-azul) .select2-results__option {
        color: #e8eef9 !important;
    }

    html:not(.tema-azul) .dropdown-item:hover,
    html:not(.tema-azul) .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background: #7b61ff !important;
        color: #ffffff !important;
    }

    html:not(.tema-azul) .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background: #1c2340 !important;
        border-color: #7b61ff !important;
        color: #e8eef9 !important;
    }

    html:not(.tema-azul) .main-header,
    html:not(.tema-azul) .main-header.navbar {
        background-color: #0e1324 !important;
        border-bottom: 1px solid #2a3148 !important;
    }

    html.tema-azul,
    html.tema-azul body,
    html.tema-azul body.dark-mode,
    html.tema-azul .wrapper,
    html.tema-azul .content-wrapper,
    html.tema-azul .content,
    html.tema-azul .container-fluid,
    html.tema-azul .main-footer {
        background: #f4f7fe !important;
        background-color: #f4f7fe !important;
        color: #1b2559 !important;
    }

    html.tema-azul .card,
    html.tema-azul .modal-content,
    html.tema-azul .small-box,
    html.tema-azul .info-box {
        background: #ffffff !important;
        background-color: #ffffff !important;
        color: #1b2559 !important;
        border: 1px solid #e9edf7 !important;
        box-shadow: 0 10px 24px rgba(112, 144, 176, 0.16) !important;
    }

    html.tema-azul .card-body,
    html.tema-azul .card-footer {
        background: #ffffff !important;
        background-color: #ffffff !important;
        color: #1b2559 !important;
        border-color: #e9edf7 !important;
        box-shadow: none !important;
    }

    html.tema-azul .card-header,
    html.tema-azul .modal-header,
    html.tema-azul .modal-footer {
        background: #ffffff !important;
        color: #1b2559 !important;
        border-color: #e9edf7 !important;
    }

    html.tema-azul .card-title,
    html.tema-azul .card-header .card-title,
    html.tema-azul h1,
    html.tema-azul h2,
    html.tema-azul h3,
    html.tema-azul h4,
    html.tema-azul h5,
    html.tema-azul h6,
    html.tema-azul label,
    html.tema-azul .text-muted,
    html.tema-azul .main-footer,
    html.tema-azul #titulo-destaque-consulta-transportes-home,
    html.tema-azul #titulo-destaque-cadastro-home,
    html.tema-azul #painel-historico-home .card-title,
    html.tema-azul #painel-evolucao-home .card-title {
        color: #1b2559 !important;
    }

    html.tema-azul .text-muted,
    html.tema-azul .home-subtitulo,
    html.tema-azul small {
        color: #a3aed0 !important;
    }

    html.tema-azul .home-acesso-rapido .card-header {
        background: #4318ff !important;
        border-bottom: 1px solid #4318ff !important;
    }

    html.tema-azul .home-acesso-rapido .card-header .card-title,
    html.tema-azul .home-acesso-rapido .card-header .card-title i {
        color: #ffffff !important;
    }

    html.tema-azul .home-acesso-rapido > .btn:nth-child(4n+1) {
        background: #4318ff !important;
        border-color: #4318ff !important;
        color: #ffffff !important;
    }

    html.tema-azul .home-acesso-rapido > .btn:nth-child(4n+2) {
        background: #05cd99 !important;
        border-color: #05cd99 !important;
        color: #ffffff !important;
    }

    html.tema-azul .home-acesso-rapido > .btn:nth-child(4n+3) {
        background: #39b8ff !important;
        border-color: #39b8ff !important;
        color: #ffffff !important;
    }

    html.tema-azul .home-acesso-rapido > .btn:nth-child(4n+4) {
        background: #e9edf7 !important;
        border-color: #d6def0 !important;
        color: #1b2559 !important;
    }

    html.tema-azul .table {
        color: #1b2559 !important;
        border-color: #e9edf7 !important;
    }

    html.tema-azul .table tbody tr:nth-child(odd) {
        background: #ffffff !important;
        background-color: #ffffff !important;
        color: #1b2559 !important;
    }

    html.tema-azul .table tbody tr:nth-child(even) {
        background: #f4f7fe !important;
        background-color: #f4f7fe !important;
        color: #1b2559 !important;
    }

    html:not(.tema-azul) .table tbody tr:nth-child(odd) {
        background: #12172a !important;
        background-color: #12172a !important;
        color: #e8eef9 !important;
    }

    html:not(.tema-azul) .table tbody tr:nth-child(even) {
        background: #1a2140 !important;
        background-color: #1a2140 !important;
        color: #e8eef9 !important;
    }

    html.tema-azul .table thead th {
        background: #f4f7fe !important;
        color: #1b2559 !important;
        border-color: #e9edf7 !important;
    }

    html.tema-azul .table tbody tr:nth-child(odd) td,
    html.tema-azul .table tbody tr:nth-child(odd) th,
    html.tema-azul .table-striped tbody tr:nth-of-type(odd) td,
    html.tema-azul .table-striped tbody tr:nth-of-type(odd) th {
        background: #ffffff !important;
        color: #1b2559 !important;
        border-color: #e9edf7 !important;
    }

    html.tema-azul .table tbody tr:nth-child(even) td,
    html.tema-azul .table tbody tr:nth-child(even) th,
    html.tema-azul .table-striped tbody tr:nth-of-type(even) td,
    html.tema-azul .table-striped tbody tr:nth-of-type(even) th {
        background: #f4f7fe !important;
        color: #1b2559 !important;
        border-color: #e9edf7 !important;
    }

    html.tema-azul .table tbody tr:hover td,
    html.tema-azul .table tbody tr:hover th {
        background: #e9edf7 !important;
        color: #1b2559 !important;
    }

    html.tema-azul .table tfoot td,
    html.tema-azul .table tfoot th,
    html.tema-azul #tabela-historico-home tbody tr.linha-posicao-resumo-home td,
    html.tema-azul #tabela-historico-home tbody tr.linha-total-geral-home td {
        background: #4318ff !important;
        color: #ffffff !important;
        border-color: #3311db !important;
    }

    html.tema-azul .form-control,
    html.tema-azul .custom-select,
    html.tema-azul .custom-file-label,
    html.tema-azul .select2-container--default .select2-selection--single,
    html.tema-azul .select2-container--default .select2-selection--multiple,
    html.tema-azul #filtros-consulta-manifesto-home .form-control,
    html.tema-azul #filtros-consulta-movimentacao-home .form-control,
    html.tema-azul #filtros-historico-home .form-control,
    html.tema-azul #filtros-evolucao-home .form-control,
    html.tema-azul #painel-cadastro-home .form-control,
    html.tema-azul #painel-sistemas-home .form-control,
    html.tema-azul #painel-importar-home .form-control,
    html.tema-azul #modal-sistema-apoio .form-control,
    html.tema-azul #modal-cadastro-colaborador .form-control {
        background: #ffffff !important;
        color: #1b2559 !important;
        border-color: #e9edf7 !important;
    }

    html.tema-azul .select2-dropdown,
    html.tema-azul .dropdown-menu {
        background: #ffffff !important;
        color: #1b2559 !important;
        border-color: #e9edf7 !important;
    }

    html.tema-azul .dropdown-item,
    html.tema-azul .select2-results__option {
        color: #1b2559 !important;
    }

    html.tema-azul .dropdown-item:hover,
    html.tema-azul .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background: #f4f7fe !important;
        color: #4318ff !important;
    }

    html.tema-azul .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background: #e9edf7 !important;
        border-color: #d6def0 !important;
        color: #1b2559 !important;
    }

    html.tema-azul .alert-info {
        background: #f4f7fe !important;
        color: #1b2559 !important;
        border-color: #4318ff !important;
    }

    html.tema-azul .main-header,
    html.tema-azul .main-header.navbar {
        background-color: #4318ff !important;
        border-bottom: 1px solid #3311db !important;
    }

    html.tema-azul a:focus,
    html.tema-azul button:focus,
    html.tema-azul .nav-link:focus,
    html.tema-azul .form-control:focus,
    html.tema-azul .btn:focus,
    html.tema-azul input:focus {
        outline-color: #4318ff !important;
    }

    html:not(.tema-azul) a:focus,
    html:not(.tema-azul) button:focus,
    html:not(.tema-azul) .nav-link:focus,
    html:not(.tema-azul) .form-control:focus,
    html:not(.tema-azul) .btn:focus,
    html:not(.tema-azul) input:focus {
        outline-color: #7b61ff !important;
    }

    html.tema-azul #painel-historico-home .card-header.text-center .card-title,
    html.tema-azul #painel-evolucao-home .card-header.text-center .card-title,
    html.tema-azul #titulo-destaque-consulta-transportes-home,
    html.tema-azul #titulo-destaque-cadastro-home {
        color: #1b2559 !important;
    }

    html:not(.tema-azul) #painel-historico-home .card-header.text-center .card-title,
    html:not(.tema-azul) #painel-evolucao-home .card-header.text-center .card-title,
    html:not(.tema-azul) #titulo-destaque-consulta-transportes-home,
    html:not(.tema-azul) #titulo-destaque-cadastro-home {
        color: #e8eef9 !important;
    }

    html.tema-azul #filtros-consulta-manifesto-home label,
    html.tema-azul #filtros-data-chegada-manifesto-home label,
    html.tema-azul #filtros-periodo-rte-home label,
    html.tema-azul #filtros-consulta-mov-home label,
    html.tema-azul #filtros-historico-home label,
    html.tema-azul #painel-importar-home .form-label,
    html.tema-azul #painel-sistemas-apoio-home label,
    html.tema-azul #painel-sistemas-apoio-home .form-label {
        color: #1b2559 !important;
    }

    html.tema-azul #filtros-consulta-manifesto-home .form-control,
    html.tema-azul #filtros-consulta-manifesto-home .form-control:focus,
    html.tema-azul #filtros-data-chegada-manifesto-home .form-control,
    html.tema-azul #filtros-data-chegada-manifesto-home .form-control:focus,
    html.tema-azul #filtros-periodo-rte-home .form-control,
    html.tema-azul #filtros-periodo-rte-home .form-control:focus,
    html.tema-azul #filtros-consulta-mov-home .form-control,
    html.tema-azul #filtros-consulta-mov-home .form-control:focus,
    html.tema-azul #filtros-consulta-mov-home .select2-container--bootstrap-5 .select2-selection,
    html.tema-azul #filtros-historico-home .form-control,
    html.tema-azul #filtros-historico-home .form-control:focus,
    html.tema-azul #filtros-historico-home .select2-container--bootstrap-5 .select2-selection,
    html.tema-azul #filtros-evolucao-transportadora-home .select2-container--bootstrap-5 .select2-selection,
    html.tema-azul #filtros-evolucao-mov-home .select2-container--bootstrap-5 .select2-selection,
    html.tema-azul #painel-cadastro-home .form-control,
    html.tema-azul #painel-cadastro-home .form-control:focus,
    html.tema-azul #painel-cadastro-home .select2-container--bootstrap-5 .select2-selection,
    html.tema-azul #painel-sistemas-apoio-home .form-control,
    html.tema-azul #painel-sistemas-apoio-home .form-control:focus,
    html.tema-azul #painel-importar-home .form-control,
    html.tema-azul #painel-importar-home .form-control:focus,
    html.tema-azul #painel-importar-home .custom-file-label,
    html.tema-azul #modal-sistema-apoio-home .form-control,
    html.tema-azul #modal-sistema-apoio-home .form-control:focus,
    html.tema-azul #modal-cadastro-colaborador-home .form-control,
    html.tema-azul #modal-cadastro-colaborador-home .form-control:focus {
        background: #ffffff !important;
        background-color: #ffffff !important;
        color: #1b2559 !important;
        border: 1px solid #e9edf7 !important;
    }

    html:not(.tema-azul) #filtros-consulta-manifesto-home .form-control,
    html:not(.tema-azul) #filtros-consulta-manifesto-home .form-control:focus,
    html:not(.tema-azul) #filtros-data-chegada-manifesto-home .form-control,
    html:not(.tema-azul) #filtros-data-chegada-manifesto-home .form-control:focus,
    html:not(.tema-azul) #filtros-periodo-rte-home .form-control,
    html:not(.tema-azul) #filtros-periodo-rte-home .form-control:focus,
    html:not(.tema-azul) #filtros-consulta-mov-home .form-control,
    html:not(.tema-azul) #filtros-consulta-mov-home .form-control:focus,
    html:not(.tema-azul) #filtros-consulta-mov-home .select2-container--bootstrap-5 .select2-selection,
    html:not(.tema-azul) #filtros-historico-home .form-control,
    html:not(.tema-azul) #filtros-historico-home .form-control:focus,
    html:not(.tema-azul) #filtros-historico-home .select2-container--bootstrap-5 .select2-selection,
    html:not(.tema-azul) #filtros-evolucao-transportadora-home .select2-container--bootstrap-5 .select2-selection,
    html:not(.tema-azul) #filtros-evolucao-mov-home .select2-container--bootstrap-5 .select2-selection,
    html:not(.tema-azul) #painel-cadastro-home .form-control,
    html:not(.tema-azul) #painel-cadastro-home .form-control:focus,
    html:not(.tema-azul) #painel-cadastro-home .select2-container--bootstrap-5 .select2-selection,
    html:not(.tema-azul) #painel-sistemas-apoio-home .form-control,
    html:not(.tema-azul) #painel-sistemas-apoio-home .form-control:focus,
    html:not(.tema-azul) #painel-importar-home .form-control,
    html:not(.tema-azul) #painel-importar-home .form-control:focus,
    html:not(.tema-azul) #painel-importar-home .custom-file-label,
    html:not(.tema-azul) #modal-sistema-apoio-home .form-control,
    html:not(.tema-azul) #modal-sistema-apoio-home .form-control:focus,
    html:not(.tema-azul) #modal-cadastro-colaborador-home .form-control,
    html:not(.tema-azul) #modal-cadastro-colaborador-home .form-control:focus,
    html:not(.tema-azul) #painel-previsao-custo-home .form-control,
    html:not(.tema-azul) #painel-previsao-custo-home .form-control:focus,
    html:not(.tema-azul) #painel-rh-home .form-control,
    html:not(.tema-azul) #painel-rh-home .form-control:focus,
    html:not(.tema-azul) #modal-previsao-custo-home .form-control,
    html:not(.tema-azul) #modal-previsao-custo-home .form-control:focus,
    html:not(.tema-azul) #modal-rh-home .form-control,
    html:not(.tema-azul) #modal-rh-home .form-control:focus,
    html:not(.tema-azul) #modal-enviar-whatsapp-previsao-custo-home .form-control,
    html:not(.tema-azul) #modal-enviar-whatsapp-previsao-custo-home .form-control:focus,
    html:not(.tema-azul) #modal-copiar-previsao-custo-home .form-control,
    html:not(.tema-azul) #modal-copiar-previsao-custo-home .form-control:focus {
        background: #12172a !important;
        background-color: #12172a !important;
        color: #e8eef9 !important;
        border: 2px solid #e4d4ff !important;
    }

    html.tema-azul .select2-container--bootstrap-5 .select2-dropdown,
    html.tema-azul .select2-container--bootstrap-5 .select2-search__field {
        background: #ffffff !important;
        background-color: #ffffff !important;
        color: #1b2559 !important;
        border-color: #e9edf7 !important;
    }

    html.tema-azul .select2-container--bootstrap-5 .select2-results__option {
        color: #1b2559 !important;
    }

    html.tema-azul .select2-container--bootstrap-5 .select2-results__option--highlighted {
        background: #f4f7fe !important;
        background-color: #f4f7fe !important;
        color: #4318ff !important;
    }

    html:not(.tema-azul) .select2-container--bootstrap-5 .select2-dropdown,
    html:not(.tema-azul) .select2-container--bootstrap-5 .select2-search__field {
        background: #161b2c !important;
        background-color: #161b2c !important;
        color: #e8eef9 !important;
        border: 2px solid #e4d4ff !important;
    }

    html:not(.tema-azul) .select2-container--bootstrap-5 .select2-results__option {
        color: #e8eef9 !important;
    }

    html:not(.tema-azul) .select2-container--bootstrap-5 .select2-results__option--highlighted {
        background: #7b61ff !important;
        background-color: #7b61ff !important;
        color: #ffffff !important;
    }

    html.tema-azul #modal-sistema-apoio-home .modal-content,
    html.tema-azul #modal-cadastro-colaborador-home .modal-content {
        background: #ffffff !important;
        background-color: #ffffff !important;
        color: #1b2559 !important;
        border: 1px solid #e9edf7 !important;
    }

    html:not(.tema-azul) #modal-sistema-apoio-home .modal-content,
    html:not(.tema-azul) #modal-cadastro-colaborador-home .modal-content {
        background: #161b2c !important;
        background-color: #161b2c !important;
        color: #e8eef9 !important;
        border: 1px solid #2a3148 !important;
    }

    html.tema-azul #tabela-historico-home .linha-posicao-resumo-home,
    html.tema-azul #tabela-historico-home .linha-posicao-resumo-home td,
    html.tema-azul #tabela-historico-home .linha-total-geral-home,
    html.tema-azul #tabela-historico-home .linha-total-geral-home td,
    html.tema-azul #tabela-historico-home tfoot tr.linha-total-geral-home,
    html.tema-azul #tabela-historico-home tfoot tr.linha-total-geral-home td {
        background: #4318ff !important;
        background-color: #4318ff !important;
        color: #ffffff !important;
    }

    html:not(.tema-azul) #tabela-historico-home .linha-posicao-resumo-home,
    html:not(.tema-azul) #tabela-historico-home .linha-posicao-resumo-home td,
    html:not(.tema-azul) #tabela-historico-home .linha-posicao-resumo-home:hover,
    html:not(.tema-azul) #tabela-historico-home .linha-posicao-resumo-home:hover td,
    html:not(.tema-azul) #tabela-historico-home .linha-total-geral-home,
    html:not(.tema-azul) #tabela-historico-home .linha-total-geral-home td,
    html:not(.tema-azul) #tabela-historico-home .linha-total-geral-home:hover,
    html:not(.tema-azul) #tabela-historico-home .linha-total-geral-home:hover td,
    html:not(.tema-azul) #tabela-historico-home tfoot tr.linha-total-geral-home,
    html:not(.tema-azul) #tabela-historico-home tfoot tr.linha-total-geral-home td {
        background: #0d47a1 !important;
        background-color: #0d47a1 !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        font-size: 22px !important;
        border-color: #0d47a1 !important;
    }
</style>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Bootstrap 4 -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<!-- DataTables -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
<!-- Select2 -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
(function() {
    function aplicarTemaSistema(tema) {
        var azul = tema === 'azul' || tema === 'claro';
        document.documentElement.classList.toggle('tema-azul', azul);
        if (document.body) {
            document.body.classList.toggle('tema-azul', azul);
            document.body.classList.toggle('dark-mode', !azul);
        }
        var meta = document.querySelector('meta[name="color-scheme"]');
        if (meta) {
            meta.setAttribute('content', azul ? 'light' : 'dark');
        }
        var escuro = document.getElementById('btn-tema-escuro');
        var azulBtn = document.getElementById('btn-tema-azul');
        if (escuro) {
            escuro.classList.toggle('ativo', !azul);
        }
        if (azulBtn) {
            azulBtn.classList.toggle('ativo', azul);
        }
        try {
            localStorage.setItem('temaSistema', azul ? 'claro' : 'escuro');
        } catch (e) {}
    }

    document.addEventListener('click', function(evento) {
        var botao = evento.target.closest ? evento.target.closest('#troca-tema-sistema .btn-tema') : null;
        if (!botao) {
            return;
        }
        evento.preventDefault();
        aplicarTemaSistema(botao.getAttribute('data-tema') === 'claro' ? 'claro' : 'escuro');
    });

    try {
        if (localStorage.getItem('temaSistema') === 'azul' || localStorage.getItem('temaSistema') === 'claro') {
            aplicarTemaSistema('claro');
        }
    } catch (e) {}
})();
</script>
<script>
$(document).ready(function() {
    // Initialize DataTables
    if ($.fn.DataTable) {
        $('.datatable').DataTable({
            "language": {
                "url": "https://cdn.datatables.net/plug-ins/1.13.6/i18n/pt-BR.json"
            },
            "responsive": true,
            "pageLength": 10,
            "order": [[0, "asc"]]
        });
    }

    // Initialize Select2
    if ($.fn.select2) {
        $('.select2').select2({
            theme: 'bootstrap-5'
        });
    }

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
    
    // Configurar AJAX global para não exibir mensagens de erro CSRF em logout
    $(document).ajaxError(function(event, xhr, settings) {
        // Ignorar erros CSRF relacionados ao logout
        if (settings.url && settings.url.indexOf('/logout') !== -1) {
            event.stopPropagation();
            return false;
        }
        
        // Ignorar erros CSRF em geral que não sejam de importação
        if (xhr.status === 419 || xhr.status === 403) {
            var url = settings.url || '';
            if (url.indexOf('/logout') !== -1) {
                event.stopPropagation();
                return false;
            }
        }
    });
    
    // Garantir que o formulário de logout funcione corretamente
    $('#form-logout').on('submit', function(e) {
        // Não fazer nada especial, apenas garantir que o formulário seja enviado
        // O Laravel irá processar o logout corretamente
        return true;
    });
    
    // Handler alternativo para o botão de logout
    $('#btn-logout').on('click', function(e) {
        // Permitir que o formulário seja submetido normalmente
        return true;
    });
    
    // Comportamento original do AdminLTE restaurado
    // Todos os menus e submenus podem ser visualizados simultaneamente

    (function() {
        var chavePreview = 'previewCelularAtivo';
        var $btnPreview = $('#btn-preview-celular');

        function aplicarPreviewCelular(ativo) {
            $('body').toggleClass('preview-celular', ativo);
            if (ativo) {
                $('body').removeClass('sidebar-open');
            }
            $btnPreview.toggleClass('ativo', ativo);
            $btnPreview.attr('aria-pressed', ativo ? 'true' : 'false');
            $btnPreview.attr('title', ativo ? 'Sair da visualização no celular' : 'Visualizar como no celular');
            $btnPreview.find('.rotulo-preview-celular').text(ativo ? 'Sair' : 'Celular');
            try {
                sessionStorage.setItem(chavePreview, ativo ? '1' : '0');
            } catch (e) {}
        }

        $btnPreview.on('click', function(e) {
            e.preventDefault();
            aplicarPreviewCelular(!$('body').hasClass('preview-celular'));
        });

        try {
            if (sessionStorage.getItem(chavePreview) === '1' && window.innerWidth >= 768) {
                aplicarPreviewCelular(true);
            }
        } catch (e) {}
    })();

    (function() {
        var chaveMenu = 'menuLateralAtivo';
        var resetarMenu = @json((bool) session('reset_menu_lateral'));

        function menuLateralAtivoSalvo() {
            try {
                return localStorage.getItem(chaveMenu) === '1';
            } catch (e) {
                return false;
            }
        }

        function aplicarMenuLateral(ativo) {
            $('body').toggleClass('menu-lateral-oculto', !ativo);
            $('#chk-ativar-menu-lateral').prop('checked', !!ativo);
            try {
                localStorage.setItem(chaveMenu, ativo ? '1' : '0');
            } catch (e) {}
        }

        if ($('body').hasClass('embedded-frame')) {
            $('body').addClass('menu-lateral-oculto');
        } else if (resetarMenu) {
            aplicarMenuLateral(false);
        } else {
            aplicarMenuLateral(menuLateralAtivoSalvo());
        }

        $(document).on('change', '#chk-ativar-menu-lateral', function() {
            aplicarMenuLateral($(this).is(':checked'));
        });
    })();
});
</script>

@include('partials.leitura-pdf')
@include('partials.progresso-exportacao-scripts')
@include('partials.progresso-operacao-scripts')
@yield('scripts')
@if(empty($isEmbeddedFrame))
    @include('partials.comando-voz')
@endif
</body>
</html>
