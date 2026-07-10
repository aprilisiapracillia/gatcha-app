<?php

namespace Database\Seeders;

use App\Models\GachaEvent;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@gacha.test'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password'),
                'coins' => 500,
                'role' => 'admin',
            ]
        );

        $demoUser = User::firstOrCreate(
            ['email' => 'user@gacha.test'],
            [
                'name' => 'Demo User',
                'password' => Hash::make('password'),
                'coins' => 500,
                'role' => 'user',
            ]
        );

        $event = GachaEvent::firstOrCreate(
            ['name' => 'Event Musim Panas'],
            [
                'description' => 'Event gacha contoh sesuai spesifikasi: Legendaris 1%, Langka 19%, Biasa 80%.',
                'cost_per_pull' => 10,
                'is_active' => true,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonth(),
            ]
        );

        if ($event->items()->count() === 0) {
            $event->items()->createMany([
                [
                    'name' => 'Pedang Naga Legendaris',
                    'rarity' => 'legendary',
                    'image_url' => null,
                    'drop_rate' => 1.00,
                ],
                [
                    'name' => 'Perisai Langka',
                    'rarity' => 'rare',
                    'image_url' => null,
                    'drop_rate' => 19.00,
                ],
                [
                    'name' => 'Ramuan Biasa',
                    'rarity' => 'common',
                    'image_url' => null,
                    'drop_rate' => 80.00,
                ],
            ]);
        }

        $this->command?->info('Seed selesai. Login admin: admin@gacha.test / password');
        $this->command?->info('Login user: user@gacha.test / password');
    }
}
