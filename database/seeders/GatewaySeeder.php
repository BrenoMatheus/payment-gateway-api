<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Gateway;

class GatewaySeeder extends Seeder
{
    public function run(): void
    {
        Gateway::create([
            'name' => 'Gateway 1',
            'token' => 'FEC9BB078BF338F464F96B48089EB498',
            'url' => 'http://localhost:3001/transactions',
            'is_active' => true,
            'priority' => 1,
        ]);

        Gateway::create([
            'name' => 'Gateway 2',
            'url' => 'http://localhost:3002/transacoes',
            'is_active' => true,
            'priority' => 2,
        ]);
    }
}
