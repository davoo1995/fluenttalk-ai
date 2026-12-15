<?php

namespace Database\Seeders;

use App\Models\Topic;
use Illuminate\Database\Seeder;

class TopicSeeder extends Seeder
{
    /** Los 12 temas precargados de Topic.presets en el Flutter original. */
    public function run(): void
    {
        $topics = [
            ['category' => 'Negocios', 'name' => 'Reuniones'],
            ['category' => 'Negocios', 'name' => 'Ventas'],
            ['category' => 'Negocios', 'name' => 'Tecnología'],
            ['category' => 'Negocios', 'name' => 'Presentaciones'],
            ['category' => 'Viajes', 'name' => 'Aeropuerto'],
            ['category' => 'Viajes', 'name' => 'Hotel'],
            ['category' => 'Viajes', 'name' => 'Restaurante'],
            ['category' => 'Viajes', 'name' => 'Turismo'],
            ['category' => 'Vida diaria', 'name' => 'Familia'],
            ['category' => 'Vida diaria', 'name' => 'Deportes'],
            ['category' => 'Vida diaria', 'name' => 'Música'],
            ['category' => 'Vida diaria', 'name' => 'Películas'],
        ];

        foreach ($topics as $topic) {
            Topic::firstOrCreate($topic);
        }
    }
}
