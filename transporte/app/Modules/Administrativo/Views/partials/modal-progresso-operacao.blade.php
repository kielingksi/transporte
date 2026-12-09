<div class="modal fade" id="modalProgressoOperacao" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header py-2 bg-primary text-white" id="prog-op-header">
                <h5 class="modal-title mb-0" style="font-size: 14px;">
                    <i class="fas fa-cogs mr-1" id="prog-op-icone"></i>
                    <span id="prog-op-titulo">Operação em andamento</span>
                </h5>
            </div>
            <div class="modal-body" style="font-size: 12px;">
                <p class="mb-1"><strong id="prog-op-nome-label">Operação:</strong> <span id="prog-op-nome">-</span></p>
                <p class="mb-2"><strong id="prog-op-info-label">Detalhe:</strong> <span id="prog-op-info">-</span></p>
                <div class="progress mb-3" style="height: 22px;">
                    <div id="prog-op-barra" class="progress-bar progress-bar-striped progress-bar-animated bg-info" role="progressbar" style="width: 0%;">0%</div>
                </div>
                <div class="row text-center mb-2">
                    <div class="col-4">
                        <small class="text-muted d-block">Tempo estimado</small>
                        <strong id="prog-op-estimado">--</strong>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">Tempo decorrido</small>
                        <strong id="prog-op-decorrido">0s</strong>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">Percentual restante</small>
                        <strong id="prog-op-restante-pct">100%</strong>
                    </div>
                </div>
                <p class="text-center text-muted mb-1" id="prog-op-status">Calculando tempo estimado...</p>
                <p class="text-center mb-0"><small>Tempo restante: <strong id="prog-op-restante-tempo">--</strong></small></p>
            </div>
        </div>
    </div>
</div>
