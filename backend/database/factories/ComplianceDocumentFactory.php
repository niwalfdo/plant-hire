<?php

namespace Database\Factories;

use App\Enums\ComplianceDocumentStatus;
use App\Enums\ComplianceDocumentType;
use App\Models\ComplianceDocument;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ComplianceDocument>
 */
class ComplianceDocumentFactory extends Factory
{
    protected $model = ComplianceDocument::class;

    public function definition(): array
    {
        $issued = fake()->dateTimeBetween('-2 years', '-1 month');

        return [
            'documentable_type' => Equipment::class,
            'documentable_id' => Equipment::factory(),
            'type' => fake()->randomElement(ComplianceDocumentType::cases()),
            'title' => fake()->sentence(3),
            'disk' => 'local',
            'path' => 'compliance/'.fake()->uuid().'.pdf',
            'original_filename' => 'document.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => fake()->numberBetween(10_000, 2_000_000),
            'issued_on' => $issued,
            'expires_on' => (clone $issued)->modify('+1 year'),
            'status' => ComplianceDocumentStatus::Valid,
            'uploaded_by' => User::factory(),
            'notes' => null,
        ];
    }
}
