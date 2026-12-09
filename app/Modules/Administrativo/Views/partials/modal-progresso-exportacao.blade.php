<div class="modal fade" id="modalProgressoExportacaoArquivo" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header py-2 bg-success text-white" id="prog-exp-arq-header">
                <h5 class="modal-title mb-0" style="font-size: 14px;">
                    <i class="fas fa-file-excel mr-1" id="prog-exp-arq-icone"></i>
                    <span id="prog-exp-arq-titulo">Exportação</span>
                </h5>
            </div>
            <div class="modal-body" style="font-size: 12px;">
                <p class="mb-1"><strong>Arquivo:</strong> <span id="prog-exp-arq-nome">-</span></p>
                <p class="mb-1"><strong>Registros:</strong> <span id="prog-exp-arq-registros">—</span></p>
                <p class="mb-2"><strong>Tamanho estimado:</strong> <span id="prog-exp-arq-tamanho">—</span></p>
                <div class="progress mb-3" style="height: 22px;">
                    <div id="prog-exp-arq-barra" class="progress-bar progress-bar-striped progress-bar-animated bg-info" role="progressbar" style="width: 0%;">0%</div>
                </div>
                <div class="row text-center mb-2">
                    <div class="col-4">
                        <small class="text-muted d-block">Tempo estimado</small>
                        <strong id="prog-exp-arq-estimado">--</strong>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">Tempo decorrido</small>
                        <strong id="prog-exp-arq-decorrido">0s</strong>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">Percentual restante</small>
                        <strong id="prog-exp-arq-restante-pct">100%</strong>
                    </div>
                </div>
                <p class="text-center text-muted mb-1" id="prog-exp-arq-status">Clique em Exportar para gerar o arquivo.</p>
                <p class="text-center mb-0"><small>Tempo restante: <strong id="prog-exp-arq-restante-tempo">--</strong></small></p>
            </div>
            <div class="modal-footer py-2" id="prog-exp-arq-acoes">
                <button type="button" class="btn btn-secondary btn-sm" id="btn-exp-arq-cancelar">Cancelar</button>
                <button type="button" class="btn btn-success btn-sm" id="btn-exp-arq-iniciar">
                    <i class="fas fa-file-excel me-1"></i>Exportar
                </button>
            </div>
        </div>
    </div>
</div>
