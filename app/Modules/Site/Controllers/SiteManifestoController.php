<?php

namespace App\Modules\Site\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Site\Models\SiteManifesto;
use App\Modules\Transporte\Models\TransportadoraRh;
use App\Shared\Models\TelecomPerfil;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SiteManifestoController extends Controller
{
    private const TRANSPORTADORAS = ['TW', 'RTE', 'CS', 'VOP', 'BBM'];

    public function painel(Request $request): View
    {
        $editor = $request->attributes->get('cotacao_editor');

        return view('site.manifesto', [
            'motoristas' => $this->motoristas(),
            'transportadoras' => self::TRANSPORTADORAS,
            'pendentes' => $this->lista('pendente'),
            'concluidos' => $this->lista('concluido'),
            'podeExcluir' => $this->podeExcluirManifesto($editor),
        ]);
    }

    public function criar(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'data_manifesto' => ['required', 'date'],
            'motorista_id' => ['required', 'integer'],
            'transportadora' => ['required', 'in:' . implode(',', self::TRANSPORTADORAS)],
            'numeros_cte' => ['required', 'array', 'min:1', 'max:50'],
            'numeros_cte.*' => ['required', 'string', 'max:40'],
        ], [
            'data_manifesto.required' => 'Informe a data e o horário de criação.',
            'data_manifesto.date' => 'Informe uma data e um horário válidos.',
            'motorista_id.required' => 'Selecione o motorista.',
            'transportadora.required' => 'Selecione a transportadora.',
            'transportadora.in' => 'Selecione uma transportadora válida.',
            'numeros_cte.required' => 'Informe o número do CT-e.',
            'numeros_cte.min' => 'Informe o número do CT-e.',
        ]);

        $motorista = $this->motorista((int) $dados['motorista_id']);
        if (! $motorista) {
            return response()->json(['message' => 'Selecione um motorista.'], 422);
        }

        $numeros = collect($dados['numeros_cte'])
            ->map(fn ($numero) => trim((string) $numero))
            ->filter()
            ->unique()
            ->values();
        if ($numeros->isEmpty()) {
            return response()->json(['message' => 'Informe o número do CT-e.'], 422);
        }

        $itens = DB::transaction(function () use ($dados, $motorista, $numeros) {
            $grupo = (string) Str::uuid();
            $numeroManifesto = ((int) SiteManifesto::query()->lockForUpdate()->max('numero')) + 1;

            return $numeros->map(function (string $numero) use ($dados, $motorista, $grupo, $numeroManifesto) {
                return SiteManifesto::query()->create([
                    'grupo' => $grupo,
                    'numero' => $numeroManifesto,
                    'data_manifesto' => $dados['data_manifesto'],
                    'motorista_id' => $motorista->id,
                    'motorista_nome' => $motorista->nome_completo,
                    'veiculo' => trim((string) ($motorista->veiculo ?? '')),
                    'transportadora' => $dados['transportadora'],
                    'numero_cte' => $numero,
                    'status' => 'pendente',
                ]);
            })->all();
        });

        return response()->json([
            'message' => count($itens) === 1 ? 'Manifesto adicionado.' : 'Manifestos adicionados.',
            'manifestos' => array_map(fn (SiteManifesto $item) => $this->serializar($item), $itens),
        ]);
    }

    public function criarMotorista(Request $request): JsonResponse
    {
        if (! Schema::hasTable('transportadora_rh')) {
            return response()->json(['message' => 'O cadastro de motoristas ainda não está disponível.'], 422);
        }

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:160'],
        ], [
            'nome.required' => 'Informe o nome do motorista.',
        ]);
        $nome = trim($dados['nome']);
        $existente = TransportadoraRh::query()
            ->where('funcao', 'motorista')
            ->whereRaw('LOWER(nome_completo) = ?', [mb_strtolower($nome)])
            ->first();
        if ($existente) {
            return response()->json([
                'message' => 'Este motorista já existe e será selecionado.',
                'motorista' => $this->dadosMotorista($existente),
            ]);
        }

        $item = TransportadoraRh::query()->create([
            'nome_completo' => $nome,
            'funcao' => 'motorista',
            'tipo_pessoa' => 'pf',
        ]);

        return response()->json([
            'message' => 'Motorista adicionado.',
            'motorista' => $this->dadosMotorista($item),
        ]);
    }

    public function concluir(Request $request, int $id): JsonResponse
    {
        $dados = $request->validate([
            'data_conclusao' => ['required', 'date'],
        ], [
            'data_conclusao.required' => 'Informe a data e o horário da conclusão.',
            'data_conclusao.date' => 'Informe uma data e um horário válidos.',
        ]);

        $item = SiteManifesto::query()->where('status', 'pendente')->find($id);
        if (! $item) {
            return response()->json(['message' => 'Manifesto pendente não encontrado.'], 422);
        }

        $item->status = 'concluido';
        $item->data_conclusao = $dados['data_conclusao'];
        $item->save();

        return response()->json([
            'message' => 'Manifesto concluído.',
            'manifesto' => $this->serializar($item),
            'manifestos' => [$this->serializar($item)],
        ]);
    }

    public function concluirVarios(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'data_conclusao' => ['required', 'date'],
            'ids' => ['required', 'array', 'min:1', 'max:50'],
            'ids.*' => ['integer'],
        ], [
            'data_conclusao.required' => 'Informe a data e o horário da conclusão.',
            'data_conclusao.date' => 'Informe uma data e um horário válidos.',
            'ids.required' => 'Selecione ao menos um CT-e.',
            'ids.min' => 'Selecione ao menos um CT-e.',
        ]);

        $itens = SiteManifesto::query()
            ->where('status', 'pendente')
            ->whereIn('id', $dados['ids'])
            ->orderBy('id')
            ->get();
        if ($itens->isEmpty()) {
            return response()->json(['message' => 'Manifesto pendente não encontrado.'], 422);
        }

        DB::transaction(function () use ($itens, $dados) {
            foreach ($itens as $item) {
                $item->status = 'concluido';
                $item->data_conclusao = $dados['data_conclusao'];
                $item->save();
            }
        });

        return response()->json([
            'message' => $itens->count() === 1 ? 'Manifesto concluído.' : 'Manifestos concluídos.',
            'manifestos' => $itens->map(fn (SiteManifesto $item) => $this->serializar($item))->all(),
        ]);
    }

    public function editar(Request $request, int $id): JsonResponse
    {
        $item = SiteManifesto::query()->find($id);
        if (! $item) {
            return response()->json(['message' => 'Manifesto não encontrado.'], 422);
        }

        $dados = $request->validate([
            'status' => ['required', 'in:pendente,concluido'],
            'descricao' => ['nullable', 'string', 'max:2000'],
            'foto_1' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'foto_2' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'foto_3' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'avaria_1' => ['nullable', 'boolean'],
            'avaria_2' => ['nullable', 'boolean'],
            'avaria_3' => ['nullable', 'boolean'],
            'remover_1' => ['nullable', 'boolean'],
            'remover_2' => ['nullable', 'boolean'],
            'remover_3' => ['nullable', 'boolean'],
        ], [
            'status.required' => 'Selecione o status.',
            'status.in' => 'Selecione um status válido.',
            'descricao.max' => 'A descrição deve ter no máximo 2000 caracteres.',
            'foto_1.mimes' => 'A foto 1 deve ser JPG, PNG, WEBP ou GIF.',
            'foto_2.mimes' => 'A foto 2 deve ser JPG, PNG, WEBP ou GIF.',
            'foto_3.mimes' => 'A foto 3 deve ser JPG, PNG, WEBP ou GIF.',
            'foto_1.max' => 'Cada foto deve ter no máximo 5 MB.',
            'foto_2.max' => 'Cada foto deve ter no máximo 5 MB.',
            'foto_3.max' => 'Cada foto deve ter no máximo 5 MB.',
        ]);

        $item->descricao = trim((string) ($dados['descricao'] ?? '')) ?: null;
        $item->status = $dados['status'];
        if ($item->status === 'concluido') {
            if (! $item->data_conclusao) {
                $item->data_conclusao = now();
            }
        } else {
            $item->data_conclusao = null;
        }

        for ($slot = 1; $slot <= 3; $slot++) {
            $coluna = 'foto_' . $slot;
            $avaria = 'avaria_' . $slot;
            if ($request->boolean('remover_' . $slot)) {
                $this->apagarFoto($item->{$coluna});
                $item->{$coluna} = null;
            }
            if ($request->hasFile('foto_' . $slot)) {
                $this->apagarFoto($item->{$coluna});
                $item->{$coluna} = $this->guardarFoto($item, $slot, $request->file('foto_' . $slot));
            }
            $item->{$avaria} = $item->{$coluna} ? $request->boolean('avaria_' . $slot) : false;
        }

        $item->save();

        return response()->json([
            'message' => 'Manifesto atualizado.',
            'manifesto' => $this->serializar($item),
        ]);
    }

    public function foto(int $id, int $slot): StreamedResponse
    {
        $item = SiteManifesto::query()->find($id);
        $caminho = $item ? trim((string) ($item->{'foto_' . $slot} ?? '')) : '';
        if ($caminho === '' || ! Storage::disk('local')->exists($caminho)) {
            abort(404);
        }

        return Storage::disk('local')->response($caminho);
    }

    public function excluir(Request $request, int $numero): JsonResponse
    {
        if ($resposta = $this->recusarExclusao($request)) {
            return $resposta;
        }
        if ($numero < 1) {
            return response()->json(['message' => 'Manifesto não encontrado.'], 422);
        }

        $itens = SiteManifesto::query()->where('numero', $numero)->get();
        if ($itens->isEmpty()) {
            return response()->json(['message' => 'Manifesto não encontrado.'], 422);
        }

        $ids = $itens->pluck('id');
        foreach ($itens as $item) {
            $this->apagarArquivos($item);
        }
        SiteManifesto::query()->whereIn('id', $ids)->delete();

        return response()->json([
            'message' => 'Manifesto excluído.',
            'ids' => $ids->map(fn ($id) => (int) $id)->values()->all(),
        ]);
    }

    public function excluirCte(Request $request, int $id): JsonResponse
    {
        if ($resposta = $this->recusarExclusao($request)) {
            return $resposta;
        }

        $item = SiteManifesto::query()->find($id);
        if (! $item) {
            return response()->json(['message' => 'CT-e não encontrado.'], 422);
        }

        $this->apagarArquivos($item);
        $item->delete();

        return response()->json([
            'message' => 'CT-e excluído.',
            'ids' => [(int) $id],
        ]);
    }

    private function recusarExclusao(Request $request): ?JsonResponse
    {
        $editor = $request->attributes->get('cotacao_editor');
        if (! $this->podeExcluirManifesto($editor)) {
            return response()->json(['message' => 'Seu perfil não pode excluir manifestos.'], 403);
        }

        return null;
    }

    private function podeExcluirManifesto(mixed $editor): bool
    {
        if (! is_object($editor)) {
            return false;
        }

        $slug = mb_strtolower(trim((string) ($editor->perfil ?? '')));
        $nome = $slug;
        if ($slug !== '' && Schema::hasTable('telecom_perfis')) {
            $perfil = TelecomPerfil::query()->where('perfil', $editor->perfil)->first();
            if ($perfil) {
                $nome = mb_strtolower(trim((string) ($perfil->nome ?: $slug)));
            }
        }

        $aceitos = ['master', 'conferente', 'financeiro', 'administrador', 'admin'];

        return in_array($slug, $aceitos, true) || in_array($nome, $aceitos, true);
    }

    private function apagarArquivos(SiteManifesto $item): void
    {
        for ($slot = 1; $slot <= 3; $slot++) {
            $this->apagarFoto($item->{'foto_' . $slot} ?? null);
        }
    }

    private function apagarFoto(mixed $caminho): void
    {
        $caminho = trim((string) $caminho);
        if ($caminho !== '' && Storage::disk('local')->exists($caminho)) {
            Storage::disk('local')->delete($caminho);
        }
    }

    private function guardarFoto(SiteManifesto $item, int $slot, mixed $arquivo): string
    {
        $extensao = strtolower((string) $arquivo->getClientOriginalExtension());
        if (! in_array($extensao, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            $extensao = 'jpg';
        }

        return $arquivo->storeAs('manifestos/' . $item->id, $slot . '.' . $extensao, 'local');
    }

    private function motoristas(): array
    {
        if (! Schema::hasTable('transportadora_rh')) {
            return [];
        }

        return TransportadoraRh::query()
            ->where('funcao', 'motorista')
            ->orderBy('nome_completo')
            ->get(['id', 'nome_completo', 'veiculo'])
            ->map(fn (TransportadoraRh $item) => $this->dadosMotorista($item))
            ->values()
            ->all();
    }

    private function motorista(int $id): ?TransportadoraRh
    {
        if (! Schema::hasTable('transportadora_rh')) {
            return null;
        }

        return TransportadoraRh::query()
            ->where('funcao', 'motorista')
            ->find($id);
    }

    private function lista(string $status): array
    {
        if (! Schema::hasTable('site_manifestos')) {
            return [];
        }

        return SiteManifesto::query()
            ->where('status', $status)
            ->orderBy('data_manifesto')
            ->orderBy('motorista_nome')
            ->orderBy('id')
            ->get()
            ->map(fn (SiteManifesto $item) => $this->serializar($item))
            ->all();
    }

    private function dadosMotorista(TransportadoraRh $item): array
    {
        return [
            'id' => (int) $item->id,
            'nome' => (string) $item->nome_completo,
        ];
    }

    private function serializar(SiteManifesto $item): array
    {
        return [
            'id' => (int) $item->id,
            'grupo' => (string) ($item->grupo ?? ''),
            'numero' => (int) $item->numero,
            'ordem' => optional($item->data_manifesto)->format('Y-m-d H:i:s') ?? '',
            'data' => optional($item->data_manifesto)->format('d/m/Y H:i') ?? '',
            'ordem_conclusao' => optional($item->data_conclusao)->format('Y-m-d H:i:s') ?? '',
            'data_conclusao' => optional($item->data_conclusao)->format('d/m/Y H:i') ?? '',
            'motorista' => (string) $item->motorista_nome,
            'veiculo' => (string) $item->veiculo,
            'transportadora' => (string) $item->transportadora,
            'numero_cte' => (string) $item->numero_cte,
            'descricao' => (string) ($item->descricao ?? ''),
            'status' => (string) $item->status,
            'avaria' => (bool) ($item->avaria_1 || $item->avaria_2 || $item->avaria_3),
            'fotos' => $this->fotosDoItem($item),
        ];
    }

    private function fotosDoItem(SiteManifesto $item): array
    {
        $fotos = [];
        for ($slot = 1; $slot <= 3; $slot++) {
            $caminho = trim((string) ($item->{'foto_' . $slot} ?? ''));
            $fotos[] = [
                'url' => $caminho !== '' ? route('site.manifesto.foto', ['id' => $item->id, 'slot' => $slot]) : '',
                'avaria' => (bool) ($item->{'avaria_' . $slot} ?? false),
            ];
        }

        return $fotos;
    }
}
