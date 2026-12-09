<?php

namespace Database\Seeders;

use App\Shared\Models\Colaborador;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ColaboradorSeeder extends Seeder
{
    public function run(): void
    {
        Colaborador::create([
            'nome_colaborador' => 'Administrador',
            'cpf' => '11144477735',
            'email_contato' => 'admin@gestaoempresa.com',
            'login' => 'admin',
            'senha' => Hash::make('123456'),
            'perfil' => 'master',
            'status' => true,
        ]);

        Colaborador::create([
            'nome_colaborador' => 'Usuário Teste',
            'cpf' => '33366699937',
            'email_contato' => 'usuario@gestaoempresa.com',
            'login' => 'usuario',
            'senha' => Hash::make('123456'),
            'perfil' => 'user',
            'status' => true,
        ]);

        Colaborador::create([
            'nome_colaborador' => 'Helder',
            'cpf' => '625.960.040-20',
            'login' => 'helder',
            'senha' => Hash::make('123456'),
            'perfil' => 'master',
            'status' => true,
        ]);
    }
}
