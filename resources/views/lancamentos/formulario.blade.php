<form method="post" action="{{ $acao }}">
    @csrf
    <input type="hidden" name="protocolo_id" value="{{ $protocolo }}">
    <div class="grade">
        <div>
            <label>Resultado</label>
            <select name="ocorrencia" required>
                @foreach ($ocorrencias as $chave => $regra)
                    <option value="{{ $chave }}" @selected((string) old('protocolo_id') === (string) $protocolo && old('ocorrencia') === $chave)>{{ $regra['rotulo'] }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Quem recebeu</label>
            <input name="recebido_por" maxlength="120" value="{{ (string) old('protocolo_id') === (string) $protocolo ? old('recebido_por') : '' }}" placeholder="Obrigatório na entrega e na avaria">
        </div>
        <div>
            <label>Observação</label>
            <textarea name="observacao" maxlength="255" placeholder="Avaria, motivo da recusa ou outro detalhe para auditoria">{{ (string) old('protocolo_id') === (string) $protocolo ? old('observacao') : '' }}</textarea>
        </div>
    </div>
    <p><button type="submit">Registrar</button></p>
</form>
