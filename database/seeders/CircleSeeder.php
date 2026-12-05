<?php

namespace Database\Seeders;

use App\Models\Circle;
use Illuminate\Database\Seeder;

/**
 * The 15 Magic Circles from the Simple Report §4. Safe to run repeatedly.
 */
class CircleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('magicor.circle_amounts') as $index => $amount) {
            $level = $index + 1;

            Circle::updateOrCreate(
                ['level' => $level],
                ['name' => "Circle {$level}", 'amount' => $amount],
            );
        }

        $this->command?->info('Circles ready: '.Circle::count().' (total '.number_format(Circle::sum('amount')).' demo USDT).');
    }
}
