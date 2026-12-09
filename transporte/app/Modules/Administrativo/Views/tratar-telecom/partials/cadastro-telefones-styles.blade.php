    .tabela-cadastro-telefones tbody tr.linha-telefone td {
        border-bottom: 1px solid #dee2e6;
        padding: 4px 6px !important;
        vertical-align: middle;
        white-space: nowrap;
    }

    .tabela-cadastro-telefones tbody tr.linha-telefone select,
    .tabela-cadastro-telefones tbody tr.linha-telefone input.campo-contrato-oper {
        font-size: 10px;
        height: 28px;
        padding: 1px 4px;
        min-width: 90px;
        max-width: 150px;
    }

    .tabela-cadastro-telefones tbody tr.linha-telefone input.campo-contrato-oper {
        text-align: right;
        max-width: 110px;
    }

    .linha-alterada-telefone {
        background-color: #fff3cd !important;
        border-left: 3px solid #ffc107 !important;
    }

    .campo-alterado-telefone {
        border-color: #ffc107 !important;
        box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.25) !important;
    }

    .btn-atualizar-telefones:disabled {
        opacity: 0.6;
    }

    .contador-registros-consulta {
        font-size: 12px;
        font-weight: 700;
        color: #ffe066;
    }

    .resumo-telefones-cadastro .stat-telefone {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 6px 12px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        border: 2px solid transparent;
        transition: all 0.15s ease;
        user-select: none;
    }

    .resumo-telefones-cadastro .stat-telefone:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
    }

    .resumo-telefones-cadastro .stat-telefone.ativo {
        box-shadow: 0 0 0 2px rgba(0, 0, 0, 0.08);
    }

    .resumo-telefones-cadastro .stat-total {
        background: #d1ecf1;
        color: #0c5460;
        border-color: #bee5eb;
    }

    .resumo-telefones-cadastro .stat-total.ativo {
        background: #17a2b8;
        color: #fff;
        border-color: #117a8b;
    }

    .resumo-telefones-cadastro .stat-sem-colaborador {
        background: #fff3cd;
        color: #856404;
        border-color: #ffeeba;
    }

    .resumo-telefones-cadastro .stat-sem-colaborador.ativo {
        background: #ffc107;
        color: #212529;
        border-color: #d39e00;
    }

    .resumo-telefones-cadastro .stat-sem-plano {
        background: #f8d7da;
        color: #721c24;
        border-color: #f5c6cb;
    }

    .resumo-telefones-cadastro .stat-sem-plano.ativo {
        background: #dc3545;
        color: #fff;
        border-color: #bd2130;
    }

    .resumo-telefones-cadastro .stat-sem-importacao {
        background: #e2e3f3;
        color: #383d6b;
        border-color: #c8cae4;
    }

    .resumo-telefones-cadastro .stat-sem-importacao.ativo {
        background: #6f42c1;
        color: #fff;
        border-color: #5a32a3;
    }

    .resumo-telefones-cadastro .stat-com-faturamento {
        background: #d4edda;
        color: #155724;
        border-color: #c3e6cb;
    }

    .resumo-telefones-cadastro .stat-com-faturamento.ativo {
        background: #28a745;
        color: #fff;
        border-color: #1e7e34;
    }

    .resumo-telefones-cadastro .divisor-vertical-cadastro {
        display: inline-block;
        width: 1px;
        height: 28px;
        background: #adb5bd;
        margin: 0 12px;
        vertical-align: middle;
    }

    .resumo-telefones-cadastro .btn-exportar-excel-cadastro {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11px;
        font-weight: 700;
        padding: 6px 12px;
        vertical-align: middle;
        line-height: 1;
    }

    .resumo-telefones-cadastro .btn-exportar-excel-cadastro .icone-simbolo-excel {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
        display: block;
    }

    .tabela-cadastro-telefones,
    .tab-content .tabela-cadastro-telefones {
        table-layout: auto;
        width: 100%;
    }

    .tabela-cadastro-telefones col.col-tel { width: 12%; }
    .tabela-cadastro-telefones col.col-status { width: 8%; }
    .tabela-cadastro-telefones col.col-colaborador { width: 32%; }
    .tabela-cadastro-telefones col.col-plano { width: 32%; }
    .tabela-cadastro-telefones col.col-contrato { width: 10%; }

    .tabela-cadastro-telefones tbody tr.linha-telefone-resumo td {
        vertical-align: middle;
    }

    .tabela-cadastro-telefones tbody tr.linha-telefone-resumo .campo-status {
        min-width: 70px !important;
        max-width: 90px !important;
        width: 84px;
    }

    .tabela-cadastro-telefones tbody tr.linha-telefone-resumo .campo-contrato-oper {
        min-width: 72px !important;
        max-width: 95px !important;
        width: 88px;
    }

    .modal-cadastro-rapido {
        z-index: 4000 !important;
    }

    #modalCadastroColaborador.modal-cadastro-rapido,
    #modalCadastroPlano.modal-cadastro-rapido,
    #modalCadastroCentroCusto.modal-cadastro-rapido,
    #modalCadastroCategoriaCC.modal-cadastro-rapido {
        z-index: 4100 !important;
    }

    body.modal-cadastro-rapido-aberto .modal-backdrop {
        z-index: 3990 !important;
        background-color: rgba(8, 14, 28, 0.72) !important;
    }

    .modal-cadastro-rapido .modal-content {
        background-color: #fff8e8 !important;
        color: #1a2b3c !important;
        border: 2px solid #1e5aa8 !important;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.45);
    }

    .modal-cadastro-rapido .modal-header {
        background-color: #1e5aa8 !important;
        color: #ffffff !important;
        border-bottom: 1px solid #164781 !important;
    }

    .modal-cadastro-rapido .modal-title,
    .modal-cadastro-rapido .modal-header .close,
    .modal-cadastro-rapido .modal-header i {
        color: #ffffff !important;
        opacity: 1;
    }

    .modal-cadastro-rapido .modal-body,
    .modal-cadastro-rapido .modal-footer,
    .modal-cadastro-rapido label {
        background-color: #fff8e8 !important;
        color: #1a2b3c !important;
        border-color: #d7c9a3 !important;
    }

    .modal-cadastro-rapido .text-muted {
        color: #5c6b7a !important;
    }

    .modal-cadastro-rapido .form-control,
    .modal-cadastro-rapido .form-control:focus,
    .modal-cadastro-rapido select.form-control,
    .modal-cadastro-rapido textarea.form-control {
        background-color: #ffffff !important;
        color: #1a2b3c !important;
        border: 1px solid #8aa4c5 !important;
        box-shadow: none !important;
    }

    .modal-cadastro-rapido .form-control::placeholder {
        color: #6d7d8c !important;
    }

    .modal-cadastro-rapido .table,
    .modal-cadastro-rapido .table td,
    .modal-cadastro-rapido .table th {
        color: #1a2b3c !important;
        border-color: #d3deea !important;
    }

    .modal-cadastro-rapido .table thead th {
        background-color: #d9e8fb !important;
        color: #0b1220 !important;
        font-size: 12px !important;
        padding: 8px 6px !important;
    }

    .modal-cadastro-rapido .table tbody tr:nth-child(even) {
        background-color: #fffdf6 !important;
        color: #1a2b3c !important;
    }

    .modal-cadastro-rapido .table tbody tr:nth-child(odd) {
        background-color: #f4efe0 !important;
        color: #1a2b3c !important;
    }

    .modal-cadastro-rapido .table tbody tr:hover {
        background-color: #e7f1ff !important;
    }

    .modal-cadastro-rapido .thead-light th {
        background-color: #d9e8fb !important;
        color: #0b1220 !important;
    }

    .tabela-cadastro-telefones tbody tr.linha-telefone-resumo .campo-colaborador,
    .tabela-cadastro-telefones tbody tr.linha-telefone-resumo .campo-plano {
        min-width: 180px !important;
        max-width: 100% !important;
        width: 100%;
    }

    .tabela-cadastro-telefones .select2-container {
        min-width: 160px !important;
        max-width: 100% !important;
        width: 100% !important;
        font-size: 10px;
    }

    .tabela-cadastro-telefones .select2-container .select2-selection {
        min-height: 28px !important;
        height: 28px;
        font-size: 10px;
        padding: 0 4px;
        display: flex;
        align-items: center;
    }

    .tabela-cadastro-telefones .select2-container .select2-selection__rendered {
        font-size: 10px;
        line-height: 26px;
        padding-left: 4px;
        padding-right: 20px;
    }

    #filtro-colaborador + .select2-container {
        width: 100% !important;
        font-size: 11px;
    }

    .select2-container--bootstrap-5.select2-container--open,
    .select2-container--bootstrap-5 .select2-dropdown {
        z-index: 3000;
    }

    .telefone-expandir-cadastro-home {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #7eb6ff !important;
        text-decoration: none !important;
        font-weight: 600;
        cursor: pointer;
    }

    .telefone-expandir-cadastro-home:hover {
        color: #a8d4ff !important;
    }

    .setas-expansao-tel {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        line-height: 0.55;
        width: 14px;
        color: #7eb6ff;
        flex-shrink: 0;
    }

    .setas-expansao-tel i {
        font-size: 11px;
        opacity: 0.45;
    }

    .linha-telefone-resumo:not(.expandido) .setas-expansao-tel .seta-baixo {
        opacity: 1;
        color: #ffe066;
    }

    .linha-telefone-resumo.expandido .setas-expansao-tel .seta-cima {
        opacity: 1;
        color: #ffe066;
    }

    .telefone-numero-cadastro-home {
        white-space: nowrap;
    }

