<?php

namespace Tests\Feature;

use App\Enums\ComponentGroup;
use App\Models\BloodType;
use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BloodTypeCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(BloodTypeSeeder::class);
    }

    /**
     * SPEC §4: which recipients each donor type can give red cells to.
     *
     * @return array<string, array{string, list<string>}>
     */
    public static function redCellRules(): array
    {
        return [
            'O-' => ['O-', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']],
            'O+' => ['O+', ['A+', 'B+', 'AB+', 'O+']],
            'A-' => ['A-', ['A+', 'A-', 'AB+', 'AB-']],
            'A+' => ['A+', ['A+', 'AB+']],
            'B-' => ['B-', ['B+', 'B-', 'AB+', 'AB-']],
            'B+' => ['B+', ['B+', 'AB+']],
            'AB-' => ['AB-', ['AB+', 'AB-']],
            'AB+' => ['AB+', ['AB+']],
        ];
    }

    /**
     * SPEC §4: plasma rules, Rh ignored.
     *
     * @return array<string, array{string, list<string>}>
     */
    public static function plasmaRules(): array
    {
        return [
            'AB+' => ['AB+', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']],
            'A-' => ['A-', ['A+', 'A-', 'O+', 'O-']],
            'B+' => ['B+', ['B+', 'B-', 'O+', 'O-']],
            'O-' => ['O-', ['O+', 'O-']],
        ];
    }

    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('redCellRules')]
    public function test_red_cell_compatibility(string $donor, array $expected): void
    {
        $this->assertEqualsCanonicalizing($expected, $this->recipientsOf($donor, ComponentGroup::RedCells));
    }

    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('plasmaRules')]
    public function test_plasma_compatibility(string $donor, array $expected): void
    {
        $this->assertEqualsCanonicalizing($expected, $this->recipientsOf($donor, ComponentGroup::Plasma));
    }

    public function test_compatible_donor_types_for_a_recipient(): void
    {
        $abNegative = BloodType::where('code', 'AB-')->firstOrFail();

        $codes = BloodType::whereIn('id', $abNegative->compatibleDonorTypeIds(ComponentGroup::RedCells))->pluck('code')->all();

        $this->assertEqualsCanonicalizing(['A-', 'B-', 'AB-', 'O-'], $codes);
    }

    public function test_seeder_can_run_twice(): void
    {
        $this->seed(BloodTypeSeeder::class);

        $this->assertSame(8, BloodType::count());
        $this->assertSame(63, BloodType::query()->withCount('canDonateTo')->get()->sum('can_donate_to_count'));
    }

    /**
     * @return list<string>
     */
    private function recipientsOf(string $donorCode, ComponentGroup $group): array
    {
        return BloodType::where('code', $donorCode)->firstOrFail()
            ->canDonateTo()
            ->wherePivot('component_group', $group->value)
            ->pluck('code')
            ->all();
    }
}
