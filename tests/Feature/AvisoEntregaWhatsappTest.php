<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Empresa;
use App\Models\Protocolo;
use App\Models\Rota;
use App\Models\User;
use App\Servicos\EntregaServico;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AvisoEntregaWhatsappTest extends TestCase
{
    use RefreshDatabase;

    public function test_entrega_confirmada_avisa_o_administrador_no_whatsapp(): void
    {
        [$motorista, $protocolo] = $this->cenario('51999990000');

        config([
            'services.whatsapp.token' => 'token-teste',
            'services.whatsapp.phone_number_id' => '123456',
            'services.whatsapp.versao' => 'v21.0',
        ]);

        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1']]], 200),
        ]);

        $this->actingAs($motorista);
        app(EntregaServico::class)->confirmar($protocolo, $motorista, 'nenhuma', 'Maria', '');

        Http::assertSent(function ($pedido) use ($protocolo) {
            return $pedido->url() === 'https://graph.facebook.com/v21.0/123456/messages'
                && $pedido['to'] === '5551999990000'
                && str_contains($pedido['text']['body'], 'Entrega confirmada')
                && str_contains($pedido['text']['body'], $protocolo->codigo)
                && str_contains($pedido['text']['body'], 'Recebido por: Maria');
        });
    }

    public function test_ocorrencia_sem_entrega_nao_avisa(): void
    {
        [$motorista, $protocolo] = $this->cenario('51999990000');

        config([
            'services.whatsapp.token' => 'token-teste',
            'services.whatsapp.phone_number_id' => '123456',
        ]);
        Http::fake();

        $this->actingAs($motorista);
        app(EntregaServico::class)->confirmar($protocolo, $motorista, 'ausente', '', '');

        Http::assertNothingSent();
        $this->assertSame('nao_entregue', $protocolo->fresh()->status);
    }

    public function test_falha_do_whatsapp_nao_desfaz_a_entrega(): void
    {
        [$motorista, $protocolo] = $this->cenario('51988887777');

        config([
            'services.whatsapp.token' => 'token-teste',
            'services.whatsapp.phone_number_id' => '123456',
        ]);
        Http::fake([
            'graph.facebook.com/*' => Http::response(['error' => ['message' => 'falha']], 500),
        ]);

        $this->actingAs($motorista);
        $gravado = app(EntregaServico::class)->confirmar($protocolo, $motorista, 'nenhuma', 'João', '');

        $this->assertSame('entregue', $gravado->status);
    }

    /**
     * @return array{0: User, 1: Protocolo}
     */
    private function cenario(string $telefoneAdministrador): array
    {
        $empresa = Empresa::query()->create([
            'nome' => 'Alfa',
            'endereco' => 'Rua Nilo Milano, 122, Alegrete/RS',
        ]);

        $motorista = User::query()->create([
            'name' => 'Carlos Souza',
            'email' => 'carlos-'.$telefoneAdministrador.'@alfa.test',
            'password' => 'senha123',
            'empresa_id' => $empresa->id,
            'perfil' => Perfil::Motorista,
            'cnh_validade' => '2027-06-30',
        ]);

        User::query()->create([
            'name' => 'Ana Alfa',
            'email' => 'ana-'.$telefoneAdministrador.'@alfa.test',
            'password' => 'senha123',
            'empresa_id' => $empresa->id,
            'perfil' => Perfil::Administrador,
            'telefone' => $telefoneAdministrador,
        ]);

        $this->actingAs($motorista);

        $rota = Rota::query()->create([
            'empresa_id' => $empresa->id,
            'nome' => 'Depósito',
            'motorista_id' => $motorista->id,
        ]);

        $protocolo = Protocolo::query()->create([
            'empresa_id' => $empresa->id,
            'rota_id' => $rota->id,
            'codigo' => 'PE-TESTE-'.$telefoneAdministrador,
            'ordem' => 1,
            'cliente' => 'Loja Norte',
            'endereco' => 'Rua dos Andradas, 10',
        ]);

        return [$motorista, $protocolo];
    }
}
