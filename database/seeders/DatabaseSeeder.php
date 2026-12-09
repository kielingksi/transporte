<?php

namespace Database\Seeders;

use App\Enums\Perfil;
use App\Models\Empresa;
use App\Models\User;
use App\Models\Veiculo;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $alfa = Empresa::query()->create([
            'nome' => 'Alfa Transportes',
            'documento' => '12.345.678/0001-90',
            'endereco' => 'Rua Nilo Milano, 122, Alegrete/RS',
        ]);

        $beta = Empresa::query()->create([
            'nome' => 'Beta Log',
            'documento' => '98.765.432/0001-10',
        ]);

        User::query()->create([
            'name' => 'Administração da plataforma',
            'email' => 'plataforma@logistica.test',
            'password' => 'senha123',
            'perfil' => Perfil::Plataforma,
        ]);

        User::query()->create([
            'name' => 'Ana Alfa',
            'email' => 'ana@alfa.test',
            'password' => 'senha123',
            'perfil' => Perfil::Administrador,
            'empresa_id' => $alfa->id,
        ]);

        User::query()->create([
            'name' => 'João Operação',
            'email' => 'joao@alfa.test',
            'password' => 'senha123',
            'perfil' => Perfil::Operacional,
            'empresa_id' => $alfa->id,
        ]);

        User::query()->create([
            'name' => 'Carlos Motorista',
            'email' => 'carlos@alfa.test',
            'password' => 'senha123',
            'perfil' => Perfil::Motorista,
            'empresa_id' => $alfa->id,
            'cnh_validade' => '2027-06-30',
        ]);

        User::query()->create([
            'name' => 'Bia Beta',
            'email' => 'bia@beta.test',
            'password' => 'senha123',
            'perfil' => Perfil::Administrador,
            'empresa_id' => $beta->id,
        ]);

        Veiculo::query()->create([
            'empresa_id' => $alfa->id,
            'tipo' => 'fiorino',
            'placa' => 'ABC1D23',
            'vinculo' => 'proprietario',
        ]);

        Veiculo::query()->create([
            'empresa_id' => $beta->id,
            'tipo' => 'caminhao',
            'placa' => 'XYZ9A87',
            'vinculo' => 'terceirizado',
        ]);
    }
}
