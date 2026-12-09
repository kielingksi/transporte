# Plano de Desenvolvimento --- Plataforma KSI Gestão e Logística

**Versão:** 1.0\
**Data:** 03/12/2026\
**Tecnologia-base:** Laravel 12, PHP 8.2+, MySQL/MariaDB\
**Escopo:** evolução do sistema existente para uma plataforma integrada
de gestão administrativa e logística.

------------------------------------------------------------------------

## 1. Visão geral

O objetivo é evoluir o sistema atual para uma plataforma profissional de
gestão empresarial e logística, cobrindo o fluxo desde o recebimento de
mercadorias provenientes de outros centros de distribuição até a
expedição, entrega, tratamento de ocorrências, gestão de frota, pessoas
e financeiro.

A solução será desenvolvida como **um único projeto Laravel**, em um
único repositório Git e com banco de dados compartilhado, organizado em
módulos com responsabilidades bem definidas.

### 1.1 Endereços da plataforma

  ---------------------------------------------------------------------------
  Endereço                                Finalidade
  --------------------------------------- -----------------------------------
  `https://ksigestao.com.br`              Site institucional e entrada
                                          pública

  `https://gestor.ksigestao.com.br`       Gestão administrativa, RH,
                                          financeiro e gestão corporativa

  `https://transporte.ksigestao.com.br`   Operação logística, frota
                                          operacional, expedição e entregas
  ---------------------------------------------------------------------------

Os três endereços pertencem ao mesmo domínio principal
(`ksigestao.com.br`). São hosts/subdomínios diferentes, não três
domínios independentes.

### 1.2 Princípios de desenvolvimento

1.  Auditar o código atual antes de alterar estruturas existentes.
2.  Preservar funcionalidades que estejam corretas e em uso.
3.  Não reescrever o sistema inteiro sem justificativa técnica
    documentada.
4.  Implementar por módulos e entregas pequenas, testáveis e
    reversíveis.
5.  Manter isolamento rigoroso dos dados de cada empresa.
6.  Manter histórico de operações críticas; evitar exclusões físicas de
    dados operacionais.
7.  Separar cadastro de pessoa, vínculo de colaborador e conta de
    acesso.
8.  Registrar autoria, data, motivo e origem das alterações relevantes.
9.  Garantir que o fluxo operacional funcione bem em computadores e
    celulares.
10. Não acoplar regras financeiras diretamente à confirmação de entrega
    sem uma regra contábil/financeira explícita.

------------------------------------------------------------------------

## 2. Escopo e premissas

### 2.1 Estrutura organizacional

A operação contempla os seguintes grupos:

-   **Plataforma:** administra as empresas contratantes e configurações
    globais.
-   **Administrativo:** administra pessoas, vínculos, documentos,
    financeiro e cadastros corporativos conforme as permissões
    concedidas.
-   **Operacional:** recebe mercadorias, confere, separa, planeja rotas,
    monta equipes, libera cargas e trata ocorrências.
-   **Motoristas entregadores:** executam rotas e registram resultados
    de entrega pelo navegador do celular.
-   **Ajudantes de carga:** integram equipes e podem ser cadastrados sem
    conta de acesso na primeira etapa.
-   **Conferentes:** participam da conferência de recebimento, separação
    e expedição. Podem continuar sem login na primeira etapa.

A estrutura de cargos e permissões deverá ser configurável. Os perfis
acima representam funções de negócio, não necessariamente papéis rígidos
no código.

### 2.2 Modelo operacional

-   A empresa recebe mercadorias vindas de outros centros de
    distribuição.
-   O recebimento é registrado por **manifesto**.
-   O controle físico será feito por **volume individual**.
-   A empresa possui inicialmente um depósito físico, com possibilidade
    de endereços ou áreas internas.
-   As equipes são montadas dinamicamente conforme a operação do dia.
-   A frota e os profissionais podem ser próprios ou terceirizados.
-   O motorista utiliza inicialmente uma interface web responsiva, sem
    obrigatoriedade de aplicativo Android nativo.
-   O financeiro será integrado à operação, mas terá regras e
    lançamentos próprios.

### 2.3 Fora do escopo inicial

Não são requisitos da primeira entrega:

-   Microsserviços distribuídos.
-   Aplicativo Android/iOS nativo.
-   Rastreamento GPS contínuo obrigatório.
-   Operação offline completa.
-   Multi-depósito físico completo.
-   Integração automática com todos os bancos, ERPs e sistemas fiscais.
-   Substituição de software contábil/fiscal especializado.

Esses itens podem entrar em fases futuras, após validação do núcleo
operacional.

------------------------------------------------------------------------

## 3. Arquitetura da solução

### 3.1 Arquitetura recomendada

Adotar um **monólito modular Laravel 12**. O sistema será uma aplicação
única, com módulos separados por domínio, compartilhando autenticação,
banco, infraestrutura e componentes comuns.

Essa abordagem reduz complexidade operacional e permite evoluir o
produto sem introduzir prematuramente a manutenção de vários serviços
independentes.

### 3.2 Estrutura lógica sugerida

``` text
ksigestao/
├── app/
│   ├── Core/
│   │   ├── Auth/
│   │   ├── Tenancy/
│   │   ├── Audit/
│   │   ├── Files/
│   │   └── Notifications/
│   ├── Modules/
│   │   ├── Platform/
│   │   ├── Organization/
│   │   ├── People/
│   │   ├── HumanResources/
│   │   ├── Finance/
│   │   ├── Fleet/
│   │   ├── Warehouse/
│   │   ├── Manifest/
│   │   ├── Dispatch/
│   │   ├── Routing/
│   │   ├── Delivery/
│   │   ├── Occurrences/
│   │   └── Reports/
│   ├── Models/
│   ├── Policies/
│   └── Providers/
├── bootstrap/
├── config/
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── factories/
├── resources/
│   ├── views/
│   │   ├── layouts/
│   │   ├── platform/
│   │   ├── gestor/
│   │   └── transporte/
│   ├── js/
│   └── css/
├── routes/
│   ├── web.php
│   ├── platform.php
│   ├── gestor.php
│   └── transporte.php
├── tests/
│   ├── Feature/
│   ├── Unit/
│   └── Architecture/
└── ...
```

A estrutura final deve respeitar o padrão já existente no repositório. A
proposta acima é uma organização lógica, não uma exigência para mover
todo o código de uma vez.

### 3.3 Separação por subdomínio

As rotas deverão ser carregadas por host:

-   `ksigestao.com.br`: site público.
-   `gestor.ksigestao.com.br`: módulos administrativos.
-   `transporte.ksigestao.com.br`: módulos logísticos.

Cada host terá seus próprios grupos de rotas, middleware, layouts e
navegação. A autenticação poderá ser compartilhada entre subdomínios,
mas **a autorização deverá ser validada em cada requisição e para cada
módulo**.

O compartilhamento de cookie de sessão no domínio `.ksigestao.com.br` é
uma possibilidade técnica, desde que configurado com HTTPS, `Secure`,
`HttpOnly`, `SameSite` adequado e proteção CSRF. Não se deve tratar
sessão compartilhada como autorização automática.

### 3.4 Banco de dados

Recomendação inicial: um banco MySQL/MariaDB compartilhado, com
separação lógica por módulos e isolamento por empresa.

Regras:

-   Tabelas globais não recebem `empresa_id` quando realmente forem
    dados globais.
-   Tabelas operacionais e empresariais recebem `empresa_id`.
-   Toda consulta empresarial deve ser escopada pela empresa autorizada.
-   Não confiar em `empresa_id` recebido diretamente do formulário.
-   Relações entre registros devem validar que todos pertencem à mesma
    empresa.
-   Índices devem considerar `empresa_id` junto com campos usados em
    filtros e chaves de negócio.
-   Restrições únicas devem refletir o escopo correto: global ou por
    empresa.
-   A plataforma não deve obter acesso automático aos dados operacionais
    das empresas.

### 3.5 Camadas de aplicação

Separar responsabilidades:

-   **Controllers:** recebem requisições, validam entrada e retornam
    respostas.
-   **Form Requests:** validação e autorização da entrada.
-   **Policies/Gates:** autorização por recurso e ação.
-   **Actions/Services:** executam casos de uso e regras de negócio.
-   **Models:** relações e comportamento de persistência, sem concentrar
    todo o fluxo.
-   **Jobs:** tarefas demoradas ou assíncronas.
-   **Events/Listeners:** comunicação desacoplada entre módulos.
-   **Repositories:** usar apenas quando agregarem valor real; não criar
    abstrações vazias.
-   **Resources/DTOs:** padronização de dados entre camadas quando
    necessário.

### 3.6 Eventos internos

Eventos recomendados para integração entre módulos:

-   `ManifestReceived`
-   `ManifestConferenceStarted`
-   `ManifestConferenceCompleted`
-   `VolumeReleasedToWarehouse`
-   `PickingBatchCompleted`
-   `RoutePlanned`
-   `DispatchAuthorized`
-   `VehicleDeparted`
-   `DeliveryAttemptRecorded`
-   `DeliveryCompleted`
-   `OccurrenceOpened`
-   `OccurrenceResolved`
-   `VehicleMaintenanceScheduled`
-   `FinancialEntryCreated`

Eventos devem ser idempotentes quando houver risco de reprocessamento.
Para operações críticas, avaliar padrão Transactional Outbox. Filas
devem ser usadas para notificações, geração de documentos,
geocodificação e integrações, sem deixar a consistência principal
dependente de um job não confirmado.

------------------------------------------------------------------------

## 4. Auditoria do sistema existente

A primeira fase não é a implementação de novas telas: é a verificação do
estado real do código.

Existe uma especificação funcional descrevendo o sistema atual. Ela
informa que a pasta `sistema` é o produto em avaliação e que a pasta PHP
na raiz é uma prova de conceito antiga, fora do escopo. Essa descrição é
uma referência de comportamento, mas não substitui auditoria do
repositório.

### 4.1 Funcionalidades descritas como existentes

  -----------------------------------------------------------------------
  Área                                Comportamento descrito
  ----------------------------------- -----------------------------------
  Acesso                              Login por e-mail e senha, sessão e
                                      saída

  Plataforma                          Cadastro, endereço e
                                      ativação/desativação de empresas

  Perfis                              Plataforma, administrador,
                                      operacional e motorista

  Colaboradores                       Cadastro de administrador,
                                      operacional, motorista, ajudante e
                                      conferente

  Veículos                            Cadastro por empresa, placa, tipo e
                                      vínculo próprio/terceirizado

  Rotas                               Criação operacional com origem no
                                      endereço da empresa e 1 a 12
                                      paradas

  Protocolos                          Geração `PE-AAAAMMDD-NNNN`, único
                                      por empresa

  Mapas                               Geocodificação e cálculo do trajeto
                                      planejado

  Equipe                              Motorista, veículo, ajudante e
                                      conferente associados à rota

  Entregas                            Motorista registra resultado das
                                      paradas atribuídas

  Pendências                          Operacional resolve ocorrências
                                      conforme o tipo

  Reentrega                           Geração de rota de reentrega
                                      preservando dados da origem

  CNH                                 Alertas e registro de situações do
                                      motorista

  Isolamento                          Dados operacionais vinculados à
                                      empresa
  -----------------------------------------------------------------------

### 4.2 Limitações descritas na especificação

-   Não há API para o entregador nem aplicativo nativo.
-   Não há modo offline.
-   Não há foto, assinatura ou comprovante digital completo.
-   Não há GPS contínuo do veículo.
-   Não há edição/inclusão de paradas após criação da rota.
-   Não há recálculo automático do trajeto após alterações.
-   CNH vencida e pendências de condutor não bloqueiam atualmente a
    escala.
-   A lista de rotas apresenta somente as 30 mais recentes.
-   Não há filtros avançados nem busca global funcional.
-   Não há romaneio/protocolo em PDF.
-   Não há link público de rastreio.
-   Não há notificações operacionais completas.
-   Não há relatórios gerenciais completos.
-   Cadastros possuem limitações de edição.
-   Não há recuperação/troca de senha pelo próprio usuário nem segundo
    fator.
-   Não há permissões granulares completas.
-   Não há auditoria completa das alterações.

### 4.3 Checklist obrigatório de auditoria técnica

Para cada funcionalidade descrita, verificar:

1.  Existe rota HTTP?
2.  Existe controller ou action responsável?
3.  Existe validação de entrada?
4.  Existe policy/middleware de autorização?
5.  A consulta respeita `empresa_id`?
6.  Existe persistência correta e transação quando necessária?
7.  Há tratamento de falha e mensagens compreensíveis?
8.  Há teste automatizado?
9.  A tela realmente está ligada ao backend?
10. O comportamento em produção corresponde ao esperado?

Classificar cada item como:

-   **Confirmado:** código e teste comprovam o comportamento.
-   **Parcial:** existe, mas tem lacunas.
-   **Ausente:** não existe implementação funcional.
-   **Inseguro:** existe, mas permite inconsistência ou acesso indevido.
-   **Não verificado:** ainda não foi possível concluir.

### 4.4 Entregável da auditoria

Produzir `docs/auditoria-sistema-atual.md`, contendo:

-   Inventário de módulos, rotas, controllers, models, migrations e
    telas.
-   Funcionalidades confirmadas e ausentes.
-   Problemas de segurança.
-   Débitos técnicos.
-   Dependências externas.
-   Cobertura de testes.
-   Riscos de migração.
-   Plano de correção priorizado.

Nenhuma funcionalidade deverá ser considerada concluída apenas porque
existe uma tela ou uma descrição antiga.

------------------------------------------------------------------------

## 5. Domínios funcionais e módulos

### 5.1 Core e Plataforma

Responsabilidades:

-   Empresas e situação contratual.
-   Configurações globais.
-   Usuários de plataforma.
-   Parâmetros compartilhados.
-   Controle de acesso e autenticação.
-   Auditoria global restrita.
-   Monitoramento técnico e saúde da aplicação.

A Plataforma administra o cadastro das empresas, mas não recebe acesso
irrestrito aos dados de entregas, colaboradores, veículos e finanças.

### 5.2 Organização e cadastros centrais

Entidades recomendadas:

-   Empresa.
-   Unidade organizacional, preparada para expansão futura.
-   Endereço.
-   Pessoa.
-   Colaborador.
-   Prestador/terceiro.
-   Usuário.
-   Papel e permissão.
-   Documento.
-   Contato.

**Pessoa, colaborador e usuário são conceitos diferentes:**

-   Pessoa representa a identidade cadastral.
-   Colaborador representa o vínculo com a empresa e sua função.
-   Usuário representa a credencial de acesso.

Uma pessoa pode ter vínculo de colaborador sem possuir login. Um usuário
pode ter permissões em um ou mais módulos conforme política definida.

### 5.3 RH

Funcionalidades planejadas:

-   Cadastro e histórico do colaborador.
-   Dados pessoais e contatos.
-   Cargo, função e departamento.
-   Tipo de vínculo: empregado, prestador ou terceiro.
-   Admissão e desligamento.
-   Documentos e vencimentos.
-   Férias, afastamentos e ocorrências administrativas.
-   Histórico de alterações.
-   Controle de jornada, se adotado pela empresa e após definição das
    regras legais.
-   Relatórios de quadro funcional.

O módulo deve diferenciar claramente empregados próprios e prestadores
terceirizados. Regras trabalhistas, retenções e obrigações legais devem
ser validadas com profissionais responsáveis.

### 5.4 Frota

Cadastro e controle de:

-   Veículos próprios.
-   Veículos terceirizados.
-   Tipo, marca, modelo, ano, placa e capacidade.
-   Proprietário e vínculo contratual.
-   Documentação e vencimentos.
-   Seguro e licenciamento.
-   Manutenções preventivas e corretivas.
-   Abastecimentos.
-   Pneus e componentes, se necessário.
-   Multas e ocorrências.
-   Disponibilidade operacional.
-   Histórico de utilização.
-   Custos por veículo.

Para veículos terceirizados, registrar contrato e modelo de remuneração,
por exemplo:

-   Por diária.
-   Por viagem.
-   Por quilômetro.
-   Por entrega.
-   Por período.
-   Valor negociado específico.

A disponibilidade deve considerar manutenção, documentação, bloqueios e
conflito de escala.

### 5.5 Recebimento por manifesto

O manifesto será a origem formal da entrada de mercadorias.

Dados principais:

-   Número do manifesto.
-   Centro de distribuição de origem.
-   Empresa destinatária.
-   Data/hora de chegada.
-   Transportador de origem, quando aplicável.
-   Responsável pelo recebimento.
-   Conferentes.
-   Veículo de chegada, quando aplicável.
-   Relação de documentos e mercadorias.
-   Situação do recebimento.

Fluxo:

1.  Criar ou importar manifesto.
2.  Registrar chegada.
3.  Iniciar conferência.
4.  Conferir volumes individualmente.
5.  Comparar previsto e recebido.
6.  Registrar faltas, excedentes, avarias e divergências.
7.  Anexar evidências quando necessário.
8.  Tratar divergências.
9.  Finalizar conferência.
10. Liberar volumes para estoque/separação.

O sistema deve preservar o previsto e o efetivamente recebido. Não se
deve apagar a divergência para fazer o manifesto parecer correto.

Estados sugeridos:

-   Aguardando chegada.
-   Recebido parcialmente.
-   Em conferência.
-   Com divergência.
-   Aguardando autorização.
-   Conferido.
-   Liberado.
-   Cancelado.

A liberação parcial deve exigir autorização registrada, com responsável,
justificativa, data e relação dos volumes liberados. A regra padrão será
impedir a liberação de volumes com divergência não tratada.

### 5.6 Estoque temporário e rastreabilidade por volume

O controle físico será por volume individual.

Cada volume deverá possuir:

-   Identificador interno único.
-   Código de barras ou QR Code.
-   Manifesto de origem.
-   Remetente/cliente e destinatário.
-   Pedido ou documento relacionado.
-   Peso e dimensões, quando disponíveis.
-   Tipo de mercadoria.
-   Estado físico.
-   Status operacional.
-   Localização atual.
-   Histórico de movimentações.

Mesmo com um único depósito físico, usar localizações internas
configuráveis, por exemplo:

-   Recebimento.
-   Conferência.
-   Aguardando divergência.
-   Armazenagem temporária.
-   Separação.
-   Carga conferida.
-   Área de expedição.
-   Retorno de rota.
-   Avarias.

Toda movimentação deve registrar origem, destino, responsável, data/hora
e motivo.

O sistema deve impedir que o mesmo volume seja separado ou expedido
simultaneamente em duas operações.

### 5.7 Separação de mercadorias

A separação organiza volumes para rotas ou lotes operacionais.

Funcionalidades:

-   Criar lote de separação.
-   Agrupar por região, CEP, cidade, rota planejada ou prioridade.
-   Atribuir responsável.
-   Ler código de barras/QR.
-   Confirmar volume a volume.
-   Identificar volume não encontrado.
-   Impedir duplicidade.
-   Registrar divergência.
-   Encerrar lote.
-   Disponibilizar volumes para planejamento e expedição.

A separação não deve alterar a identidade do volume nem apagar seu
histórico de origem.

### 5.8 Planejamento de rotas e equipes

Manter e evoluir o recurso de rotas existente.

Dados de rota:

-   Identificador.
-   Nome ou código.
-   Empresa.
-   Data de operação.
-   Origem.
-   Destino final, se aplicável.
-   Motorista.
-   Ajudantes.
-   Conferente.
-   Veículo.
-   Capacidade planejada.
-   Lista ordenada de paradas.
-   Volumes associados.
-   Distância e duração estimadas.
-   Status.
-   Responsável pelo planejamento.

Regras:

-   Equipes montadas dinamicamente para cada operação.
-   Validar colaborador ativo e disponível.
-   Validar CNH e documentos do motorista.
-   Alertar ou bloquear impedimentos conforme política aprovada.
-   Validar capacidade de peso/volume do veículo, quando os dados
    existirem.
-   Impedir conflito de escala.
-   Validar que equipe, veículo, paradas e volumes pertencem à empresa
    correta.
-   Preservar origem e dados históricos da rota.
-   Permitir replanejamento com trilha de auditoria.
-   Não apagar protocolos e histórico de entregas quando houver
    cancelamento.

A política de bloqueio de CNH vencida deve ser decidida pela gestão
antes da implementação. O comportamento atual descrito apenas alerta e
não bloqueia; qualquer mudança deverá ser aprovada e testada.

### 5.9 Expedição e conferência de carga

A expedição é a etapa de controle entre separação e saída do veículo.

Fluxo sugerido:

1.  Criar expedição vinculada à rota.
2.  Carregar volumes separados.
3.  Ler cada volume na conferência.
4.  Comparar volumes planejados e carregados.
5.  Registrar falta, sobra, avaria ou troca.
6.  Confirmar equipe e veículo.
7.  Emitir romaneio.
8.  Autorizar saída.
9.  Registrar data/hora e responsável.
10. Alterar status para em rota.

Estados sugeridos:

-   Em preparação.
-   Aguardando conferência.
-   Em conferência.
-   Com divergência.
-   Pronta para liberação.
-   Expedida.
-   Em retorno.
-   Encerrada.
-   Cancelada.

A rota não deve ser considerada expedida apenas porque foi criada. A
saída precisa de confirmação explícita.

### 5.10 Entregas e ocorrências

A interface do motorista será mobile-first e funcionará no navegador.

O motorista deverá:

-   Consultar a rota atribuída.
-   Visualizar sequência e dados necessários das paradas.
-   Abrir navegação externa, quando disponível.
-   Registrar resultado por parada e por volume.
-   Informar recebedor.
-   Registrar observação.
-   Anexar foto, assinatura ou evidência, quando habilitado.
-   Registrar data/hora.
-   Registrar localização pontual, com consentimento e política de
    privacidade definidos.
-   Consultar histórico da própria rota.

Resultados e ocorrências iniciais devem preservar o comportamento já
descrito:

-   Entregue.
-   Entregue com avaria.
-   Recusa.
-   Destinatário ausente.
-   Endereço não localizado.
-   Outro problema.

O modelo futuro deverá distinguir:

-   **Tentativa de entrega:** evento que aconteceu em uma parada.
-   **Status do volume:** situação física/operacional atual.
-   **Pendência:** processo que exige decisão do operacional.
-   **Reentrega:** nova tentativa/rota derivada da ocorrência original.

Uma entrega parcial deverá ser possível por volume, mesmo quando vários
volumes pertençam ao mesmo pedido ou parada.

### 5.11 Pendências, devoluções e reentregas

Manter regras atuais e evoluir com histórico completo.

Cada ocorrência deverá conter:

-   Tipo.
-   Volume ou volumes afetados.
-   Parada e rota de origem.
-   Motorista responsável.
-   Data/hora.
-   Observação.
-   Evidências.
-   Responsável pela análise.
-   Decisão.
-   Motivo.
-   Histórico de resoluções.
-   Reentrega vinculada, se houver.

Regras atuais descritas a preservar:

-   Ausência: nova entrega, retirada pelo cliente ou cancelamento.
-   Endereço não localizado: nova entrega ou cancelamento.
-   Avaria: troca, acordo ou cancelamento.
-   Recusa: troca, devolução conferida ou cancelamento.
-   Cancelamento exige motivo.
-   Retirada pelo cliente exige identificação de quem retirou e de quem
    entregou no balcão.
-   Endereço corrigido deve ser validado/geocodificado.
-   Reentrega/troca mantém vínculo com a ocorrência original.
-   Não criar várias reentregas abertas para a mesma pendência.
-   A pendência só é encerrada conforme a conclusão da reentrega ou
    resolução definida.

Melhoria recomendada: não apagar a rota anterior nem sobrescrever a
tentativa original. Criar uma cadeia rastreável entre entrega original,
ocorrência, decisão e nova tentativa.

### 5.12 Financeiro

O módulo financeiro deverá ser independente em suas regras, integrado
aos demais módulos por eventos e documentos de origem.

Escopo planejado:

-   Contas a pagar.
-   Contas a receber.
-   Lançamentos financeiros.
-   Categorias e plano gerencial de contas.
-   Centros de custo.
-   Caixa e bancos.
-   Transferências.
-   Conciliação bancária, em fase posterior.
-   Fluxo de caixa.
-   Contas recorrentes.
-   Adiantamentos.
-   Prestação de contas de motoristas e equipes.
-   Despesas de viagem.
-   Pagamento de terceiros.
-   Cobranças e recebimentos.
-   Relatórios financeiros.
-   Fechamento por período.

Integrações candidatas:

-   Despesa de abastecimento → conta a pagar ou lançamento conforme
    regra.
-   Manutenção → despesa vinculada ao veículo.
-   Contrato de terceiro → obrigação financeira.
-   Adiantamento de viagem → prestação de contas.
-   Serviço de transporte → receita prevista/faturada/recebida conforme
    processo comercial.

Não gerar receita recebida automaticamente quando uma entrega for
marcada como concluída. A entrega comprova execução operacional;
faturamento e recebimento seguem regras próprias.

O módulo gerencial não substitui contabilidade, escrituração fiscal ou
obrigações legais. Integrações contábeis/fiscais deverão ser
especificadas separadamente.

### 5.13 Relatórios e indicadores

**Diretoria** - Entregas previstas, realizadas e pendentes. - Taxa de
sucesso na primeira tentativa. - Custo por entrega. - Receita e despesa
por período. - Resultado por cliente, rota e veículo. - Produtividade
operacional.

**Operação** - Manifestos recebidos. - Volumes previstos, recebidos e
divergentes. - Volumes em estoque. - Lotes de separação. - Rotas
planejadas e expedidas. - Entregas concluídas e pendentes. - Ocorrências
abertas e vencidas.

**Frota** - Disponibilidade. - Custo por veículo. - Manutenções
próximas. - Abastecimento e consumo. - Multas e documentos vencidos. -
Utilização de veículos próprios e terceirizados.

**Financeiro** - Contas vencidas e a vencer. - Fluxo de caixa. -
Despesas por centro de custo. - Receitas por cliente/serviço. -
Adiantamentos pendentes. - Prestação de contas em aberto.

Todos os indicadores devem ter definição formal, origem do dado,
período, filtros e regra de cálculo.

------------------------------------------------------------------------

## 6. Modelo de dados conceitual

O modelo abaixo é uma referência inicial. A auditoria do banco existente
deverá orientar migrações e reaproveitamento de tabelas.

### 6.1 Núcleo e segurança

-   `companies`
-   `company_settings`
-   `people`
-   `employees`
-   `employee_documents`
-   `users`
-   `roles`
-   `permissions`
-   `role_user`
-   `permission_role`
-   `audit_logs`
-   `notifications`

### 6.2 Frota

-   `vehicle_types`
-   `vehicles`
-   `vehicle_documents`
-   `vehicle_contracts`
-   `vehicle_maintenances`
-   `vehicle_fuelings`
-   `vehicle_occurrences`
-   `vehicle_assignments`

### 6.3 Armazém e manifestos

-   `distribution_centers`
-   `manifests`
-   `manifest_items`
-   `manifest_receipts`
-   `manifest_divergences`
-   `packages` ou `volumes`
-   `warehouse_locations`
-   `package_movements`
-   `picking_batches`
-   `picking_batch_items`

### 6.4 Rotas e entregas

-   `routes`
-   `route_assignments`
-   `route_stops`
-   `route_stop_packages`
-   `dispatches`
-   `dispatch_items`
-   `delivery_attempts`
-   `delivery_attempt_items`
-   `delivery_occurrences`
-   `occurrence_resolutions`
-   `redelivery_links`
-   `delivery_proofs`

### 6.5 Financeiro

-   `financial_accounts`
-   `financial_categories`
-   `cost_centers`
-   `payables`
-   `receivables`
-   `financial_entries`
-   `financial_entry_allocations`
-   `bank_transactions`
-   `cash_transfers`
-   `driver_advances`
-   `expense_reports`
-   `expense_report_items`
-   `third_party_payments`

### 6.6 Regras de modelagem

-   Usar chaves primárias consistentes e chaves estrangeiras.
-   Definir `DECIMAL` para valores monetários e medidas; nunca usar
    `FLOAT` para dinheiro.
-   Definir precisão de peso e dimensões conforme necessidade real.
-   Usar timestamps e timezone de forma consistente; exibir no fuso da
    operação.
-   Criar índices compostos para consultas por empresa, status, data e
    identificadores.
-   Usar soft delete apenas quando fizer sentido; status e histórico são
    preferíveis para dados operacionais.
-   Não armazenar listas de volumes ou paradas em campos JSON como
    substituto de relações normalizadas.
-   Criar constraints únicas para protocolo e código de volume no escopo
    correto.
-   Documentar estados permitidos e transições de cada processo.

------------------------------------------------------------------------

## 7. Segurança, privacidade e governança

### 7.1 Autenticação

Implementar:

-   Recuperação de senha por fluxo seguro.
-   Alteração de senha pelo usuário.
-   Política mínima de senha.
-   Limitação de tentativas de login.
-   Encerramento e invalidação de sessões.
-   Segundo fator para perfis administrativos, após implantação do
    fluxo-base.
-   Registro de acessos relevantes.

### 7.2 Autorização

Adotar permissões por módulo e ação, por exemplo:

-   `routes.view`
-   `routes.create`
-   `routes.update`
-   `routes.cancel`
-   `dispatches.authorize`
-   `manifests.receive`
-   `manifests.conference`
-   `occurrences.resolve`
-   `employees.manage`
-   `finance.payables.view`
-   `finance.payables.approve`

As permissões devem ser avaliadas no backend. Ocultar um botão não é
controle de segurança.

### 7.3 Isolamento multiempresa

-   Aplicar escopo por empresa em consultas e comandos.
-   Validar empresa em todas as relações.
-   Testar tentativa de acessar ID de outra empresa.
-   Evitar consultas sem escopo em controllers, jobs e exports.
-   Não permitir que um usuário altere o `empresa_id` para acessar outra
    empresa.
-   Criar testes automatizados de isolamento para cada módulo.

### 7.4 Auditoria

Registrar, no mínimo:

-   Usuário e empresa.
-   Ação executada.
-   Tipo e ID do registro.
-   Data/hora.
-   Dados relevantes antes/depois, com cuidado para não gravar segredos.
-   Justificativa quando exigida.
-   Origem da operação (web, mobile, integração ou job).

Senhas, tokens, documentos sensíveis completos e dados de autenticação
não devem ser registrados em logs.

### 7.5 LGPD e arquivos

-   Mapear dados pessoais tratados.
-   Definir finalidade e acesso por perfil.
-   Restringir arquivos e comprovantes a storage privado.
-   Usar URLs temporárias quando necessário.
-   Definir política de retenção e descarte.
-   Registrar consentimento/base legal quando aplicável.
-   Evitar coletar localização contínua sem necessidade e política
    aprovada.
-   Proteger exportações e relatórios com autorização.

------------------------------------------------------------------------

## 8. Interface e experiência de uso

### 8.1 Gestor

Interface voltada ao administrativo:

-   Dashboard de gestão.
-   Cadastros corporativos.
-   RH.
-   Financeiro.
-   Frota e custos.
-   Documentos e vencimentos.
-   Relatórios.

### 8.2 Transporte

Interface voltada ao fluxo diário:

-   Painel operacional.
-   Recebimento de manifesto.
-   Conferência de volumes.
-   Estoque e localização.
-   Separação.
-   Planejamento de rotas.
-   Montagem de equipes.
-   Expedição.
-   Acompanhamento de entregas.
-   Pendências e reentregas.

### 8.3 Motorista

Interface simplificada para celular:

-   Minhas rotas.
-   Paradas.
-   Dados essenciais do destinatário.
-   Ação de navegação.
-   Registrar entrega.
-   Registrar ocorrência.
-   Anexar evidência.
-   Consultar resumo da rota.

Priorizar poucos passos, botões grandes, leitura em ambiente externo e
prevenção de lançamentos duplicados.

### 8.4 Padrões de interface

-   Layout consistente entre módulos.
-   Navegação por perfil/permissão.
-   Formulários com validação no servidor.
-   Feedback claro de sucesso e falha.
-   Tabelas com paginação e filtros reais.
-   Estados vazios e carregamento.
-   Acessibilidade básica e responsividade.
-   Confirmação para ações irreversíveis.
-   Evitar telas que exibam dados de empresas diferentes.

------------------------------------------------------------------------

## 9. Estratégia de implementação por fases

A sequência abaixo prioriza segurança e fluxo físico da mercadoria. O
prazo de cada fase deverá ser estimado após auditoria, definição de
equipe e avaliação do código.

### Fase 0 --- Auditoria e preparação

**Objetivo:** conhecer o código e reduzir risco.

Atividades: - Mapear estrutura do Laravel e dependências. - Identificar
versão real de PHP/Laravel e banco. - Mapear migrations, models,
controllers, rotas e telas. - Executar testes existentes. - Verificar
logs e erros conhecidos. - Auditar autenticação, autorização e
isolamento por empresa. - Identificar funcionalidades duplicadas e
código legado. - Criar ambiente de homologação. - Definir estratégia de
backup e rollback. - Registrar baseline de desempenho.

Critério de conclusão: - Documento de auditoria aprovado. - Riscos
críticos identificados. - Ambiente de homologação reproduzível. - Plano
de migração e testes definido.

### Fase 1 --- Fundação, autenticação e multiempresa

**Objetivo:** estabilizar a base compartilhada.

Atividades: - Organizar rotas por subdomínio. - Revisar sessão e
autenticação compartilhada. - Criar autorização granular. - Padronizar
escopo de empresa. - Implementar auditoria. - Implementar recuperação e
alteração de senha. - Adicionar testes de isolamento. - Padronizar
layouts e navegação.

Critério de conclusão: - Usuário acessa apenas módulos autorizados. -
Testes comprovam isolamento entre empresas. - Sessão funciona nos
subdomínios conforme política definida. - Ações críticas geram
auditoria.

### Fase 2 --- Cadastros centrais, RH e frota

**Objetivo:** consolidar pessoas, vínculos e recursos.

Atividades: - Normalizar pessoa, colaborador e usuário. - Migrar
cadastros existentes sem perda de dados. - Criar vínculo
próprio/terceirizado. - Evoluir documentos e vencimentos. - Evoluir
veículos e contratos. - Implementar disponibilidade e histórico. -
Implementar manutenção e abastecimento em escopo inicial. - Definir
regras de bloqueio/alerta de CNH e documentação.

Critério de conclusão: - Cadastros não duplicam pessoas indevidamente. -
Recursos próprios e terceirizados são identificáveis. - Disponibilidade
e documentos podem ser consultados. - Migração validada por contagens e
amostras.

### Fase 3 --- Manifesto e recebimento

**Objetivo:** controlar a entrada da mercadoria.

Atividades: - Cadastro/importação de manifesto. - Registro de chegada. -
Conferência de volumes individuais. - Divergências de quantidade e
condição. - Autorização de recebimento parcial. - Etiquetas e
identificação de volume. - Histórico de conferência. - Liberação para
estoque.

Critério de conclusão: - Cada volume recebido tem identificador único. -
Previsto e recebido são comparáveis. - Divergências não desaparecem sem
resolução. - Não há liberação indevida de volume.

### Fase 4 --- Estoque e separação

**Objetivo:** localizar e preparar a mercadoria.

Atividades: - Cadastro de localizações internas. - Movimentações de
volume. - Lotes de separação. - Leitura de código de barras/QR. -
Agrupamento por região/rota. - Tratamento de volume não encontrado. -
Controle de duplicidade. - Painel de volumes disponíveis.

Critério de conclusão: - É possível localizar cada volume. - Toda
movimentação tem responsável e histórico. - Um volume não pode estar em
dois lotes ativos. - Lote encerrado disponibiliza os volumes
corretamente.

### Fase 5 --- Planejamento, equipes e expedição

**Objetivo:** preparar e autorizar a saída da carga.

Atividades: - Evoluir criação e edição controlada de rotas. - Planejar
paradas e volumes. - Montar equipe dinâmica. - Validar disponibilidade e
capacidade. - Conferir carga por leitura. - Gerar romaneio. - Autorizar
saída. - Registrar retorno e encerramento. - Preservar protocolos e
histórico.

Critério de conclusão: - Rota possui equipe, veículo e carga
identificados. - Carga expedida corresponde à conferência. - Saída tem
responsável e data/hora. - Replanejamentos ficam auditados.

### Fase 6 --- Entregas e ocorrências

**Objetivo:** fechar o ciclo de entrega.

Atividades: - Interface mobile-first do motorista. - Registro de
tentativa por volume. - Recebedor e observações. - Foto/assinatura
conforme política. - Localização pontual opcional. - Pendências e
resoluções. - Reentrega vinculada à origem. - Comprovante digital. -
Link de rastreio com acesso seguro. - Notificações para o operacional.

Critério de conclusão: - Motorista só registra o que lhe foi
atribuído. - Não há duplicidade de tentativa por reenvio. - Histórico
original é preservado. - Ocorrência e reentrega são rastreáveis. -
Comprovantes são privados e acessíveis a usuários autorizados.

### Fase 7 --- Financeiro

**Objetivo:** controlar compromissos, despesas, receitas e caixa.

Atividades: - Plano de categorias gerenciais. - Contas a pagar e
receber. - Caixa e bancos. - Centros de custo. - Adiantamentos. -
Prestação de contas. - Despesas de viagem. - Pagamento de terceiros. -
Relatórios e fluxo de caixa. - Integração com frota e operação.

Critério de conclusão: - Lançamentos possuem origem e responsável. -
Valores não são duplicados por reprocessamento. - Contas a pagar/receber
têm estados e histórico. - Relatórios conciliam com os lançamentos de
origem.

### Fase 8 --- Indicadores, relatórios e otimização

**Objetivo:** dar visibilidade gerencial e melhorar produtividade.

Atividades: - Dashboards por perfil. - Relatórios operacionais. -
Indicadores de entrega. - Custo por rota/veículo. - Produtividade por
equipe. - Indicadores de divergência e avaria. - Exportação
autorizada. - Otimização de consultas e índices.

Critério de conclusão: - Cada indicador tem fórmula documentada. -
Totais podem ser rastreados até os registros de origem. - Exportações
respeitam permissões e empresa. - Desempenho atende metas acordadas.

### Fase 9 --- Recursos avançados

Itens candidatos: - PWA e instalação no celular. - Operação offline com
sincronização e resolução de conflitos. - GPS contínuo, se justificado e
aprovado. - Integração com centros de distribuição. - Integração
bancária. - Integração fiscal/contábil. - Multi-depósito. - Otimização
avançada de rotas. - Portal do cliente. - API pública/privada
documentada.

A entrada desses recursos depende de priorização e análise de
custo/benefício.

------------------------------------------------------------------------

## 10. Regras críticas de negócio

As regras abaixo devem ser implementadas no backend e cobertas por
testes.

### 10.1 Manifesto e volumes

-   Um volume pertence a uma origem documental identificável.
-   Código de volume é único no escopo definido.
-   Recebimento previsto e recebido são dados distintos.
-   Divergência exige tratamento ou autorização.
-   Movimentação registra origem, destino, usuário e data/hora.
-   Volume não pode ser separado ou expedido duas vezes simultaneamente.

### 10.2 Rotas e equipes

-   Rota pertence a uma empresa.
-   Paradas e volumes devem pertencer ao mesmo contexto empresarial.
-   Equipe e veículo precisam estar disponíveis.
-   Conflito de escala deve ser impedido ou explicitamente autorizado.
-   Capacidade deve ser validada quando houver dados confiáveis.
-   Mudanças de equipe e carga precisam de histórico.

### 10.3 Entregas

-   Motorista só acessa rotas atribuídas.
-   Requisições repetidas não podem gerar entregas duplicadas.
-   Tentativas anteriores não são apagadas.
-   Entrega parcial deve ser suportada.
-   Ocorrência deve manter vínculo com rota, parada e volume.
-   Reentrega deve apontar para a ocorrência de origem.

### 10.4 Financeiro

-   Valor monetário usa tipo decimal.
-   Lançamento deve ter origem, categoria, competência e vencimento
    quando aplicável.
-   Reprocessamento de evento não pode duplicar lançamento.
-   Estorno deve gerar histórico, não apagar silenciosamente o
    lançamento.
-   Entrega concluída não significa recebimento financeiro.

### 10.5 Isolamento e permissões

-   Toda operação verifica usuário, empresa, papel e permissão.
-   A autorização é aplicada no servidor.
-   IDs enviados pelo cliente não são confiáveis.
-   Jobs e exports também respeitam o escopo empresarial.
-   Ações administrativas sensíveis exigem auditoria.

------------------------------------------------------------------------

## 11. Testes e qualidade

### 11.1 Pirâmide de testes

-   **Unitários:** cálculos, validações, transições de estado e regras
    isoladas.
-   **Feature:** fluxos HTTP, autorização, persistência e integração
    entre módulos.
-   **Integração:** filas, storage, mapas, notificações e serviços
    externos.
-   **E2E:** fluxos críticos de ponta a ponta.
-   **Arquitetura:** dependências entre módulos e prevenção de acesso
    indevido.

### 11.2 Cenários obrigatórios

-   Usuário de uma empresa tenta consultar rota de outra.
-   Motorista tenta registrar entrega de outro motorista.
-   Motorista envia o mesmo resultado duas vezes.
-   Volume é incluído em duas separações.
-   Volume já expedido é incluído em outra expedição.
-   Manifesto possui falta ou excedente.
-   Rota falha durante geocodificação e não deixa registros parciais.
-   Reentrega é criada duas vezes para a mesma pendência.
-   Usuário sem permissão chama endpoint diretamente.
-   Job é executado novamente.
-   Arquivo privado é acessado por usuário não autorizado.
-   Lançamento financeiro é criado por evento duplicado.
-   Veículo ou motorista indisponível é escalado.

### 11.3 Critérios de qualidade

-   Nenhum erro crítico conhecido aberto no fluxo entregue.
-   Testes automatizados para regras críticas.
-   Revisão de código por pull request.
-   Migrations testadas em cópia do banco.
-   Logs sem dados sensíveis.
-   Monitoramento de exceções e filas.
-   Plano de rollback por release.
-   Homologação funcional com usuários da operação.

------------------------------------------------------------------------

## 12. Migração de dados e compatibilidade

A migração deve preservar os dados e protocolos existentes.

Procedimento:

1.  Backup completo e validado.
2.  Inventário de tabelas e relacionamentos.
3.  Mapeamento do modelo atual para o novo.
4.  Identificação de duplicidades e dados inválidos.
5.  Scripts de migração idempotentes.
6.  Migração em homologação.
7.  Comparação de contagens e amostras.
8.  Teste de login e permissões.
9.  Teste de rotas, protocolos e entregas históricas.
10. Plano de corte e rollback.
11. Migração de produção em janela controlada.
12. Monitoramento pós-implantação.

Não remover colunas ou tabelas antigas até confirmar que não são mais
utilizadas e que existe plano de reversão.

------------------------------------------------------------------------

## 13. DevOps, ambientes e publicação

### 13.1 Ambientes

-   **Local:** desenvolvimento individual.
-   **Integração:** validação de branches e testes.
-   **Homologação:** validação funcional com dados controlados.
-   **Produção:** operação real.

### 13.2 Pipeline recomendado

1.  Instalação de dependências.
2.  Verificação de estilo e análise estática.
3.  Testes unitários e feature.
4.  Verificação de migrations.
5.  Build de assets.
6.  Revisão/aprovação do pull request.
7.  Deploy em homologação.
8.  Teste de fumaça.
9.  Aprovação de produção.
10. Backup e deploy.
11. Execução controlada de migrations.
12. Verificação de filas, scheduler e logs.

### 13.3 Operação

-   HTTPS obrigatório.
-   Segredos em variáveis de ambiente/secret manager.
-   Banco não exposto publicamente.
-   Backups automatizados e teste de restauração.
-   Worker de filas supervisionado.
-   Scheduler monitorado.
-   Logs centralizados.
-   Monitoramento de espaço, CPU, memória e banco.
-   Política de atualização de dependências.
-   Procedimento documentado para indisponibilidade.

------------------------------------------------------------------------

## 14. Organização do trabalho e entregáveis

Cada fase deverá gerar:

-   Requisitos revisados.
-   Decisões técnicas registradas.
-   Migrations.
-   Código backend.
-   Interfaces.
-   Policies e validações.
-   Testes automatizados.
-   Documentação de operação.
-   Evidências de homologação.
-   Pull request revisável.
-   Plano de deploy e rollback.

### 14.1 Padrão de branches

Sugestão:

-   `main`: produção.
-   `develop` ou branch de integração: homologação integrada, se o fluxo
    do time exigir.
-   `feature/<modulo>-<descricao>`
-   `fix/<modulo>-<descricao>`
-   `hotfix/<descricao>`

O padrão deve acompanhar a estratégia Git já adotada pela equipe, sem
criar branches desnecessárias.

### 14.2 Critério de conclusão de uma tarefa

Uma tarefa só será considerada concluída quando:

-   Regra de negócio estiver implementada no backend.
-   Permissões estiverem verificadas.
-   Isolamento por empresa estiver coberto.
-   Validações e mensagens estiverem implementadas.
-   Testes relevantes passarem.
-   Interface estiver integrada.
-   Logs/auditoria estiverem adequados.
-   Documentação estiver atualizada.
-   Pull request estiver revisado e aprovado.

------------------------------------------------------------------------

## 15. Priorização

### Prioridade P0 --- segurança e integridade

-   Auditoria técnica.
-   Isolamento multiempresa.
-   Autenticação e autorização.
-   Backup e rollback.
-   Auditoria de ações críticas.
-   Integridade de rotas, volumes e protocolos.

### Prioridade P1 --- fluxo operacional central

-   Manifestos.
-   Recebimento e conferência.
-   Identificação individual de volumes.
-   Estoque temporário.
-   Separação.
-   Planejamento de rotas.
-   Expedição e conferência de carga.
-   Entrega e ocorrências.

### Prioridade P2 --- gestão administrativa

-   Cadastros centrais.
-   RH.
-   Frota avançada.
-   Financeiro.
-   Contratos e documentos.
-   Relatórios gerenciais.

### Prioridade P3 --- automação e expansão

-   Notificações avançadas.
-   Portal do cliente.
-   Rastreamento.
-   Offline.
-   Integrações externas.
-   Multi-depósito.
-   Otimização avançada de rotas.

A priorização pode mudar conforme a auditoria identificar riscos ou
dependências.

------------------------------------------------------------------------

## 16. Indicadores de sucesso do projeto

### Operação

-   Percentual de volumes rastreáveis.
-   Divergências por manifesto.
-   Tempo médio entre recebimento e liberação.
-   Tempo de separação por lote.
-   Percentual de cargas conferidas sem divergência.
-   Percentual de entregas na primeira tentativa.
-   Taxa de reentrega.
-   Ocorrências abertas por período.

### Frota

-   Disponibilidade da frota.
-   Custo por quilômetro, viagem e entrega.
-   Manutenção preventiva realizada no prazo.
-   Consumo por veículo, quando houver dados confiáveis.

### Financeiro

-   Contas vencidas.
-   Acurácia do fluxo de caixa.
-   Despesa por centro de custo.
-   Custo operacional por entrega.
-   Adiantamentos sem prestação de contas.

### Tecnologia

-   Disponibilidade da aplicação.
-   Tempo de resposta das telas críticas.
-   Taxa de erros.
-   Jobs com falha.
-   Tempo de recuperação.
-   Percentual de fluxos críticos cobertos por testes.

As metas numéricas deverão ser definidas após obter uma linha de base
real da operação.

------------------------------------------------------------------------

## 17. Decisões pendentes antes da implementação

As decisões abaixo precisam ser formalizadas, pois alteram modelagem,
regras ou cronograma:

1.  **Banco:** confirmar MySQL ou MariaDB e versão suportada pelo
    ambiente.
2.  **Sessão:** confirmar se haverá sessão compartilhada entre
    subdomínios ou autenticação central com redirecionamento.
3.  **Pessoas:** definir se uma pessoa poderá ter vínculos com mais de
    uma empresa.
4.  **Terceiros:** definir quais documentos, contratos e dados
    financeiros serão obrigatórios.
5.  **Manifesto:** definir se haverá digitação manual, importação de
    planilha, integração ou todos.
6.  **Volumes:** definir quais campos são obrigatórios na identificação
    individual.
7.  **Código de barras:** definir padrão de etiqueta e equipamento de
    leitura.
8.  **Estoque:** definir áreas internas e regras de movimentação.
9.  **Separação:** definir se o agrupamento será por cidade, região,
    CEP, cliente ou combinação.
10. **Capacidade:** definir se peso e dimensões serão obrigatórios para
    veículos e volumes.
11. **CNH:** definir política de bloqueio ou alerta para CNH vencida e
    documentos pendentes.
12. **Expedição:** definir quem pode autorizar a saída da carga.
13. **Comprovante:** definir se foto, assinatura e geolocalização serão
    obrigatórias ou opcionais.
14. **Privacidade:** definir política de retenção de fotos, assinaturas
    e localização.
15. **Financeiro:** definir categorias, centros de custo, aprovação e
    níveis de acesso.
16. **Faturamento:** definir se será interno ou integrado a sistema
    externo.
17. **Relatórios:** definir indicadores prioritários para diretoria e
    operação.
18. **Integrações:** identificar centros de distribuição, bancos, mapas
    e serviços externos envolvidos.

------------------------------------------------------------------------

## 18. Riscos e mitigação

  -------------------------------------------------------------------------
  Risco                   Impacto                   Mitigação
  ----------------------- ------------------------- -----------------------
  Alterar código sem      Quebra de funções         Fase 0 e testes de
  auditoria               existentes                regressão

  Falha de isolamento     Exposição de dados        Escopos, policies e
  entre empresas                                    testes negativos

  Volume sem              Perda de rastreabilidade  Código único e
  identificação                                     movimentação
  individual                                        obrigatória

  Divergência de          Estoque incorreto         Fluxo de divergência e
  manifesto ignorada                                autorização

  Expedição sem           Carga incorreta           Conferência por volume
  conferência                                       e liberação formal

  Reentrega duplicada     Duplicidade operacional   Idempotência e vínculo
                                                    com ocorrência

  Integração financeira   Lançamentos indevidos     Regras explícitas e
  automática incorreta                              conciliação

  Sessão compartilhada    Risco de acesso           HTTPS, cookies seguros
  mal configurada                                   e autorização por host

  Migração sem rollback   Indisponibilidade/perda   Backup, ensaio e plano
                                                    de reversão

  Escopo excessivo        Atraso e baixa qualidade  Fases, prioridades e
  simultâneo                                        critérios de aceite
  -------------------------------------------------------------------------

------------------------------------------------------------------------

## 19. Documentação técnica a manter

Criar e manter:

-   `README.md` --- instalação, configuração e execução.
-   `docs/arquitetura.md` --- visão geral e módulos.
-   `docs/auditoria-sistema-atual.md` --- estado confirmado do código.
-   `docs/regras-de-negocio.md` --- regras e transições.
-   `docs/modelo-de-dados.md` --- entidades e relacionamentos.
-   `docs/permissoes.md` --- papéis e permissões.
-   `docs/fluxo-operacional.md` --- manifesto até entrega.
-   `docs/financeiro.md` --- lançamentos e integrações.
-   `docs/deploy.md` --- publicação e rollback.
-   `docs/decisoes/` --- decisões arquiteturais (ADRs).
-   `CHANGELOG.md` --- alterações relevantes por versão.

------------------------------------------------------------------------

## 20. Referências técnicas oficiais

As decisões finais de implementação devem considerar a versão
efetivamente instalada e a documentação compatível.

-   Laravel 12 --- documentação: https://laravel.com/docs/12.x
-   Laravel Authentication: https://laravel.com/docs/12.x/authentication
-   Laravel Authorization: https://laravel.com/docs/12.x/authorization
-   Laravel Database Transactions:
    https://laravel.com/docs/12.x/database
-   Laravel Queues: https://laravel.com/docs/12.x/queues
-   Laravel Events: https://laravel.com/docs/12.x/events
-   Laravel Notifications: https://laravel.com/docs/12.x/notifications
-   Laravel Filesystem: https://laravel.com/docs/12.x/filesystem
-   Laravel Testing: https://laravel.com/docs/12.x/testing
-   PHP: https://www.php.net/docs.php
-   MySQL: https://dev.mysql.com/doc/
-   MariaDB: https://mariadb.com/kb/en/documentation/
-   OWASP ASVS:
    https://owasp.org/www-project-application-security-verification-standard/
-   OWASP Cheat Sheet Series: https://cheatsheetseries.owasp.org/
-   Lei Geral de Proteção de Dados (Lei nº 13.709/2018):
    https://www.planalto.gov.br/ccivil_03/\_ato2015-2018/2018/lei/l13709.htm

------------------------------------------------------------------------

## 21. Diretriz final de execução

A ordem recomendada é:

1.  Auditar o repositório e confirmar o que realmente funciona.
2.  Corrigir riscos críticos de segurança e integridade.
3.  Consolidar cadastros, autenticação, permissões e isolamento
    multiempresa.
4.  Implementar manifesto, recebimento e rastreabilidade por volume.
5.  Implementar estoque temporário e separação.
6.  Evoluir planejamento de rotas, equipes, conferência e expedição.
7.  Evoluir entregas, comprovantes, ocorrências e reentregas.
8.  Implantar RH, frota e financeiro conforme prioridade validada.
9.  Consolidar relatórios e indicadores.
10. Planejar recursos avançados somente depois de estabilizar o fluxo
    principal.

**Regra de governança:** nenhuma etapa deve ser considerada concluída
apenas por ter telas prontas. A entrega exige regra de negócio no
backend, autorização, isolamento empresarial, persistência íntegra,
testes, documentação e validação por usuários da operação.
