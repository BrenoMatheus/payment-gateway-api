<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Define a senha comum para todos os usuários de teste
        $password = Hash::make('123456');

        // 1. Usuário ADMIN - Faz tudo
        User::updateOrCreate(
            ['email' => 'admin@sistema.com'],
            [
                //'name'     => 'Ana Admin',
                'password' => $password,
                'role'     => 'ADMIN',
            ]
        );

        // 2. Usuário MANAGER - Gerencia produtos e usuários
        User::updateOrCreate(
            ['email' => 'manager@sistema.com'],
            [
                //'name'     => 'Bruno Manager',
                'password' => $password,
                'role'     => 'MANAGER',
            ]
        );

        // 3. Usuário FINANCE - Gerencia produtos e realiza reembolso
        User::updateOrCreate(
            ['email' => 'finance@sistema.com'],
            [
                //'name'     => 'Carlos Financeiro',
                'password' => $password,
                'role'     => 'FINANCE',
            ]
        );

        // 4. Usuário USER - Permissões básicas
        User::updateOrCreate(
            ['email' => 'user@sistema.com'],
            [
                //'name'     => 'Debora Usuario',
                'password' => $password,
                'role'     => 'USER',
            ]
        );

        $this->command->info('Quatro usuários de teste (ADMIN, MANAGER, FINANCE, USER) foram criados/atualizados com a senha "123456".');
    }
}
