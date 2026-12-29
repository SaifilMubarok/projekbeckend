<?php

namespace Database\Seeders;

use App\Models\OfficeSpace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OfficeRatingSeeder extends Seeder
{
    // Run explicitly on sample data. Each run replaces existing ratings.
    public function run(): void
    {
        $total = DB::transaction(function (): int {
            $cities = OfficeSpace::query()->get(['id', 'city_id'])->groupBy('city_id')->shuffle();
            $position = 0;

            // Keep the cycle across cities so smaller groups also share all three outcomes.
            foreach ($cities as $offices) {
                foreach ($offices->shuffle() as $office) {
                    $rating = match ($position % 3) {
                        0 => random_int(40, 50) / 10,
                        1 => random_int(10, 29) / 10,
                        2 => null,
                    };

                    OfficeSpace::whereKey($office->id)->toBase()->update(['rating' => $rating]);
                    $position++;
                }
            }

            return $position;
        });

        $this->command?->info("Rating contoh diacak untuk {$total} kantor.");
    }
}
