<?php

namespace App\Http\Controllers;

use App\Enums\Perfil;
use Illuminate\View\View;

class PainelController extends Controller
{
    public function index(): View
    {
        $usuario = auth()->user();
        $modulos = [];

        if ($usuario->permite(Perfil::Plataforma)) {
            $modulos[] = ['titulo' => 'Empresas', 'texto' => 'Cadastra e ativa as empresas que usam o sistema.', 'rota' => 'empresas.index'];
        }

        if ($usuario->permite(Perfil::Administrador)) {
            $modulos[] = ['titulo' => 'Colaboradores', 'texto' => 'Administrador, operacional, motorista, ajudante e conferente.', 'rota' => 'usuarios.index'];
            $modulos[] = ['titulo' => 'Veículos', 'texto' => 'Frota da empresa, com placa, tipo e vínculo.', 'rota' => 'veiculos.index'];
            $modulos[] = ['titulo' => 'Rotas', 'texto' => 'Acompanha o mapa e a lista das rotas em tempo real.', 'rota' => 'rotas.index'];
        }

        if ($usuario->permite(Perfil::Operacional)) {
            $modulos[] = ['titulo' => 'Rotas', 'texto' => 'Monta a equipe, escolhe o veículo e define a rota.', 'rota' => 'rotas.index'];
            $modulos[] = ['titulo' => 'Pendências de entrega', 'texto' => 'Resolve ausência, endereço, avaria e recusa.', 'rota' => 'pendencias.index'];
            $modulos[] = ['titulo' => 'CNH e multas', 'texto' => 'Situações do motorista antes de colocá-lo em uma rota.', 'rota' => 'condutor.index'];
        }

        if ($usuario->permite(Perfil::Motorista)) {
            $modulos[] = ['titulo' => 'Minhas entregas', 'texto' => 'Paradas de hoje atribuídas a você que ainda não foram entregues.', 'rota' => 'lancamentos.index'];
        }

        return view('painel', ['modulos' => $modulos]);
    }
}
