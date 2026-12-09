<?php

namespace App\Http\Controllers;

use App\Models\TipoVeiculo;
use App\Models\Veiculo;
use App\Support\Catalogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VeiculoController extends Controller
{
    public function index(): View
    {
        $tipos = TipoVeiculo::opcoes();
        $vinculos = Catalogo::vinculos();
        $veiculos = Veiculo::query()->orderBy('placa')->get()->map(fn (Veiculo $veiculo) => $this->linha($veiculo, $tipos, $vinculos))->values();
        $painel = null;
        $ficha = null;

        if (old('painel') === 'editar') {
            $base = $veiculos->firstWhere('id', (int) old('alvo'));
            if ($base) {
                $painel = 'editar';
                $ficha = $base;
                $ficha['placa'] = old('placa', $base['placa']);
                $ficha['tipo'] = old('tipo', $base['tipo']);
                $ficha['vinculo'] = old('vinculo', $base['vinculo']);
                $ficha['tipo_novo'] = old('tipo_novo', '');
                $ficha['motivo'] = old('motivo', $base['motivo']);
            }
        } elseif (old('painel') === 'incluir' && session()->has('errors')) {
            $painel = 'incluir';
        }

        return view('veiculos', [
            'veiculos' => $veiculos,
            'ativos' => $veiculos->where('ativo', true)->count(),
            'inativos' => $veiculos->where('ativo', false)->count(),
            'tipos' => $tipos,
            'vinculos' => $vinculos,
            'estado' => [
                'painel' => $painel,
                'ficha' => $ficha,
                'tipoNovo' => old('painel') === 'incluir' ? old('tipo', array_key_first($tipos) ?: '') : (array_key_first($tipos) ?: ''),
                'vinculoNovo' => old('painel') === 'incluir' ? old('vinculo', 'proprietario') : 'proprietario',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Veiculo::query()->create($this->validar($request));

        return redirect()->route('veiculos.index')->with('ok', 'Veículo cadastrado.');
    }

    public function atualizar(Request $request, Veiculo $veiculo): RedirectResponse
    {
        $dados = $this->validar($request, $veiculo);
        $motivo = $request->validate([
            'motivo' => [$veiculo->ativo ? 'nullable' : 'required', 'string', 'max:200'],
        ], [
            'motivo.required' => 'Informe o motivo da desativação.',
        ]);
        $dados['motivo_inativo'] = filled($motivo['motivo'] ?? null) ? $motivo['motivo'] : null;

        $veiculo->update($dados);

        return redirect()->route('veiculos.index')->with('ok', 'Veículo atualizado.');
    }

    public function situacao(Request $request, Veiculo $veiculo): RedirectResponse
    {
        if ($veiculo->ativo) {
            $dados = $request->validate([
                'motivo' => ['required', 'string', 'max:200'],
            ], [
                'motivo.required' => 'Informe o motivo da desativação.',
            ]);
            $veiculo->update([
                'ativo' => false,
                'motivo_inativo' => $dados['motivo'],
            ]);

            return redirect()->route('veiculos.index')->with('ok', 'Veículo desativado.');
        }

        $veiculo->update([
            'ativo' => true,
            'motivo_inativo' => null,
        ]);

        return redirect()->route('veiculos.index')->with('ok', 'Veículo ativado.');
    }

    private function validar(Request $request, ?Veiculo $atual = null): array
    {
        $dados = $request->validate([
            'tipo' => ['nullable', 'string'],
            'tipo_novo' => ['nullable', 'string', 'max:60'],
            'placa' => ['required', 'string'],
            'vinculo' => ['required', Rule::in(array_keys(Catalogo::vinculos()))],
        ], [
            'placa.required' => 'Informe a placa.',
            'vinculo.required' => 'Informe se o veículo é do proprietário ou terceirizado.',
        ]);

        $placa = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $dados['placa']));

        if (! preg_match('/^[A-Z]{3}[0-9][A-Z0-9][0-9]{2}$/', $placa)) {
            throw ValidationException::withMessages([
                'placa' => 'Placa inválida. Use o padrão antigo ou o Mercosul.',
            ]);
        }

        $duplicada = Veiculo::query()
            ->where('placa', $placa)
            ->when($atual, fn ($consulta) => $consulta->whereKeyNot($atual->id))
            ->exists();

        if ($duplicada) {
            throw ValidationException::withMessages([
                'placa' => 'Já existe um veículo com esta placa.',
            ]);
        }

        try {
            $tipo = filled($dados['tipo_novo'] ?? null)
                ? TipoVeiculo::incluir($dados['tipo_novo'])
                : (string) ($dados['tipo'] ?? '');
        } catch (ValidationException $erro) {
            throw ValidationException::withMessages([
                'tipo_novo' => $erro->validator->errors()->first('nome'),
            ]);
        }

        if ($tipo === '' || ! array_key_exists($tipo, TipoVeiculo::opcoes())) {
            throw ValidationException::withMessages([
                'tipo' => 'Escolha o tipo ou inclua um novo.',
            ]);
        }

        return [
            'tipo' => $tipo,
            'placa' => $placa,
            'vinculo' => $dados['vinculo'],
        ];
    }

    private function linha(Veiculo $veiculo, array $tipos, array $vinculos): array
    {
        $placa = Catalogo::formatarPlaca($veiculo->placa);

        return [
            'id' => $veiculo->id,
            'placa' => $placa,
            'letras' => mb_strtoupper(mb_substr($veiculo->placa, 0, 3)),
            'tipo' => $veiculo->tipo,
            'tipo_rotulo' => $tipos[$veiculo->tipo] ?? $veiculo->tipo,
            'vinculo' => $veiculo->vinculo,
            'vinculo_rotulo' => $vinculos[$veiculo->vinculo] ?? $veiculo->vinculo,
            'ativo' => (bool) $veiculo->ativo,
            'motivo' => trim((string) $veiculo->motivo_inativo),
            'tipo_novo' => '',
            'acao' => route('veiculos.update', $veiculo),
            'acao_situacao' => route('veiculos.situacao', $veiculo),
        ];
    }
}
