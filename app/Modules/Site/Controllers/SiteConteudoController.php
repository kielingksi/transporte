<?php

namespace App\Modules\Site\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Site\Models\SiteConteudo;
use App\Modules\Site\Services\ConteudoSite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SiteConteudoController extends Controller
{
    public function painel(Request $request): View
    {
        $aba = (string) $request->query('aba', 'home');
        if (!array_key_exists($aba, ConteudoSite::secoes())) {
            $aba = 'home';
        }

        return view('site.adm', [
            'secoes' => ConteudoSite::secoes(),
            'aba' => $aba,
        ]);
    }

    public function salvar(Request $request): RedirectResponse
    {
        $secaoId = (string) $request->input('secao');
        $secoes = ConteudoSite::secoes();
        if (!isset($secoes[$secaoId])) {
            abort(404);
        }

        $campos = $request->input('campos', []);
        $campos = is_array($campos) ? $campos : [];
        $imagens = $request->file('imagens', []);
        $imagens = is_array($imagens) ? $imagens : [];
        $remover = $request->input('remover', []);
        $remover = is_array($remover) ? $remover : [];
        $chavesImagem = [];
        foreach ($secoes[$secaoId]['campos'] as $campo) {
            if ($campo['tipo'] === 'imagem') {
                $chavesImagem[] = $campo['chave'];
            }
        }
        foreach ($imagens as $chave => $arquivo) {
            if (!$arquivo instanceof UploadedFile || $arquivo->getError() === UPLOAD_ERR_NO_FILE || !in_array($chave, $chavesImagem, true)) {
                continue;
            }
            validator(
                ['arquivo' => $arquivo],
                ['arquivo' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120']]
            )->validate();
        }

        foreach ($secoes[$secaoId]['campos'] as $campo) {
            $chave = $campo['chave'];
            if ($campo['tipo'] === 'imagem') {
                $arquivo = $imagens[$chave] ?? null;
                $temArquivo = $arquivo instanceof UploadedFile && $arquivo->getError() !== UPLOAD_ERR_NO_FILE;
                if (!$temArquivo && !empty($remover[$chave])) {
                    $anterior = SiteConteudo::query()->find($chave);
                    if ($anterior && str_starts_with((string) $anterior->valor, 'img/site/')) {
                        $velho = public_path((string) $anterior->valor);
                        if (is_file($velho)) {
                            unlink($velho);
                        }
                    }
                    SiteConteudo::query()->where('chave', $chave)->delete();
                    continue;
                }
                if (!$temArquivo) {
                    continue;
                }
                $extensao = strtolower($arquivo->getClientOriginalExtension() ?: 'jpg');
                $nome = Str::slug(str_replace('.', '-', $chave)).'-'.time().'.'.$extensao;
                $diretorio = public_path('img/site');
                if (!is_dir($diretorio)) {
                    mkdir($diretorio, 0755, true);
                }
                $anterior = SiteConteudo::query()->find($chave);
                $arquivo->move($diretorio, $nome);
                if ($anterior && str_starts_with((string) $anterior->valor, 'img/site/')) {
                    $velho = public_path((string) $anterior->valor);
                    if (is_file($velho)) {
                        unlink($velho);
                    }
                }
                SiteConteudo::query()->updateOrCreate(
                    ['chave' => $chave],
                    ['valor' => 'img/site/'.$nome]
                );
                continue;
            }

            $valor = $campos[$chave] ?? '';
            if ($campo['tipo'] === 'veiculos') {
                $lista = is_array($valor) ? $valor : explode(',', (string) $valor);
                $valor = implode(',', ConteudoSite::veiculos(implode(',', array_map('strval', $lista))));
            } else {
                $valor = is_string($valor) ? trim(strip_tags($valor)) : '';
            }
            if (mb_strlen($valor) > 4000) {
                $valor = mb_substr($valor, 0, 4000);
            }
            SiteConteudo::query()->updateOrCreate(
                ['chave' => $chave],
                ['valor' => $valor]
            );
        }

        return redirect()
            ->route('site.adm', ['aba' => $secaoId])
            ->with('ok', 'Alterações da seção salvas. O site público já usa este conteúdo.');
    }
}
