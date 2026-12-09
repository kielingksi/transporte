.carta {
    width: min(210mm, 100%);
    background: #ffffff;
    color: #111111;
    font-family: "Times New Roman", Times, serif;
    padding: 14mm 16mm 16mm;
    border: 1px solid #d9d9d9;
}
.carta .titulo-declaracao,
.carta .subtitulo-declaracao,
.carta p { margin: 0; color: #111111; }
.carta .titulo-declaracao { display: block; font-size: 18px; font-weight: 700; line-height: 1.3; text-align: center; }
.carta .subtitulo-declaracao { display: block; margin-top: 2px; font-size: 13px; font-weight: 700; line-height: 1.3; text-align: center; }
.carta p { margin-top: 10px; font-size: 13px; line-height: 1.35; text-align: justify; }
.carta table { width: 100%; margin-top: 12px; border-collapse: collapse; }
.carta th,
.carta td { border: 1px solid #222222; padding: 4px 6px; vertical-align: middle; font-size: 13px; }
.carta th { width: 1%; font-weight: 700; text-align: left; white-space: nowrap; }
.carta td.curto { width: 140px; }
.carta input { width: 100%; border: 0; border-bottom: 1px solid transparent; background: transparent; color: #111111; font-family: "Times New Roman", Times, serif; font-size: 13px; padding: 1px 2px; }
.carta input:focus { outline: none; border-bottom-color: #f26522; background: #fff8f4; }
.carta .fixo { font-weight: 700; }
.carta .data-declaracao { margin-top: 4em; text-align: left; }
.carta .data-declaracao input { width: 88px; border-bottom: 1px solid #222222; text-align: center; }
.carta .data-declaracao input.largo { width: 160px; text-align: left; }
.carta .assinatura-declaracao { margin-top: 4.1em; width: 240px; border-top: 1px solid #222222; padding-top: 4px; font-size: 12px; font-weight: 700; color: #111111; }
.intro-carta { margin: 0 0 14px; color: #d5e2f7; }
.acoes-carta { width: min(210mm, 100%); margin-top: 14px; display: flex; gap: 10px; flex-wrap: wrap; }
.painel-documento { border: 1px solid var(--orange); border-radius: 0 12px 12px 12px; background: var(--card); padding: 16px; }
@media print {
    body.imprimindo-carta { background: #fff; }
    body.imprimindo-carta .menu-lateral,
    body.imprimindo-carta .topo,
    body.imprimindo-carta .abas,
    body.imprimindo-carta .intro-carta,
    body.imprimindo-carta .acoes-carta,
    body.imprimindo-carta .filtros,
    body.imprimindo-carta .acoes,
    body.imprimindo-carta #form-filtros,
    body.imprimindo-carta #aviso,
    body.imprimindo-carta #painel-gps,
    body.imprimindo-carta .tabela-wrap,
    body.imprimindo-carta .painel-dashboard { display: none !important; }
    body.imprimindo-carta .painel-documento { display: block !important; border: 0; background: transparent; padding: 0; }
    body.imprimindo-carta .carta { width: 100%; border: 0; }
    body.imprimindo-carta .carta input { border-bottom-color: transparent; background: transparent !important; }
}
