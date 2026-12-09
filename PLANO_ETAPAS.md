# Plano de etapas — KSI Gestão e Logística

Sequência de implementação do sistema em `sistema`. O documento longo `plano_desenvolvimento_logistica_ksigestao.md` continua sendo a referência de domínio. Este arquivo é a ordem em que o trabalho deve ser feito.

Cada etapa só começa quando a anterior cumpre o critério de saída. Dentro da etapa, entregar em fatias pequenas: regra no backend, permissão, isolamento por empresa, tela e teste do caso crítico.

## Ordem

1. Auditoria e ambiente.
2. Acesso, permissão e isolamento.
3. Cadastro mínimo para a operação.
4. Manifesto e volume individual.
5. Estoque interno e separação.
6. Rota, equipe e expedição.
7. Entrega, ocorrência e reentrega.
8. Frota operacional.
9. Financeiro.
10. RH além do vínculo.
11. Indicadores.
12. Recursos avançados.

RH completo, manutenção, abastecimento e contas a pagar não entram antes do fluxo da mercadoria. A frota da etapa 8 é a disponibilidade do veículo na escala, não o módulo de custos.

## O que não muda no meio do caminho

- Cada empresa vê só os próprios dados. A plataforma não lê entrega, pessoa, veículo nem financeiro das empresas.
- Ajudante e conferente seguem sem login até uma etapa dizer o contrário.
- Administrador cadastra e acompanha. Operacional opera. Motorista lança só o que foi atribuído a ele.
- Entrega concluída não gera receita nem conta a receber.
- Falha ao gravar rota ou manifesto não deixa registro pela metade.
- Cliente que retira no balcão continua identificado, junto de quem entregou.
- CNH vale até o fim do dia impresso. Bloquear a escala por CNH vencida só depois da decisão da etapa 3.
- `protocolos.volume` de hoje é quantidade na parada. Volume individual, com código e localização, é outra entidade. Não reaproveitar essa coluna como se fosse a peça física.

## Decisões que travam uma etapa

Resolver antes de começar a etapa indicada. Enquanto estiver em aberto, a etapa não inicia.

| Decisão | Antes da etapa |
| --- | --- |
| MySQL ou MariaDB de homologação e produção, com versão | 1 |
| Sessão compartilhada entre subdomínios ou login separado por host | 2 |
| Uma pessoa pode ter vínculo em mais de uma empresa | 3 |
| CNH vencida e pendência de condutor bloqueiam a escala ou só alertam | 3 |
| Manifesto digitado, planilha, integração ou combinação | 4 |
| Campos obrigatórios do volume e padrão da etiqueta | 4 |
| Áreas internas do depósito e se a movimentação exige motivo | 5 |
| Agrupamento da separação: cidade, CEP, região, cliente ou combinação | 5 |
| Peso e dimensão obrigatórios no veículo e no volume | 6 |
| Quem autoriza a saída da carga | 6 |
| Foto, assinatura e localização pontual: obrigatórias ou opcionais | 7 |
| Prazo de retenção de foto, assinatura e localização | 7 |
| Categorias, centros de custo e quem aprova pagamento | 9 |

## Etapa 1 — Auditoria e ambiente

Confirmar o que o código faz e ter um lugar para testar migração sem o banco de uso diário.

Fazer:

- Inventariar rotas, controllers, models, migrations e telas contra `REQUISITOS.md`.
- Marcar o código em `app/Filament` como legado do painel removido. Não tratar como função ativa.
- Registrar que o ambiente local usa SQLite e PHP 8.3, e que o plano de produção fala em MySQL ou MariaDB.
- Subir homologação com o banco escolhido e uma cópia dos dados atuais.
- Medir backup e restauração dessa cópia.
- Listar dependências externas já usadas: geocodificação e cálculo de trajeto.

Não fazer: tela nova, tabela nova, nem reorganização de pastas em módulos.

Saída: `docs/auditoria-sistema-atual.md` com cada função atual classificada como confirmada, parcial, ausente ou insegura. Homologação restaura a partir do backup.

## Etapa 2 — Acesso, permissão e isolamento

Fechar quem entra e o que cada um pode chamar, antes de criar manifesto e financeiro.

Fazer:

- Permissão por ação no servidor, no lugar de confiar só no menu. Ocultar botão não é autorização.
- Manter os quatro acessos de hoje como papéis iniciais: plataforma, administrador, operacional e motorista.
- Teste de um usuário da empresa A pedindo rota, protocolo, veículo e colaborador da empresa B.
- Job, exportação e comando também recebem a empresa de forma explícita. Consulta sem usuário logado não pode vazar dado nem zerar resultado sem registro do erro.
- Troca de senha pelo próprio usuário e recuperação por fluxo seguro.
- Limite de tentativas de login.
- Auditoria das ações que já existem e são críticas: criar rota, excluir rota, lançar entrega, resolver pendência, desativar veículo, desativar colaborador, desativar empresa.
- Hosts `gestor` e `transporte` podem nascer aqui como grupos de rota e layout, se a decisão de sessão já estiver tomada. O site institucional fica por último.

Não fazer: papéis configuráveis pela tela, segundo fator, RH, manifesto.

Saída: usuário sem permissão recebe negação ao chamar a URL direto. Os testes de isolamento passam. Ação crítica grava quem fez, quando e o registro afetado, sem senha nem token no log.

## Etapa 3 — Cadastro mínimo para a operação

Separar pessoa, vínculo e usuário só o bastante para a equipe da rota. Não construir o RH.

Fazer:

- Pessoa é a identidade. Colaborador é o vínculo com a empresa e a função. Usuário é a credencial, quando existir.
- Migrar administrador, operacional, motorista, ajudante e conferente sem perder nome, telefone, e-mail, CNH e situação ativa.
- Ajudante e conferente continuam sem usuário.
- Permitir editar nome, telefone, e-mail e senha de quem tem login. Perfil só muda com auditoria.
- Veículo ganha capacidade quando a decisão de peso e dimensão exigir. Placa, tipo, vínculo e motivo de desativação permanecem.
- Disponibilidade simples: ativo, inativo com motivo, e ocupado numa rota do dia.
- Aplicar a política de CNH decidida: alerta ou bloqueio ao montar a equipe.
- Impedir o mesmo motorista ou o mesmo veículo em duas rotas sobrepostas, ou exigir autorização registrada se a gestão permitir o conflito.

Não fazer: férias, jornada, admissão formal, manutenção, abastecimento, contrato de remuneração de terceiro.

Saída: os cadastros atuais aparecem no modelo novo, com a mesma contagem. Pessoa sem login continua sem senha. Escala respeita a política de CNH e não duplica motorista ou veículo no mesmo horário.

## Etapa 4 — Manifesto e volume individual

Controlar a entrada da mercadoria. Esta é a primeira função que o sistema ainda não tem.

Fazer:

- Manifesto com origem, chegada, responsável, conferentes e a lista prevista.
- Cada volume recebe identificador único da empresa, código legível na etiqueta e o manifesto de origem.
- Conferir volume a volume. Guardar previsto e recebido. Falta, sobra e avaria ficam registradas.
- Divergência não some para o manifesto parecer certo. Liberar volume com divergência exige responsável, justificativa e data.
- Estados do manifesto: aguardando chegada, em conferência, com divergência, conferido, liberado, cancelado.
- Etiqueta com o padrão decidido.

Não fazer: separação, rota automática a partir do manifesto, financeiro da divergência.

Saída: todo volume liberado tem código único e origem. A comparação previsto versus recebido permanece consultável. Não há como apagar a divergência.

## Etapa 5 — Estoque interno e separação

Saber onde o volume está e prepará-lo para uma carga, ainda dentro de um único depósito.

Fazer:

- Localizações internas configuráveis: recebimento, conferência, divergência, armazenagem, separação, expedição, retorno, avaria.
- Movimentação com origem, destino, responsável, data e motivo.
- Lote de separação com responsável e agrupamento conforme a decisão da etapa.
- Leitura do código confirma o volume. O mesmo volume não entra em dois lotes ativos.
- Volume não encontrado vira divergência do lote, sem apagar o histórico do manifesto.
- Lote encerrado deixa os volumes disponíveis para a rota.

Não fazer: segundo depósito, endereço contábil de estoque, inventário fiscal.

Saída: dá para localizar um volume. A movimentação tem autor. Um volume não fica em dois lotes abertos.

## Etapa 6 — Rota, equipe e expedição

Evoluir a rota que já existe. Criar a rota deixa de significar que o veículo saiu.

Fazer:

- Rota com data de operação, origem, equipe, veículo e paradas. A origem inicial continua sendo o endereço da empresa.
- Parada liga os volumes separados. A quantidade e o valor estimado de hoje permanecem como totais da parada enquanto houver protocolo antigo sem volume individual.
- Editar parada e replanejar com auditoria. Cancelar não apaga protocolo nem tentativa já gravada.
- Recalcular o trajeto quando a parada mudar. Enquanto o mapa não responder, a rota fica aguardando trajeto, sem protocolo perdido e sem metade gravada.
- Expedição lê os volumes da rota, compara planejado e carregado, emite o romaneio e só então autoriza a saída, com responsável e horário.
- A linha do tempo só mostra “Em trânsito” depois da saída autorizada.
- O motorista passa a ver a rota expedida atribuída a ele, não qualquer rota criada hoje.
- A lista de rotas deixa o limite fixo de 30 e ganha filtro por data, motorista, veículo e status.
- A exclusão física da rota sai da tela. O que existir de exclusão vira cancelamento com motivo.

Não fazer: otimização avançada de roteirização, GPS contínuo, aplicativo nativo.

Saída: rota tem equipe, veículo e volumes. A carga que saiu é a carga conferida. Saída tem autor e horário. Replanejamento fica no histórico. Os protocolos já existentes continuam abrindo.

## Etapa 7 — Entrega, ocorrência e reentrega

Fechar o ciclo no celular, pelo navegador, em cima das regras atuais.

Fazer:

- Tela do motorista em poucos passos, com botão grande: paradas, navegação externa, resultado, recebedor e observação.
- Separar tentativa, status do volume, pendência e reentrega. A tentativa anterior não é apagada.
- Resultado por volume quando a parada tiver mais de um. Entrega parcial é possível.
- Manter os resultados e as resoluções já definidos: ausência, endereço, avaria, recusa, retirada no balcão, troca, acordo, devolução e cancelamento.
- Reentrega aponta para a ocorrência de origem, copia a carga e não abre uma segunda reentrega enquanto a anterior estiver pendente.
- Foto, assinatura e localização pontual só no grau decidido. Arquivo fica em storage privado, com link temporário.
- Comprovante para quem tem permissão. Link de rastreio com acesso controlado, sem listar dado de outra empresa.
- Aviso ao operacional quando o lançamento gera pendência.
- Repetir o mesmo lançamento não cria segunda tentativa.

Não fazer: fila offline, GPS contínuo, aplicativo Android.

Saída: o motorista não lança parada de outro. O histórico original permanece. Ocorrência, decisão e reentrega formam uma cadeia. Comprovante não abre para usuário sem permissão.

## Etapa 8 — Frota operacional

Completar o veículo agora que a escala e a saída já existem.

Fazer:

- Documento do veículo e vencimento: licenciamento e seguro.
- Manutenção preventiva e corretiva, ligada à indisponibilidade. O motivo de desativação de hoje continua valendo para oficina e bloqueio imediato.
- Abastecimento.
- Histórico de qual rota usou o veículo.
- Contrato do terceirizado com o modelo de remuneração: diária, viagem, quilômetro, entrega ou período. O valor combinado fica registrado. O pagamento em si é da etapa 9.
- Multa do veículo, distinta da pendência de CNH do motorista.

Não fazer: pneu e componente, a menos que a operação peça nessa etapa. Não gerar conta a pagar automaticamente sem a regra da etapa 9.

Saída: veículo em manutenção não entra na escala. Dá para ver custo lançado por veículo, ainda sem o módulo financeiro fechar o caixa.

## Etapa 9 — Financeiro

Módulo próprio. A operação apenas indica a origem do lançamento.

Fazer:

- Categorias, centro de custo, conta a pagar, conta a receber, caixa e bancos.
- Adiantamento de viagem e prestação de contas da equipe.
- Despesa de abastecimento e de manutenção vinculada ao veículo.
- Pagamento de terceiro a partir do contrato, sem duplicar se o evento for processado de novo.
- Estorno cria lançamento de estorno. Não apaga o lançamento original.
- Fechamento por período e fluxo de caixa gerencial.

Não fazer: conciliação bancária automática, nota fiscal, escrituração contábil, boleto.

Saída: cada lançamento tem origem, categoria, competência e autor. Entrega concluída não aparece como dinheiro recebido. Reprocessar o mesmo evento não duplica o valor.

## Etapa 10 — RH além do vínculo

Só o que a empresa for usar de fato. Confirmar a lista com a gestão antes de abrir a etapa.

Fazer, se confirmado:

- Cargo, admissão e desligamento.
- Documentos do colaborador e vencimento, além da CNH.
- Férias, afastamento e ocorrência administrativa.
- Relação de quem está próprio e quem é prestador.

Não fazer: folha de pagamento, encargo trabalhista, ponto eletrônico, eSocial.

Saída: o histórico do vínculo não depende de apagar o cadastro. Desligar a pessoa encerra o acesso e tira da escala, sem perder rota antiga.

## Etapa 11 — Indicadores

Publicar número só com a fórmula escrita e o registro de origem.

Fazer, nesta ordem:

- Operação: volumes previstos, recebidos e divergentes; rotas expedidas; entregas; pendências abertas; taxa de primeira tentativa; taxa de reentrega.
- Frota: disponibilidade e custo por veículo, quando a etapa 8 tiver dado confiável.
- Financeiro: contas vencidas, adiantamento sem prestação e despesa por centro de custo.
- Exportação autorizada, no escopo da empresa.

Não fazer: painel de diretoria com indicador sem fórmula.

Saída: o total da tela abre a lista dos registros que o formaram. Exportação de outra empresa falha no servidor.

## Etapa 12 — Recursos avançados

Um item por vez, com custo e privacidade aceitos antes do desenvolvimento.

Candidatos, sem ordem obrigatória: site institucional, PWA, fila offline, GPS contínuo, integração com centro de distribuição, banco, fiscal, segundo depósito, otimização de rota, portal do cliente, API documentada, segundo fator para administrador.

Saída de cada item: o fluxo das etapas 4 a 7 continua igual quando o recurso novo está desligado.

## Como encerrar uma tarefa

A tarefa não fecha com a tela pronta. Ela fecha quando a regra está no backend, a permissão foi testada com a URL direta, a outra empresa não lê o registro, a falha não grava pela metade, o teste do caso crítico passa e o comportamento novo entra em `REQUISITOS.md`.
