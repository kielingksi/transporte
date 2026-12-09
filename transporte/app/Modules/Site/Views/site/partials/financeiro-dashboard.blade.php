        <div id="evolucao-mes-previsao-custo-home">
            <div class="evolucao-mes-titulo" id="evolucao-mes-prev-custo-rotulo">Dashboard Empresa</div>
            <div class="evolucao-mes-seletor">
                <label for="btn-periodo-evolucao-prev-custo">Período</label>
                <div class="evolucao-mes-periodo" id="wrap-periodo-evolucao-prev-custo">
                    <button type="button" class="btn btn-sm evolucao-mes-periodo-botao" id="btn-periodo-evolucao-prev-custo">
                        <span id="rotulo-periodo-evolucao-prev-custo">Selecione os meses</span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="evolucao-mes-periodo-painel d-none" id="painel-periodo-evolucao-prev-custo">
                        <div class="evolucao-mes-periodo-ano">
                            <button type="button" id="btn-periodo-ano-anterior-evolucao" title="Ano anterior">‹</button>
                            <span id="rotulo-ano-periodo-evolucao"></span>
                            <button type="button" id="btn-periodo-ano-proximo-evolucao" title="Próximo ano">›</button>
                        </div>
                        <div class="evolucao-mes-periodo-meses" id="lista-meses-periodo-evolucao"></div>
                    </div>
                </div>
                <button type="button" class="evolucao-mes-limpar" id="btn-limpar-periodo-evolucao" title="Voltar ao mês atual">Limpar</button>
                <div class="evolucao-mes-abas">
                    <button type="button" class="evolucao-mes-aba ativo" id="btn-aba-previsto-evolucao" data-aba="previsto">Previsão</button>
                    <button type="button" class="evolucao-mes-aba" id="btn-aba-pago-evolucao" data-aba="pago">Pago</button>
                </div>
            </div>
            <div class="evolucao-mes-grade" id="evolucao-mes-prev-custo-molduras"></div>
            <div class="evolucao-mes-graficos d-none" id="evolucao-mes-prev-custo-graficos">
                <div class="evolucao-mes-grafico" data-grafico="receberPagar">
                    <div class="evolucao-mes-grafico-titulo">Receita x Custos</div>
                    <button type="button" class="evolucao-mes-grafico-voltar d-none" data-grafico="receberPagar">Voltar à pizza</button>
                    <div class="evolucao-mes-grafico-series" id="series-barra-receber-pagar">
                        <button type="button" class="evolucao-mes-serie ativo" data-serie="pagar">Valores a pagar</button>
                        <button type="button" class="evolucao-mes-serie" data-serie="receber">Valores a receber</button>
                        <button type="button" class="evolucao-mes-serie" data-serie="saldo">Saldo disponível</button>
                        <span class="evolucao-mes-series-separa">||</span>
                        <div class="evolucao-mes-visao-receber" id="visao-barra-receber">
                            <button type="button" class="evolucao-mes-serie ativo" data-visao="mes">Por mês</button>
                            <button type="button" class="evolucao-mes-serie" data-visao="cc3">Por CC3</button>
                        </div>
                    </div>
                    <div class="evolucao-mes-cc3" id="wrap-cc-barra-receber">
                        <label for="cc2-barra-receber"><span>CC2</span>
                            <select id="cc2-barra-receber"><option value="">Todos</option></select>
                        </label>
                        <label for="cc3-barra-receber"><span>CC3</span>
                            <select id="cc3-barra-receber"><option value="">Todos</option></select>
                        </label>
                    </div>
                    <div class="evolucao-mes-grafico-canvas" title="Clique para ver a evolução por mês">
                        <canvas id="grafico-evolucao-mes-receber-pagar"></canvas>
                        <div class="evolucao-mes-grafico-vazio" id="vazio-evolucao-mes-receber-pagar">Sem valores neste período.</div>
                    </div>
                    <div class="evolucao-mes-grafico-legenda" id="legenda-evolucao-mes-receber-pagar"></div>
                    <div class="evolucao-mes-grafico-nota">Percentual de valores a pagar e do saldo disponível em relação aos valores a receber.</div>
                </div>
                <div class="evolucao-mes-grafico" data-grafico="salarios">
                    <div class="evolucao-mes-grafico-titulo">Salarios x Receita</div>
                    <div class="evolucao-mes-grafico-periodo" id="wrap-periodo-salarios">
                        <label for="btn-periodo-salarios">Período</label>
                        <div class="evolucao-mes-periodo">
                            <button type="button" class="btn btn-sm evolucao-mes-periodo-botao" id="btn-periodo-salarios">
                                <span id="rotulo-periodo-salarios">Selecione os meses</span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="evolucao-mes-periodo-painel d-none" id="painel-periodo-salarios">
                                <div class="evolucao-mes-periodo-ano">
                                    <button type="button" id="btn-periodo-ano-anterior-salarios" title="Ano anterior">‹</button>
                                    <span id="rotulo-ano-periodo-salarios"></span>
                                    <button type="button" id="btn-periodo-ano-proximo-salarios" title="Próximo ano">›</button>
                                </div>
                                <div class="evolucao-mes-periodo-meses" id="lista-meses-periodo-salarios"></div>
                            </div>
                        </div>
                        <button type="button" class="evolucao-mes-limpar" id="btn-limpar-periodo-salarios" title="Voltar ao mês atual">Limpar</button>
                    </div>
                    <button type="button" class="evolucao-mes-grafico-voltar d-none" data-grafico="salarios">Voltar à pizza</button>
                    <div class="evolucao-mes-grafico-series" id="visao-barra-salarios">
                        <button type="button" class="evolucao-mes-serie ativo" data-visao="mes">Por mês</button>
                        <button type="button" class="evolucao-mes-serie" data-visao="cc3">Por CC3</button>
                    </div>
                    <div class="evolucao-mes-cc3" id="wrap-cc-barra-salarios">
                        <label for="cc2-barra-salarios"><span>CC2</span>
                            <select id="cc2-barra-salarios"><option value="">Todos</option></select>
                        </label>
                        <label for="cc3-barra-salarios"><span>CC3</span>
                            <select id="cc3-barra-salarios"><option value="">Todos</option></select>
                        </label>
                    </div>
                    <div class="evolucao-mes-grafico-canvas" title="Clique para ver a evolução por mês">
                        <canvas id="grafico-evolucao-mes-salarios"></canvas>
                        <div class="evolucao-mes-grafico-vazio" id="vazio-evolucao-mes-salarios">Sem valores neste período.</div>
                    </div>
                    <div class="evolucao-mes-grafico-legenda" id="legenda-evolucao-mes-salarios"></div>
                    <div class="evolucao-mes-grafico-nota">Percentual de salários em relação aos valores a receber.</div>
                </div>
                <div class="evolucao-mes-grafico" data-grafico="tributos">
                    <div class="evolucao-mes-grafico-titulo">Tributos x Receita</div>
                    <button type="button" class="evolucao-mes-grafico-voltar d-none" data-grafico="tributos">Voltar à pizza</button>
                    <div class="evolucao-mes-cc3" id="wrap-cc-barra-tributos">
                        <label for="cc3-barra-tributos"><span>CC3</span>
                            <select id="cc3-barra-tributos"><option value="">Todos</option></select>
                        </label>
                    </div>
                    <div class="evolucao-mes-grafico-canvas" title="Clique para ver a evolução por mês">
                        <canvas id="grafico-evolucao-mes-tributos"></canvas>
                        <div class="evolucao-mes-grafico-vazio" id="vazio-evolucao-mes-tributos">Sem valores neste período.</div>
                    </div>
                    <div class="evolucao-mes-grafico-legenda" id="legenda-evolucao-mes-tributos"></div>
                    <div class="evolucao-mes-grafico-nota">Percentual de tributos em relação aos valores a receber.</div>
                </div>
                <div class="evolucao-mes-grafico" data-grafico="mecanica">
                    <div class="evolucao-mes-grafico-titulo">Serviços x Receita</div>
                    <button type="button" class="evolucao-mes-grafico-voltar d-none" data-grafico="mecanica">Voltar à pizza</button>
                    <div class="evolucao-mes-grafico-canvas" title="Clique para ver a evolução por mês">
                        <canvas id="grafico-evolucao-mes-mecanica"></canvas>
                        <div class="evolucao-mes-grafico-vazio" id="vazio-evolucao-mes-mecanica">Sem valores neste período.</div>
                    </div>
                    <div class="evolucao-mes-grafico-legenda" id="legenda-evolucao-mes-mecanica"></div>
                    <div class="evolucao-mes-grafico-nota">Percentual de serviços em relação aos valores a receber.</div>
                </div>
                <div class="evolucao-mes-grafico" data-grafico="combustivel">
                    <div class="evolucao-mes-grafico-titulo">Combustível x Receita</div>
                    <button type="button" class="evolucao-mes-grafico-voltar d-none" data-grafico="combustivel">Voltar à pizza</button>
                    <div class="evolucao-mes-cc3" id="wrap-cc-barra-combustivel">
                        <label for="cc3-barra-combustivel"><span>CC3</span>
                            <select id="cc3-barra-combustivel"><option value="">Todos</option></select>
                        </label>
                    </div>
                    <div class="evolucao-mes-grafico-canvas" title="Clique para ver a evolução por mês">
                        <canvas id="grafico-evolucao-mes-combustivel"></canvas>
                        <div class="evolucao-mes-grafico-vazio" id="vazio-evolucao-mes-combustivel">Sem valores neste período.</div>
                    </div>
                    <div class="evolucao-mes-grafico-legenda" id="legenda-evolucao-mes-combustivel"></div>
                    <div class="evolucao-mes-grafico-nota">Percentual de combustível em relação aos valores a receber.</div>
                </div>
                <div class="evolucao-mes-grafico" data-grafico="indenizados">
                    <div class="evolucao-mes-grafico-titulo">Valores Indenizados x Receita</div>
                    <button type="button" class="evolucao-mes-grafico-voltar d-none" data-grafico="indenizados">Voltar à pizza</button>
                    <div class="evolucao-mes-cc3" id="wrap-cc-barra-indenizados">
                        <label for="cc2-barra-indenizados"><span>CC2</span>
                            <select id="cc2-barra-indenizados"><option value="">Todos</option></select>
                        </label>
                        <label for="cc3-barra-indenizados"><span>CC3</span>
                            <select id="cc3-barra-indenizados"><option value="">Todos</option></select>
                        </label>
                    </div>
                    <div class="evolucao-mes-grafico-canvas" title="Clique para ver a evolução por mês">
                        <canvas id="grafico-evolucao-mes-indenizados"></canvas>
                        <div class="evolucao-mes-grafico-vazio" id="vazio-evolucao-mes-indenizados">Sem valores neste período.</div>
                    </div>
                    <div class="evolucao-mes-grafico-legenda" id="legenda-evolucao-mes-indenizados"></div>
                    <div class="evolucao-mes-grafico-nota">Percentual de valores indenizados em relação aos valores a receber.</div>
                </div>
            </div>
        </div>
