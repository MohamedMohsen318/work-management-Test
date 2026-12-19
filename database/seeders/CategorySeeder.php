<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->names() as $name => $english) {
            $category = Category::updateOrCreate(['name' => $name]);

            $category->setTranslation('en', ['name' => $english]);
        }
    }

    /**
     * The Arabic name the app writes, and the English wording beside it.
     *
     * @return array<string, string>
     */
    private function names(): array
    {
        return [
            'دعم فني' => 'Technical support',
            'تطوير' => 'Development',
            'صيانة' => 'Maintenance',
            'استشارة' => 'Consulting',
        ];
    }
}
