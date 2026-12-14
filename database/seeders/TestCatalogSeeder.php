<?php

namespace Database\Seeders;

use App\Models\Test;
use App\Models\TestCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TestCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Haematology' => [
                ['CBC', 'Complete Blood Count', 500, 'EDTA whole blood. Includes Hb, WBC, platelets and indices.'],
                ['ESR', 'Erythrocyte Sedimentation Rate', 250, 'Westergren method.'],
                ['PT-INR', 'Prothrombin Time / INR', 650, 'Citrate sample.'],
            ],
            'Biochemistry' => [
                ['BSF', 'Blood Sugar (Fasting)', 150, '8-12 hours fasting required.'],
                ['BSR', 'Blood Sugar (Random)', 120, 'Random venous sample.'],
                ['HBA1C', 'HbA1c', 650, 'Glycated haemoglobin, 3-month average.'],
                ['LFT', 'Liver Function Test', 700, 'Bilirubin, SGPT, SGOT, ALP, protein.'],
                ['RFT', 'Renal Function Test', 650, 'Urea, creatinine, electrolytes.'],
                ['LIPID', 'Lipid Profile', 800, 'Total cholesterol, HDL, LDL, triglycerides.'],
                ['TSH', 'Thyroid Stimulating Hormone', 450, 'Serum TSH.'],
            ],
            'Pathology' => [
                ['URINE', 'Urine Routine & Microscopy', 200, 'Midstream urine sample.'],
                ['STOOL', 'Stool Routine & Microscopy', 220, 'Fresh stool sample.'],
            ],
            'Microbiology' => [
                ['CULT', 'Urine Culture & Sensitivity', 950, 'Clean-catch midstream urine.'],
                ['WIDAL', 'Widal Test', 300, 'Serum agglutination test.'],
            ],
            'Serology' => [
                ['HIV', 'HIV I & II Screening', 500, 'Rapid immunochromatography.'],
                ['HBSAG', 'HBsAg Screening', 450, 'Hepatitis B surface antigen.'],
                ['HCV', 'Anti-HCV Screening', 550, 'Hepatitis C antibody.'],
            ],
            'Hormones' => [
                ['FT3', 'Free T3', 500, 'Serum free triiodothyronine.'],
                ['FT4', 'Free T4', 500, 'Serum free thyroxine.'],
                ['PRL', 'Prolactin', 700, 'Serum prolactin.'],
            ],
        ];

        $categoryOrder = 0;
        $testOrder = 0;

        foreach ($catalog as $categoryName => $tests) {
            $category = TestCategory::query()->firstOrCreate(
                ['slug' => Str::slug($categoryName)],
                ['name' => $categoryName, 'active' => true, 'sort_order' => $categoryOrder++]
            );

            foreach ($tests as [$code, $name, $price, $description]) {
                Test::query()->updateOrCreate(
                    ['code' => $code],
                    [
                        'test_category_id' => $category->id,
                        'name' => $name,
                        'price' => $price,
                        'description' => $description,
                        'active' => true,
                        'sort_order' => $testOrder++,
                    ]
                );
            }
        }
    }
}
