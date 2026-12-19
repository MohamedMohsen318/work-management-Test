<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->names() as $name) {
            Category::updateOrCreate(['name' => $name]);
        }
    }

    /**
     * @return array<int, string>
     */
    private function names(): array
    {
        return [
            'دعم فني',
            'تطوير',
            'صيانة',
            'استشارة',
        ];
    }
}
