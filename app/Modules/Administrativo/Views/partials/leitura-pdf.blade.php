<script>
(function() {
    var codigoLeitor = {!! json_encode(file_get_contents(public_path('js/leitura-pdf.js')) ?: '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!};

    window.abrirPdfComLeitura = function(blob, aba) {
        if (!blob) {
            return null;
        }
        if (!aba || aba.closed) {
            aba = window.open('', '_blank');
        }
        if (!aba) {
            alert('O navegador bloqueou a nova aba. Permita pop-ups deste site para abrir o arquivo.');
            return null;
        }
        try {
            aba.__blobPdf = blob;
            var html = '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>PDF</title></head><body><script>' +
                String(codigoLeitor).replace(/<\/script/gi, '<\\/script') +
                '<\/script></body></html>';
            aba.document.open();
            aba.document.write(html);
            aba.document.close();
        } catch (e) {
            alert('Não foi possível abrir o PDF para leitura.');
            return null;
        }
        return aba;
    };
})();
</script>
