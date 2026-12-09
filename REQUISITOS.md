# Requisitos do sistema de logística

Documento do que o sistema em `sistema` faz hoje. Serve para avaliar o que já está coberto e o que pode ser expandido. A pasta PHP na raiz de `logistica` é a prova de conceito anterior e não faz parte deste escopo.

## 1. Objetivo

Uma empresa de transporte usa o escritório pela web para cadastrar a frota e a equipe, montar rotas com protocolo por parada, acompanhar a entrega e tratar o que não foi entregue. Cada empresa vê somente os próprios dados.

O uso é pelo navegador, com sessão. Não há aplicativo Android nem API para o entregador.

## 2. Perfis

Há quatro logins. Ajudante e conferente são cadastros da equipe, sem usuário e sem senha.

| Perfil | O que faz | O que não faz |
| --- | --- | --- |
| Plataforma | Cadastra empresas, atualiza o endereço e ativa ou desativa a empresa. Não pertence a uma empresa. | Não vê rotas, pessoas, veículos nem entregas das empresas. |
| Administrador | Cadastra colaboradores e veículos da própria empresa. Acompanha rotas no mapa e na linha do tempo. | Não cria rota, não monta equipe, não exclui rota, não resolve pendência e não lança entrega. |
| Operacional | Cria a rota, define motorista, ajudante, conferente e veículo, exclui rota, resolve pendência de entrega e registra CNH, multa e situações do motorista. | Não cadastra colaborador nem veículo. |
| Motorista | Vê as paradas de hoje atribuídas a ele que ainda estão pendentes e lança o resultado. | Não vê rotas de outros dias, paradas já lançadas nem dados de outra empresa. |

Quem não tem o perfil da tela recebe acesso negado. Visitante vai para o login. Quem já entrou e abre o login é levado ao painel.

## 3. Requisitos funcionais

### Acesso

- RF-01. Entrar com e-mail e senha. E-mail é único no sistema inteiro.
- RF-02. Conta inativa ou empresa inativa não entra. A mensagem é a mesma da senha errada apenas no caso de credencial inválida; acesso desativado tem mensagem própria.
- RF-03. Sair encerra a sessão.
- RF-04. O painel lista só os módulos do perfil logado.
- RF-05. Não há recuperação de senha, troca de senha pelo próprio usuário nem segundo fator.

### Empresas

- RF-06. A plataforma cadastra nome, documento e endereço. O endereço é obrigatório.
- RF-07. O endereço da empresa é o ponto de partida das rotas novas. Rotas já criadas guardam o endereço que valia na criação.
- RF-08. A plataforma pode alterar o endereço e ativar ou desativar a empresa. Nome e documento não são editados depois do cadastro.
- RF-09. Ao criar a empresa, os tipos de veículo padrão (Fiorino, Caminhão, Carro, Motocicleta) são criados para ela.

### Colaboradores

- RF-10. O administrador cadastra, numa única tela: administrador, operacional, motorista, ajudante e conferente.
- RF-11. Administrador, operacional e motorista têm nome, e-mail, senha (mínimo 6 caracteres) e telefone opcional.
- RF-12. Motorista exige a data de validade da CNH. A data impressa ainda vale. No dia seguinte a CNH aparece como vencida.
- RF-13. Ajudante e conferente têm nome e telefone. Não recebem e-mail nem senha.
- RF-14. O administrador ativa ou desativa qualquer colaborador, menos a própria conta.
- RF-15. Telefone e validade da CNH do motorista podem ser atualizados. Nome, e-mail, senha e perfil não são alterados depois do cadastro.
- RF-16. Só colaborador ativo entra na montagem da rota.

### Veículos

- RF-17. O administrador cadastra tipo, placa e vínculo. O vínculo é Proprietário ou Terceirizado.
- RF-18. A placa segue o padrão antigo ou o Mercosul (`ABC1234` ou `ABC1D23`) e é única dentro da empresa.
- RF-19. Se o tipo não existir na lista da empresa, o administrador inclui um nome novo. O tipo fica só naquela empresa.
- RF-20. Desativar exige um motivo, por exemplo oficina. Ativar apaga o motivo. Veículo inativo não entra em rota nova nem na troca de equipe.
- RF-21. Não há edição de placa, tipo ou vínculo depois do cadastro, nem exclusão pela tela.

### Rotas

- RF-22. O operacional informa o nome da rota, o motorista, o veículo e, se quiser, ajudante e conferente.
- RF-23. A partida não é digitada na rota. O sistema usa o endereço cadastrado da empresa. Sem esse endereço a rota não é criada.
- RF-24. Cada parada tem cliente, endereço, volume e valor estimado. Os quatro são obrigatórios na linha preenchida. Linha vazia é ignorada. Há no mínimo 1 e no máximo 12 paradas.
- RF-25. Volume aceita até 3 casas decimais. Valor estimado aceita 2. Vírgula brasileira é aceita. O formulário soma a carga enquanto digita.
- RF-26. Cada parada gera um protocolo `PE-AAAAMMDD-NNNN`, único na empresa, dentro da mesma gravação da rota.
- RF-27. Os endereços são geocodificados no Brasil. Coordenada `latitude,longitude` também é aceita. O trajeto nas ruas é calculado com a partida fixa como primeiro ponto, sem volta ao depósito, e o desenho fica gravado na rota.
- RF-28. Se a geocodificação, o trajeto ou a gravação falhar, nada da rota é gravado.
- RF-29. A lista e o detalhe mostram volume e valor de cada cliente e o total da carga, além de distância e duração quando o trajeto foi calculado.
- RF-30. O mapa desenha o trajeto, o ponto de partida e as paradas numeradas.
- RF-31. O operacional pode trocar motorista, ajudante, conferente e veículo de uma rota existente. Não altera paradas, nome nem partida.
- RF-32. O operacional pode excluir a rota. Os protocolos dessa rota são excluídos junto.
- RF-33. O administrador vê a mesma rota em linha do tempo vertical por protocolo: Selecionado, Em trânsito e Entregue, ou o rótulo da ocorrência. Horário desconhecido aparece como `--:--`. A lista e a linha do tempo são atualizadas sozinhas.
- RF-34. A lista de rotas mostra as 30 mais recentes da empresa.

### Lançamento da entrega

- RF-35. O motorista vê somente paradas pendentes, da rota criada hoje, em que ele é o motorista.
- RF-36. Resultados possíveis:
  - Entrega normal: exige o nome de quem recebeu. Status entregue.
  - Entregue com avaria: exige quem recebeu e a observação. Status entregue e abre pendência de avaria.
  - Recusa do cliente: exige observação. Status não entregue e abre pendência de recusa.
  - Destinatário ausente: status não entregue e abre pendência de ausência.
  - Endereço não localizado: status não entregue e abre pendência de endereço.
  - Outro problema: exige observação. Status não entregue e não abre pendência.
- RF-37. Um protocolo já lançado não é lançado de novo. O motorista não lança parada de outro motorista.

### Pendências de entrega

- RF-38. Só o operacional resolve. O administrador acompanha o efeito na rota, sem a tela de resolução.
- RF-39. A resolução depende do tipo:
  - Ausente: nova entrega, cliente retirou ou cancelada.
  - Endereço não localizado: nova entrega ou cancelada.
  - Avaria: troca, acordo ou cancelada.
  - Recusa: troca, devolução conferida ou cancelada.
- RF-40. Cancelar exige o motivo.
- RF-41. Cliente retirou exige o nome de quem retirou e o nome de quem entregou no balcão.
- RF-42. Nova entrega por endereço errado exige o endereço corrigido, que é geocodificado.
- RF-43. Nova entrega e troca geram outra rota chamada Reentrega, com a mesma equipe, o mesmo veículo, o mesmo volume e o mesmo valor. A pendência só fecha quando essa nova parada é entregue. Enquanto ela estiver pendente, não se gera outra.
- RF-44. As demais resoluções fecham a pendência na hora. Se já existir reentrega ainda pendente, ela é encerrada como não entregue.

### CNH e situações do motorista

- RF-45. O operacional vê alerta de CNH vencida ou não informada para os motoristas da empresa.
- RF-46. O operacional registra multa, exame toxicológico, pontuação ou suspensão, curso de atualização ou outra situação, com descrição e data opcional.
- RF-47. Resolver exige a descrição de como foi resolvido. A lista de resolvidas mostra as 20 mais recentes.
- RF-48. CNH vencida e pendência aberta do motorista não impedem, hoje, colocá-lo em uma rota.

## 4. Isolamento dos dados

- RF-49. Rotas, protocolos, pendências, veículos, tipos de veículo, ajudantes e conferentes ficam presos à empresa do usuário logado.
- RF-50. A plataforma não tem empresa. Por isso essas consultas não devolvem registro nenhum para ela.
- RF-51. Usuários não usam esse filtro automático. O cadastro de colaboradores filtra pela empresa na consulta. O e-mail continua único entre todas as empresas.

## 5. O que o sistema ainda não faz

Itens abaixo não estão implementados. São candidatos naturais de expansão, não compromisso de entrega.

### Entregador fora do escritório

- Aplicativo Android.
- Fila de lançamento sem internet e envio quando a rede voltar.
- Foto da assinatura ou da ocorrência.
- GPS contínuo durante a rota. Hoje o mapa mostra o trajeto planejado, não a posição ao vivo do veículo.
- API autenticada para o celular. O acesso atual é só sessão de navegador.

### Operação

- Editar ou remover uma parada depois que a rota foi criada.
- Incluir parada numa rota existente.
- Recalcular o trajeto depois de trocar a equipe ou o endereço da empresa.
- Impedir rota para motorista com CNH vencida ou com pendência de condutor aberta.
- Limite de rotas além das 30 mais recentes, filtro por data, motorista, veículo ou status.
- Busca que encontre protocolo, cliente ou placa. O campo de busca do topo é só visual.
- Impressão ou PDF do romaneio e do protocolo.
- Comprovante para o cliente, com link público de rastreio.
- Notificação para o operacional quando o motorista lança.
- Relatório de entregas, pendências, volume, valor e produtividade.

### Cadastros

- Alterar nome, e-mail, senha ou perfil de quem já tem login.
- O próprio usuário trocar a senha ou recuperar o acesso.
- Excluir veículo, colaborador ou empresa. Hoje a saída é desativar.
- Editar placa, tipo ou vínculo do veículo.
- Editar nome e documento da empresa.
- Mais de um endereço de partida por empresa, ou depósito diferente da sede.
- Documento da empresa validado como CNPJ e único.

### Plataforma e acesso

- Mais de um usuário da plataforma, com convite.
- Papéis além dos quatro, ou permissão por tela.
- Auditoria de quem alterou o quê, com histórico consultável. Hoje a observação da entrega e o motivo da desativação ficam gravados, sem trilha completa.
- Segundo fator, política de senha e bloqueio por tentativas.

## 6. Regras que a expansão precisa preservar

- Uma empresa não lê dado de outra.
- Ajudante e conferente continuam sem login, a menos que um requisito novo diga o contrário.
- O administrador acompanha e cadastra. O operacional opera a rota e a pendência. O motorista só lança o que é dele.
- Desativar veículo continua exigindo motivo.
- Tipo de veículo que não está na lista continua podendo ser incluído na empresa.
- Falha ao gerar a rota não pode deixar rota ou protocolo pela metade.
- Cliente que retira no balcão continua identificado, junto de quem entregou.
- Reentrega continua copiando equipe, veículo, volume e valor da origem.
- A CNH vale até o fim do dia impresso na habilitação.
