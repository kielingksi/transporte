<?php

namespace App\Modules\Site\Services;

use App\Modules\Site\Models\SiteConteudo;

class ConteudoSite
{
    /** @var array<string, string>|null */
    private static ?array $salvos = null;

    /**
     * @return array<string, array{nome: string, campos: list<array{chave: string, rotulo: string, tipo: string, padrao: string}>}>
     */
    public static function secoes(): array
    {
        return [
            'home' => [
                'nome' => 'Home',
                'campos' => [
                    self::campo('home.titulo_pagina', 'Título da página', 'texto', 'KSI Transporte — Conectando sua empresa a todo o Brasil'),
                    self::campo('home.descricao', 'Descrição da página', 'area', 'KSI Transporte. Cotação para todo o Brasil, operação própria na Fronteira Oeste e parceiros TW, Rodonaves, Centrosul, Aviação Ouro e Prata e Lovato.'),
                    self::campo('home.banner', 'Imagem do banner', 'imagem', 'img/banner-ksi.jpg'),
                    self::campo('home.banner_alt', 'Texto alternativo do banner', 'area', 'KSI Transportes. Conectando destinos, entregando resultados.'),
                    self::campo('home.rodape_nome', 'Nome no rodapé', 'texto', 'KSI Transporte'),
                    self::campo('home.rodape_frase', 'Frase do rodapé', 'texto', 'Conectando destinos, entregando resultados.'),
                ],
            ],
            'empresa' => [
                'nome' => 'A KSI',
                'campos' => [
                    self::campo('empresa.olho', 'Linha de apoio', 'area', 'KSI Transporte · parceria estratégica em logística e distribuição'),
                    self::campo('empresa.titulo', 'Título', 'area', 'Conectando sua empresa a todo o Brasil'),
                    self::campo('empresa.texto', 'Texto', 'area', 'Com a força de grandes parceiros, a KSI Transporte leva seus produtos mais longe. A empresa é sinônimo de excelência em logística, distribuição e representação, com soluções ágeis e seguras na Fronteira Oeste e em todo o Brasil.'),
                    self::campo('empresa.numero', 'Número em destaque', 'texto', '20+'),
                    self::campo('empresa.numero_legenda', 'Legenda do número', 'texto', 'anos construindo relações de confiança'),
                ],
            ],
            'cotacao' => [
                'nome' => 'Cotação',
                'campos' => [
                    self::campo('cotacao.titulo', 'Título', 'area', 'Faça sua cotação conosco'),
                    self::campo('cotacao.olho', 'Linha de apoio', 'area', 'Para todo o Brasil. Sua carga em todo o Brasil.'),
                    self::campo('cotacao.aereo_titulo', 'Título do transporte aéreo', 'texto', 'Transporte aéreo'),
                    self::campo('cotacao.aereo_texto', 'Texto do transporte aéreo', 'texto', 'Para a Região Nordeste.'),
                    self::campo('cotacao.rodo_titulo', 'Título do transporte rodoviário', 'texto', 'Transporte rodoviário'),
                    self::campo('cotacao.rodo_texto', 'Texto do transporte rodoviário', 'texto', 'Para o restante do Brasil.'),
                    self::campo('cotacao.dados_titulo', 'Título dos dados necessários', 'texto', 'Dados necessários para cotação'),
                    self::campo('cotacao.dados_itens', 'Itens dos dados necessários (um por linha)', 'linhas', "CNPJ ou CPF do remetente / destinatário\nCEP remetente / destinatário\nNFe de transferência, se possuir, ou declaração até 2500\nValor da NFe\nComprimento, largura, altura, peso e cubagem"),
                    self::campo('cotacao.botao_solicitar', 'Botão de solicitação', 'texto', 'Solicite sua cotação'),
                    self::campo('cotacao.botao_acompanhar', 'Botão de acompanhamento', 'texto', 'Acompanhar cotação'),
                    self::campo('cotacao.prazo_titulo', 'Título do prazo', 'texto', 'Prazo de entrega'),
                    self::campo('cotacao.prazo_volume', 'Prazo em destaque', 'texto', '1 a 8 dias úteis'),
                    self::campo('cotacao.prazo_texto', 'Texto do prazo', 'area', 'Com a força dos parceiros, a KSI Transporte leva o produto mais longe.'),
                ],
            ],
            'operacao' => [
                'nome' => 'Operação',
                'campos' => [
                    self::campo('operacao.titulo', 'Título', 'area', 'Capacidade operacional'),
                    self::campo('operacao.olho', 'Linha de apoio', 'area', 'Estrutura própria, pronta para escalar'),
                    self::campo('operacao.galpao_titulo', 'Título do galpão', 'texto', 'Galpão em Alegrete'),
                    self::campo('operacao.galpao_texto', 'Texto do galpão', 'area', 'Mais de 1.000 m² ocupados, a menos de 1 km da entrada principal da cidade.'),
                    self::campo('operacao.galpao_itens', 'Itens do galpão (um por linha)', 'linhas', "456 m² de armazenagem, com cozinha e banheiro\n102 m² de atendimento e administração\nmais de 500 m² abertos, com borracharia e oficina para consertos simples"),
                    self::campo('operacao.frota_titulo', 'Título da frota', 'texto', 'Frota própria'),
                    self::campo('operacao.frota_texto', 'Texto da frota', 'area', '2 caminhões baú e 3 Fiorinos, com flexibilidade para diferentes volumes.'),
                    self::campo('operacao.frota_itens', 'Itens da frota (um por linha)', 'linhas', "3 km do centro de Alegrete\nno máximo 10 km de mais de 70% das empresas da cidade"),
                    self::campo('operacao.equipe_titulo', 'Título da equipe', 'texto', 'Equipe de 10 pessoas'),
                    self::campo('operacao.equipe_texto', 'Texto da equipe', 'area', 'Administrativo e comercial integrados ao suporte da operação.'),
                    self::campo('operacao.equipe_itens', 'Itens da equipe (um por linha)', 'linhas', "4 motoristas com carteira D\n3 auxiliares de carga\n3 administrativos"),
                ],
            ],
            'presenca' => [
                'nome' => 'Presença',
                'campos' => [
                    self::campo('presenca.titulo', 'Título', 'area', 'Presença na Fronteira Oeste'),
                    self::campo('presenca.olho', 'Linha de apoio', 'area', 'Alegrete todos os dias. Manoel Viana às quintas. Quaraí às terças e sextas.'),
                    self::campo('presenca.matriz', 'Título da matriz', 'texto', 'Matriz de atendimento'),
                    self::campo('presenca.seg', 'Coluna segunda', 'texto', 'Seg'),
                    self::campo('presenca.ter', 'Coluna terça', 'texto', 'Ter'),
                    self::campo('presenca.qua', 'Coluna quarta', 'texto', 'Qua'),
                    self::campo('presenca.qui', 'Coluna quinta', 'texto', 'Qui'),
                    self::campo('presenca.sex', 'Coluna sexta', 'texto', 'Sex'),
                    self::campo('presenca.alegrete', 'Cidade Alegrete', 'texto', 'Alegrete'),
                    self::campo('presenca.alegrete_seg', 'Alegrete segunda', 'texto', '8h às 18:24h'),
                    self::campo('presenca.alegrete_ter', 'Alegrete terça', 'texto', '8h às 18:24h'),
                    self::campo('presenca.alegrete_qua', 'Alegrete quarta', 'texto', '8h às 18:24h'),
                    self::campo('presenca.alegrete_qui', 'Alegrete quinta', 'texto', '8h às 18:24h'),
                    self::campo('presenca.alegrete_sex', 'Alegrete sexta', 'texto', '8h às 18:24h'),
                    self::campo('presenca.quarai', 'Cidade Quaraí', 'texto', 'Quaraí'),
                    self::campo('presenca.quarai_seg', 'Quaraí segunda', 'texto', '—'),
                    self::campo('presenca.quarai_ter', 'Quaraí terça', 'texto', '9h às 17h'),
                    self::campo('presenca.quarai_qua', 'Quaraí quarta', 'texto', '—'),
                    self::campo('presenca.quarai_qui', 'Quaraí quinta', 'texto', '—'),
                    self::campo('presenca.quarai_sex', 'Quaraí sexta', 'texto', '9h às 17h'),
                    self::campo('presenca.manoel', 'Cidade Manoel Viana', 'texto', 'Manoel Viana'),
                    self::campo('presenca.manoel_seg', 'Manoel Viana segunda', 'texto', '—'),
                    self::campo('presenca.manoel_ter', 'Manoel Viana terça', 'texto', '—'),
                    self::campo('presenca.manoel_qua', 'Manoel Viana quarta', 'texto', '—'),
                    self::campo('presenca.manoel_qui', 'Manoel Viana quinta', 'texto', '9h às 17h'),
                    self::campo('presenca.manoel_sex', 'Manoel Viana sexta', 'texto', '—'),
                    self::campo('presenca.expertise_titulo', 'Título da expertise', 'texto', 'Expertise regional'),
                    self::campo('presenca.expertise_texto', 'Texto da expertise', 'area', 'Amplo conhecimento geográfico e comercial da Fronteira Oeste.'),
                    self::campo('presenca.agil_titulo', 'Título das entregas', 'texto', 'Entregas ágeis'),
                    self::campo('presenca.agil_texto', 'Texto das entregas', 'area', 'Frota e logística 100% próprias, com velocidade e segurança.'),
                    self::campo('presenca.premium_titulo', 'Título do atendimento', 'texto', 'Atendimento premium'),
                    self::campo('presenca.premium_texto', 'Texto do atendimento', 'area', 'Relacionamento próximo, ágil e personalizado para cada cliente.'),
                ],
            ],
            'parceiros' => [
                'nome' => 'Parceiros',
                'campos' => [
                    self::campo('parceiros.titulo', 'Título', 'area', 'Nossos parceiros para transportar em todo o Brasil'),
                    self::campo('parceiros.olho', 'Linha de apoio', 'area', 'Média de 200 entregas por semana na operação da KSI Transporte.'),
                    self::campo('parceiros.logo1', 'Logo 1', 'imagem', ''),
                    self::campo('parceiros.logo1_alt', 'Nome do logo 1', 'texto', ''),
                    self::campo('parceiros.logo1_veiculos', 'Ícones abaixo do logo 1', 'veiculos', ''),
                    self::campo('parceiros.logo2', 'Logo 2', 'imagem', ''),
                    self::campo('parceiros.logo2_alt', 'Nome do logo 2', 'texto', ''),
                    self::campo('parceiros.logo2_veiculos', 'Ícones abaixo do logo 2', 'veiculos', ''),
                    self::campo('parceiros.logo3', 'Logo 3', 'imagem', ''),
                    self::campo('parceiros.logo3_alt', 'Nome do logo 3', 'texto', ''),
                    self::campo('parceiros.logo3_veiculos', 'Ícones abaixo do logo 3', 'veiculos', ''),
                    self::campo('parceiros.logo4', 'Logo 4', 'imagem', ''),
                    self::campo('parceiros.logo4_alt', 'Nome do logo 4', 'texto', ''),
                    self::campo('parceiros.logo4_veiculos', 'Ícones abaixo do logo 4', 'veiculos', ''),
                    self::campo('parceiros.logo5', 'Logo 5', 'imagem', ''),
                    self::campo('parceiros.logo5_alt', 'Nome do logo 5', 'texto', ''),
                    self::campo('parceiros.logo5_veiculos', 'Ícones abaixo do logo 5', 'veiculos', ''),
                    self::campo('parceiros.logo6', 'Logo 6', 'imagem', ''),
                    self::campo('parceiros.logo6_alt', 'Nome do logo 6', 'texto', ''),
                    self::campo('parceiros.logo6_veiculos', 'Ícones abaixo do logo 6', 'veiculos', ''),
                    self::campo('parceiros.logo7', 'Logo 7', 'imagem', ''),
                    self::campo('parceiros.logo7_alt', 'Nome do logo 7', 'texto', ''),
                    self::campo('parceiros.logo7_veiculos', 'Ícones abaixo do logo 7', 'veiculos', ''),
                ],
            ],
            'mercado' => [
                'nome' => 'Mercado',
                'campos' => [
                    self::campo('mercado.titulo', 'Título', 'area', 'Acesso imediato ao mercado'),
                    self::campo('mercado.texto', 'Texto', 'area', 'Banco de dados com mais de 1.000 empresas cadastradas.'),
                    self::campo('mercado.chamada', 'Chamada', 'area', 'Ser parceiro da KSI Transporte não é apenas sobre transporte. É sobre plugar sua marca em uma rede de contatos consolidada e pronta para fazer negócios.'),
                ],
            ],
            'diferenciais' => [
                'nome' => 'Diferenciais',
                'campos' => [
                    self::campo('diferenciais.titulo', 'Título', 'area', 'Por que escolher a KSI Transporte'),
                    self::campo('diferenciais.olho', 'Linha de apoio', 'area', 'Parceira estratégica para levar resultado ao cliente.'),
                    self::campo('diferenciais.experiencia_titulo', 'Título da experiência', 'texto', 'Experiência'),
                    self::campo('diferenciais.experiencia_texto', 'Texto da experiência', 'area', '20+ anos de know-how e credibilidade no mercado regional.'),
                    self::campo('diferenciais.capacidade_titulo', 'Título da capacidade', 'texto', 'Capacidade'),
                    self::campo('diferenciais.capacidade_texto', 'Texto da capacidade', 'area', 'Estrutura própria e robusta para operações logísticas de ponta a ponta.'),
                    self::campo('diferenciais.atendimento_titulo', 'Título do atendimento', 'texto', 'Atendimento'),
                    self::campo('diferenciais.atendimento_texto', 'Texto do atendimento', 'area', 'Equipe qualificada, com foco em soluções ágeis e personalizadas.'),
                    self::campo('diferenciais.crescimento_titulo', 'Título do crescimento', 'texto', 'Crescimento'),
                    self::campo('diferenciais.crescimento_texto', 'Texto do crescimento', 'area', 'Compromisso com a eficiência, gerando resultado e expansão para o negócio.'),
                ],
            ],
            'contato' => [
                'nome' => 'Contato',
                'campos' => [
                    self::campo('contato.titulo', 'Título', 'area', 'Vamos crescer juntos'),
                    self::campo('contato.olho', 'Linha de apoio', 'area', 'Experiência, estrutura e compromisso para levar os melhores resultados aos seus clientes.'),
                    self::campo('contato.telefone_titulo', 'Título do telefone', 'texto', 'Telefone'),
                    self::campo('contato.telefone', 'Telefone', 'texto', '(55) 99668-7695'),
                    self::campo('contato.endereco', 'Endereço', 'area', 'Rua Nilo Milano, 122 — Alegrete/RS'),
                    self::campo('contato.horario_titulo', 'Título do horário', 'texto', 'Horário de atendimento'),
                    self::campo('contato.horario_semana', 'Horário de segunda a sexta', 'texto', 'Segunda a sexta, das 8h às 18:24h.'),
                ],
            ],
        ];
    }

    public static function valor(string $chave): string
    {
        $salvos = self::salvos();
        if (array_key_exists($chave, $salvos)) {
            return (string) $salvos[$chave];
        }

        return self::padrao($chave);
    }

    /**
     * @return list<string>
     */
    public static function linhas(string $chave): array
    {
        $partes = preg_split('/\r\n|\r|\n/', self::valor($chave)) ?: [];

        return array_values(array_filter(array_map('trim', $partes), static fn (string $linha) => $linha !== ''));
    }

    public static function imagem(string $chave): string
    {
        $valor = self::valor($chave);
        if ($valor === '') {
            $valor = self::padrao($chave);
        }
        if ($valor === '') {
            return '';
        }
        if (str_starts_with($valor, 'http://') || str_starts_with($valor, 'https://')) {
            return $valor;
        }

        return asset($valor);
    }

    /**
     * @return list<array{url: string, alt: string, veiculos: list<string>}>
     */
    public static function logosParceiros(): array
    {
        $logos = [];
        for ($indice = 1; $indice <= 7; $indice++) {
            $url = self::imagem('parceiros.logo'.$indice);
            if ($url === '') {
                continue;
            }
            $nome = self::valor('parceiros.logo'.$indice.'_alt');
            $logos[] = [
                'url' => $url,
                'alt' => $nome !== '' ? $nome : 'Logo do parceiro '.$indice,
                'veiculos' => self::veiculos(self::valor('parceiros.logo'.$indice.'_veiculos')),
            ];
        }

        return $logos;
    }

    /**
     * @return list<string>
     */
    public static function veiculos(string $valor): array
    {
        $marcados = array_map('trim', explode(',', $valor));

        return array_values(array_filter(
            array_keys(self::opcoesVeiculo()),
            static fn (string $opcao) => in_array($opcao, $marcados, true)
        ));
    }

    /**
     * @return array<string, string>
     */
    public static function opcoesVeiculo(): array
    {
        return [
            'caminhao' => 'Caminhão',
            'aviao' => 'Avião',
            'onibus' => 'Ônibus',
        ];
    }

    public static function whatsapp(): string
    {
        $digitos = preg_replace('/\D/', '', self::valor('contato.telefone')) ?? '';
        if ($digitos === '') {
            return '5555996687695';
        }
        if (strlen($digitos) <= 11) {
            return '55'.$digitos;
        }

        return $digitos;
    }

    public static function padrao(string $chave): string
    {
        foreach (self::secoes() as $secao) {
            foreach ($secao['campos'] as $campo) {
                if ($campo['chave'] === $chave) {
                    return $campo['padrao'];
                }
            }
        }

        return '';
    }

    /**
     * @return array<string, string>
     */
    private static function salvos(): array
    {
        if (self::$salvos === null) {
            self::$salvos = SiteConteudo::query()->pluck('valor', 'chave')->all();
        }

        return self::$salvos;
    }

    /**
     * @return array{chave: string, rotulo: string, tipo: string, padrao: string}
     */
    private static function campo(string $chave, string $rotulo, string $tipo, string $padrao): array
    {
        return compact('chave', 'rotulo', 'tipo', 'padrao');
    }
}
