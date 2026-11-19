<?php

namespace Database\Seeders;

use App\Models\AgriculturalInput;
use App\Models\CroppingCycle;
use App\Models\CultivationActivity;
use App\Models\Farm;
use App\Models\Farmer;
use App\Models\FarmPlot;
use App\Models\HarvestRecord;
use App\Models\ProductionExpense;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Explicitly fictional demonstration dataset for CaneTrack MVP.
 * All farmer names, farms, plots, costs, and harvest figures are simulated
 * for local testing and academic evaluation in Negros Occidental, Philippines.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            // 1. Demo User Accounts (Fictional — shared demo password: P@ssw0rd)
            $demoPassword = Hash::make('P@ssw0rd');

            $admin = User::query()->create([
                'name' => 'Elena Villanueva (Demo Admin)',
                'email' => 'admin@canetrack.local',
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
                'phone' => '09171000001',
                'email_verified_at' => now(),
                'password' => $demoPassword,
            ]);

            $maria = User::query()->create([
                'name' => 'Maria Clara Dizon (Demo Recordkeeper)',
                'email' => 'maria.recordkeeper@canetrack.local',
                'role' => User::ROLE_RECORDKEEPER,
                'is_active' => true,
                'phone' => '09171000002',
                'email_verified_at' => now(),
                'password' => $demoPassword,
            ]);

            $jose = User::query()->create([
                'name' => 'Jose Ramon Alcaraz (Demo Recordkeeper)',
                'email' => 'jose.recordkeeper@canetrack.local',
                'role' => User::ROLE_RECORDKEEPER,
                'is_active' => true,
                'phone' => '09171000003',
                'email_verified_at' => now(),
                'password' => $demoPassword,
            ]);

            User::query()->create([
                'name' => 'Lito De Leon (Demo Inactive)',
                'email' => 'inactive.demo@canetrack.local',
                'role' => User::ROLE_RECORDKEEPER,
                'is_active' => false,
                'phone' => '09171000004',
                'email_verified_at' => now(),
                'password' => $demoPassword,
            ]);

            // 2. Fictional Small-Scale Farmers in Brgy. Matab-ang, Talisay City, Negros Occidental
            $farmers = [
                'roberto' => Farmer::query()->create([
                    'farmer_code' => 'FRM-0001',
                    'full_name' => 'Roberto M. Magalona',
                    'contact_number' => '09182341001',
                    'address_barangay' => 'Hacienda Mana-ul, Brgy. Matab-ang, Talisay City, Negros Occidental',
                    'registration_date' => '2024-06-15',
                    'status' => Farmer::STATUS_ACTIVE,
                    'notes' => '[Fictional Demo Data] Small-scale sugarcane planter managing Hacienda Mana-ul blocks.',
                ]),
                'luzviminda' => Farmer::query()->create([
                    'farmer_code' => 'FRM-0002',
                    'full_name' => 'Luzviminda S. Montelibano',
                    'contact_number' => '09182341002',
                    'address_barangay' => 'Hacienda Gusa, Brgy. Matab-ang, Talisay City, Negros Occidental',
                    'registration_date' => '2024-07-02',
                    'status' => Farmer::STATUS_ACTIVE,
                    'notes' => '[Fictional Demo Data] Cooperative smallholder farmer in Hacienda Gusa focusing on ratoon cane.',
                ]),
                'danilo' => Farmer::query()->create([
                    'farmer_code' => 'FRM-0003',
                    'full_name' => 'Danilo P. Lacson',
                    'contact_number' => '09182341003',
                    'address_barangay' => 'Hacienda Bongyod, Brgy. Matab-ang, Talisay City, Negros Occidental',
                    'registration_date' => '2024-08-20',
                    'status' => Farmer::STATUS_ACTIVE,
                    'notes' => '[Fictional Demo Data] Family-operated sugarcane farm in Hacienda Bongyod.',
                ]),
                'teresita' => Farmer::query()->create([
                    'farmer_code' => 'FRM-0004',
                    'full_name' => 'Teresita V. Gonzaga',
                    'contact_number' => '09182341004',
                    'address_barangay' => 'Hacienda Gusa, Brgy. Matab-ang, Talisay City, Negros Occidental',
                    'registration_date' => '2024-10-10',
                    'status' => Farmer::STATUS_ACTIVE,
                    'notes' => '[Fictional Demo Data] Smallholder grower cultivating high-sucrose Phil varieties in Hacienda Gusa.',
                ]),
                'ernesto' => Farmer::query()->create([
                    'farmer_code' => 'FRM-0005',
                    'full_name' => 'Ernesto C. Gamboa',
                    'contact_number' => '09182341005',
                    'address_barangay' => 'Hacienda Bongyod, Brgy. Matab-ang, Talisay City, Negros Occidental',
                    'registration_date' => '2025-01-12',
                    'status' => Farmer::STATUS_INACTIVE,
                    'notes' => '[Fictional Demo Data] Temporarily fallow smallholder plot in Hacienda Bongyod for soil rest.',
                ]),
            ];

            // 3. Fictional Farms (Brgy. Matab-ang: Hacienda Mana-ul, Hacienda Gusa, Hacienda Bongyod)
            $farmTalisay = Farm::query()->create([
                'farm_code' => 'FARM-001',
                'farmer_id' => $farmers['roberto']->id,
                'name' => 'Hacienda Mana-ul Smallholder Farm',
                'location' => 'Hacienda Mana-ul, Brgy. Matab-ang, Talisay City, Negros Occidental',
                'total_area_hectares' => 5.50,
                'status' => Farm::STATUS_ACTIVE,
                'notes' => '[Fictional Demo Data] Two-block irrigated smallholder parcel in Hacienda Mana-ul.',
            ]);

            $farmSilay = Farm::query()->create([
                'farm_code' => 'FARM-002',
                'farmer_id' => $farmers['luzviminda']->id,
                'name' => 'Hacienda Gusa North Farm',
                'location' => 'Hacienda Gusa, Brgy. Matab-ang, Talisay City, Negros Occidental',
                'total_area_hectares' => 4.20,
                'status' => Farm::STATUS_ACTIVE,
                'notes' => '[Fictional Demo Data] Loamy soil parcel in Hacienda Gusa suitable for Phil 2009-1969.',
            ]);

            $farmBago = Farm::query()->create([
                'farm_code' => 'FARM-003',
                'farmer_id' => $farmers['danilo']->id,
                'name' => 'Hacienda Bongyod Cane Farm',
                'location' => 'Hacienda Bongyod, Brgy. Matab-ang, Talisay City, Negros Occidental',
                'total_area_hectares' => 6.00,
                'status' => Farm::STATUS_ACTIVE,
                'notes' => '[Fictional Demo Data] Rainfed parcel in Hacienda Bongyod with barangay hauling road access.',
            ]);

            $farmMurcia = Farm::query()->create([
                'farm_code' => 'FARM-004',
                'farmer_id' => $farmers['teresita']->id,
                'name' => 'Hacienda Gusa South Parcel',
                'location' => 'Hacienda Gusa, Brgy. Matab-ang, Talisay City, Negros Occidental',
                'total_area_hectares' => 3.50,
                'status' => Farm::STATUS_ACTIVE,
                'notes' => '[Fictional Demo Data] Smallholder farm transitioning from plant cane to 1st ratoon in Hacienda Gusa.',
            ]);

            $farmLaCarlota = Farm::query()->create([
                'farm_code' => 'FARM-005',
                'farmer_id' => $farmers['ernesto']->id,
                'name' => 'Hacienda Bongyod West Parcel',
                'location' => 'Hacienda Bongyod, Brgy. Matab-ang, Talisay City, Negros Occidental',
                'total_area_hectares' => 2.00,
                'status' => Farm::STATUS_INACTIVE,
                'notes' => '[Fictional Demo Data] Resting parcel in Hacienda Bongyod scheduled for next planting season.',
            ]);

            // 4. Assign Farm Recordkeepers to Specific Farms (Demonstrates Farm-Level Isolation)
            $maria->assignedFarms()->attach([
                $farmTalisay->id => ['assigned_at' => now()->subMonths(6)],
                $farmSilay->id => ['assigned_at' => now()->subMonths(6)],
            ]);

            $jose->assignedFarms()->attach([
                $farmBago->id => ['assigned_at' => now()->subMonths(5)],
                $farmMurcia->id => ['assigned_at' => now()->subMonths(5)],
            ]);

            // 5. Farm Plots
            $plots = [
                'p1' => FarmPlot::query()->create([
                    'farm_id' => $farmTalisay->id,
                    'plot_code' => 'PLT-001',
                    'name' => 'Mana-ul North Block A',
                    'area_hectares' => 2.75,
                    'sugarcane_variety' => 'Phil 2009-1969',
                    'status' => FarmPlot::STATUS_ACTIVE,
                    'notes' => 'Primary plant cane block near irrigation canal in Hacienda Mana-ul.',
                ]),
                'p2' => FarmPlot::query()->create([
                    'farm_id' => $farmTalisay->id,
                    'plot_code' => 'PLT-002',
                    'name' => 'Mana-ul South Block B',
                    'area_hectares' => 2.50,
                    'sugarcane_variety' => 'VMC 84-524',
                    'status' => FarmPlot::STATUS_ACTIVE,
                    'notes' => 'Ratoon block with gentle slope in Hacienda Mana-ul.',
                ]),
                'p3' => FarmPlot::query()->create([
                    'farm_id' => $farmSilay->id,
                    'plot_code' => 'PLT-003',
                    'name' => 'Gusa Upper Terrace 1',
                    'area_hectares' => 2.20,
                    'sugarcane_variety' => 'Phil 8013',
                    'status' => FarmPlot::STATUS_ACTIVE,
                    'notes' => 'Well-drained block in Hacienda Gusa.',
                ]),
                'p4' => FarmPlot::query()->create([
                    'farm_id' => $farmSilay->id,
                    'plot_code' => 'PLT-004',
                    'name' => 'Gusa Lower Field 2',
                    'area_hectares' => 1.80,
                    'sugarcane_variety' => 'Phil 2009-1969',
                    'status' => FarmPlot::STATUS_ACTIVE,
                    'notes' => 'Good soil moisture retention in Hacienda Gusa.',
                ]),
                'p5' => FarmPlot::query()->create([
                    'farm_id' => $farmBago->id,
                    'plot_code' => 'PLT-005',
                    'name' => 'Bongyod East Lot 1',
                    'area_hectares' => 3.20,
                    'sugarcane_variety' => 'Phil 99-1793',
                    'status' => FarmPlot::STATUS_ACTIVE,
                    'notes' => 'Accessible by hauling truck in Hacienda Bongyod.',
                ]),
                'p6' => FarmPlot::query()->create([
                    'farm_id' => $farmBago->id,
                    'plot_code' => 'PLT-006',
                    'name' => 'Bongyod West Lot 2',
                    'area_hectares' => 2.60,
                    'sugarcane_variety' => 'VMC 84-524',
                    'status' => FarmPlot::STATUS_ACTIVE,
                    'notes' => 'Bordered by bamboo windbreak in Hacienda Bongyod.',
                ]),
                'p7' => FarmPlot::query()->create([
                    'farm_id' => $farmMurcia->id,
                    'plot_code' => 'PLT-007',
                    'name' => 'Gusa South Plot A',
                    'area_hectares' => 3.10,
                    'sugarcane_variety' => 'Phil 2009-1969',
                    'status' => FarmPlot::STATUS_ACTIVE,
                    'notes' => 'Loamy soil block in Hacienda Gusa.',
                ]),
                'p8' => FarmPlot::query()->create([
                    'farm_id' => $farmLaCarlota->id,
                    'plot_code' => 'PLT-008',
                    'name' => 'Bongyod Fallow Lot',
                    'area_hectares' => 1.90,
                    'sugarcane_variety' => 'Phil 8013',
                    'status' => FarmPlot::STATUS_FALLOW,
                    'notes' => 'Scheduled for land preparation next quarter in Hacienda Bongyod.',
                ]),
            ];

            // 6. Cropping Cycles (Historical Closed, Harvested, Active, and Planned)
            $cycles = [
                'c1_hist' => CroppingCycle::query()->create([
                    'farm_plot_id' => $plots['p1']->id,
                    'cycle_code' => 'CYC-2024-001',
                    'cycle_name' => 'CY 2024-2025 Plant Cane (North Block A)',
                    'crop_type' => 'Plant Cane',
                    'planting_date' => '2024-09-15',
                    'expected_harvest_date' => '2025-08-25',
                    'actual_harvest_date' => '2025-08-28',
                    'status' => CroppingCycle::STATUS_CLOSED,
                    'notes' => 'Completed previous season cycle retained for historical comparison.',
                ]),
                'c1_active' => CroppingCycle::query()->create([
                    'farm_plot_id' => $plots['p1']->id,
                    'cycle_code' => 'CYC-2025-002',
                    'cycle_name' => 'CY 2025-2026 1st Ratoon (North Block A)',
                    'crop_type' => 'Ratoon 1',
                    'planting_date' => '2025-09-20',
                    'expected_harvest_date' => '2026-08-20',
                    'actual_harvest_date' => null,
                    'status' => CroppingCycle::STATUS_ACTIVE,
                    'notes' => 'Stubble shaving and off-barring completed on schedule.',
                ]),
                'c2_harvested' => CroppingCycle::query()->create([
                    'farm_plot_id' => $plots['p2']->id,
                    'cycle_code' => 'CYC-2025-003',
                    'cycle_name' => 'CY 2025-2026 Plant Cane (South Block B)',
                    'crop_type' => 'Plant Cane',
                    'planting_date' => '2025-02-10',
                    'expected_harvest_date' => '2026-01-18',
                    'actual_harvest_date' => '2026-01-22',
                    'status' => CroppingCycle::STATUS_HARVESTED,
                    'notes' => 'Harvested in two batches in January 2026.',
                ]),
                'c3_harvested' => CroppingCycle::query()->create([
                    'farm_plot_id' => $plots['p3']->id,
                    'cycle_code' => 'CYC-2025-004',
                    'cycle_name' => 'CY 2025-2026 Plant Cane (Gusa Terrace 1)',
                    'crop_type' => 'Plant Cane',
                    'planting_date' => '2025-03-05',
                    'expected_harvest_date' => '2026-02-15',
                    'actual_harvest_date' => '2026-02-19',
                    'status' => CroppingCycle::STATUS_HARVESTED,
                    'notes' => 'Clean cane delivery to nearby milling station.',
                ]),
                'c4_active' => CroppingCycle::query()->create([
                    'farm_plot_id' => $plots['p4']->id,
                    'cycle_code' => 'CYC-2026-005',
                    'cycle_name' => 'CY 2026-2027 Plant Cane (Gusa Lower 2)',
                    'crop_type' => 'Plant Cane',
                    'planting_date' => '2026-01-14',
                    'expected_harvest_date' => '2026-12-18',
                    'actual_harvest_date' => null,
                    'status' => CroppingCycle::STATUS_ACTIVE,
                    'notes' => 'Currently in grand growth stage.',
                ]),
                'c5_harvested' => CroppingCycle::query()->create([
                    'farm_plot_id' => $plots['p5']->id,
                    'cycle_code' => 'CYC-2025-006',
                    'cycle_name' => 'CY 2025-2026 Plant Cane (Bongyod East 1)',
                    'crop_type' => 'Plant Cane',
                    'planting_date' => '2025-04-01',
                    'expected_harvest_date' => '2026-03-10',
                    'actual_harvest_date' => '2026-03-14',
                    'status' => CroppingCycle::STATUS_HARVESTED,
                    'notes' => 'Strong stand count and uniform stalk height.',
                ]),
                'c6_active' => CroppingCycle::query()->create([
                    'farm_plot_id' => $plots['p6']->id,
                    'cycle_code' => 'CYC-2026-007',
                    'cycle_name' => 'CY 2026-2027 1st Ratoon (Bongyod West 2)',
                    'crop_type' => 'Ratoon 1',
                    'planting_date' => '2026-02-05',
                    'expected_harvest_date' => '2027-01-15',
                    'actual_harvest_date' => null,
                    'status' => CroppingCycle::STATUS_ACTIVE,
                    'notes' => 'Second fertilizer side-dressing recently applied.',
                ]),
                'c7_active' => CroppingCycle::query()->create([
                    'farm_plot_id' => $plots['p7']->id,
                    'cycle_code' => 'CYC-2026-008',
                    'cycle_name' => 'CY 2026-2027 Plant Cane (Gusa South Plot A)',
                    'crop_type' => 'Plant Cane',
                    'planting_date' => '2026-03-10',
                    'expected_harvest_date' => '2027-02-20',
                    'actual_harvest_date' => null,
                    'status' => CroppingCycle::STATUS_ACTIVE,
                    'notes' => 'Good germination rate observed.',
                ]),
                'c8_planned' => CroppingCycle::query()->create([
                    'farm_plot_id' => $plots['p8']->id,
                    'cycle_code' => 'CYC-2026-009',
                    'cycle_name' => 'CY 2026-2027 Planned Replanting (Bongyod)',
                    'crop_type' => 'Plant Cane',
                    'planting_date' => '2026-12-01',
                    'expected_harvest_date' => '2027-11-15',
                    'actual_harvest_date' => null,
                    'status' => CroppingCycle::STATUS_PLANNED,
                    'notes' => 'Awaiting seedpiece delivery.',
                ]),
            ];

            // 7. Cultivation Activities
            $activitiesData = [
                [$plots['p1'], $cycles['c1_hist'], $maria, CultivationActivity::TYPE_LAND_PREPARATION, '2024-09-02', 'Deep plowing and two-pass harrowing across 2.75 ha.', 'Ramon Reyes', 'Soil moisture ideal'],
                [$plots['p1'], $cycles['c1_hist'], $maria, CultivationActivity::TYPE_PLANTING, '2024-09-15', 'Manual furrow planting of Phil 2009-1969 cane points.', 'Ramon Reyes', '4 lacsa per hectare'],
                [$plots['p1'], $cycles['c1_active'], $maria, CultivationActivity::TYPE_FERTILIZER_APPLICATION, '2025-10-18', 'First basal application of Complete 14-14-14 along ratoon rows.', 'Ramon Reyes', 'Applied after light rain'],
                [$plots['p1'], $cycles['c1_active'], $maria, CultivationActivity::TYPE_WEEDING, '2025-11-28', 'Manual hand-weeding and off-barring.', 'Nelia Santos', 'Broadleaf weeds cleared'],
                [$plots['p1'], $cycles['c1_active'], $maria, CultivationActivity::TYPE_IRRIGATION, '2026-03-12', 'Furrow gravity irrigation during dry spell.', 'Ramon Reyes', '6-hour canal run'],
                [$plots['p2'], $cycles['c2_harvested'], $maria, CultivationActivity::TYPE_FERTILIZER_APPLICATION, '2025-05-14', 'Side-dressing of Urea 46-0-0 prior to hilling-up.', 'Ramon Reyes', 'Uniform coverage'],
                [$plots['p3'], $cycles['c3_harvested'], $maria, CultivationActivity::TYPE_PEST_MANAGEMENT, '2025-08-22', 'Spot treatment for woolly aphid along northern perimeter.', 'Arturo Mendoza', 'Infestation contained'],
                [$plots['p4'], $cycles['c4_active'], $maria, CultivationActivity::TYPE_PLANTING, '2026-01-14', 'Furrow planting of treated Phil 2009-1969 seedpieces.', 'Arturo Mendoza', 'Completed in 2 days'],
                [$plots['p4'], $cycles['c4_active'], $maria, CultivationActivity::TYPE_WEEDING, '2026-03-04', 'Inter-row cultivation and manual weeding.', 'Arturo Mendoza', 'Clean canopy closure'],
                [$plots['p5'], $cycles['c5_harvested'], $jose, CultivationActivity::TYPE_LAND_PREPARATION, '2025-03-18', 'Subsoiling and furrowing using hired tractor.', 'Benjie Navarro', '3.20 ha completed'],
                [$plots['p5'], $cycles['c5_harvested'], $jose, CultivationActivity::TYPE_FERTILIZER_APPLICATION, '2025-06-20', 'Second split application of Urea and Muriate of Potash.', 'Benjie Navarro', 'Good crop vigor'],
                [$plots['p6'], $cycles['c6_active'], $jose, CultivationActivity::TYPE_WEEDING, '2026-04-08', 'Manual weeding and trash blanketing along ratoon rows.', 'Benjie Navarro', 'Retains soil moisture'],
                [$plots['p7'], $cycles['c7_active'], $jose, CultivationActivity::TYPE_PLANTING, '2026-03-10', 'Planting of Phil 2009-1969 cane points in hillside rows.', 'Rolando Cruz', 'Contour-aligned furrows'],
                [$plots['p7'], $cycles['c7_active'], $jose, CultivationActivity::TYPE_FERTILIZER_APPLICATION, '2026-05-02', 'Basal fertilization with 14-14-14.', 'Rolando Cruz', 'Applied before rain'],
            ];

            foreach ($activitiesData as [$plot, $cycle, $user, $type, $date, $desc, $person, $remarks]) {
                CultivationActivity::query()->create([
                    'farm_plot_id' => $plot->id,
                    'cropping_cycle_id' => $cycle->id,
                    'recorded_by' => $user->id,
                    'activity_type' => $type,
                    'activity_date' => $date,
                    'description' => $desc,
                    'responsible_person' => $person,
                    'remarks' => $remarks,
                ]);
            }

            // 8. Agricultural Inputs (Total Cost auto-computed on server: Quantity x Unit Cost)
            $ureaInput = AgriculturalInput::query()->create([
                'farm_plot_id' => $plots['p1']->id,
                'cropping_cycle_id' => $cycles['c1_active']->id,
                'recorded_by' => $maria->id,
                'input_name' => 'Urea Fertilizer (46-0-0)',
                'input_category' => AgriculturalInput::CATEGORY_FERTILIZER,
                'quantity' => 14.000,
                'unit' => 'bags',
                'unit_cost' => 1520.00,
                'date_used' => '2025-10-18',
                'remarks' => '50 kg bags applied to North Block A ratoon.',
            ]);

            $inputsData = [
                [$plots['p1'], $cycles['c1_hist'], $maria, 'Cane Points (Phil 2009-1969)', AgriculturalInput::CATEGORY_PLANTING_MATERIAL, 11.000, 'lacsa', 2600.00, '2024-09-14', 'Certified seedpieces'],
                [$plots['p1'], $cycles['c1_hist'], $maria, 'Complete Fertilizer (14-14-14)', AgriculturalInput::CATEGORY_FERTILIZER, 12.000, 'bags', 1650.00, '2024-10-20', 'Basal fertilization'],
                [$plots['p2'], $cycles['c2_harvested'], $maria, 'Urea Fertilizer (46-0-0)', AgriculturalInput::CATEGORY_FERTILIZER, 10.000, 'bags', 1490.00, '2025-05-14', 'Side-dressing'],
                [$plots['p2'], $cycles['c2_harvested'], $maria, 'Pre-Emergence Herbicide', AgriculturalInput::CATEGORY_AGRICULTURAL_CHEMICAL, 6.000, 'liters', 680.00, '2025-03-01', 'Weed control'],
                [$plots['p3'], $cycles['c3_harvested'], $maria, 'Muriate of Potash (0-0-60)', AgriculturalInput::CATEGORY_FERTILIZER, 8.000, 'bags', 1780.00, '2025-06-12', 'Stalk development'],
                [$plots['p4'], $cycles['c4_active'], $maria, 'Cane Points (Phil 2009-1969)', AgriculturalInput::CATEGORY_PLANTING_MATERIAL, 7.500, 'lacsa', 2700.00, '2026-01-12', 'Freshly cut seedpieces'],
                [$plots['p5'], $cycles['c5_harvested'], $jose, 'Complete Fertilizer (14-14-14)', AgriculturalInput::CATEGORY_FERTILIZER, 15.000, 'bags', 1620.00, '2025-04-22', 'Applied across 3.20 ha'],
                [$plots['p5'], $cycles['c5_harvested'], $jose, 'Urea Fertilizer (46-0-0)', AgriculturalInput::CATEGORY_FERTILIZER, 12.000, 'bags', 1510.00, '2025-06-20', 'Second split application'],
                [$plots['p6'], $cycles['c6_active'], $jose, 'Complete Fertilizer (14-14-14)', AgriculturalInput::CATEGORY_FERTILIZER, 10.000, 'bags', 1640.00, '2026-03-15', 'Ratoon fertilization'],
                [$plots['p7'], $cycles['c7_active'], $jose, 'Cane Points (Phil 2009-1969)', AgriculturalInput::CATEGORY_PLANTING_MATERIAL, 12.000, 'lacsa', 2650.00, '2026-03-08', 'Delivered from local nursery'],
                [$plots['p7'], $cycles['c7_active'], $jose, 'Insecticide Concentrate', AgriculturalInput::CATEGORY_AGRICULTURAL_CHEMICAL, 4.000, 'liters', 920.00, '2026-05-05', 'Preventive pest spray'],
            ];

            foreach ($inputsData as [$plot, $cycle, $user, $name, $cat, $qty, $unit, $cost, $date, $remarks]) {
                AgriculturalInput::query()->create([
                    'farm_plot_id' => $plot->id,
                    'cropping_cycle_id' => $cycle->id,
                    'recorded_by' => $user->id,
                    'input_name' => $name,
                    'input_category' => $cat,
                    'quantity' => $qty,
                    'unit' => $unit,
                    'unit_cost' => $cost,
                    'date_used' => $date,
                    'remarks' => $remarks,
                ]);
            }

            // 9. Production Expenses (Direct operational expenses — separate from Agricultural Inputs to avoid double-counting)
            $expensesData = [
                [$plots['p1'], $cycles['c1_hist'], $maria, ProductionExpense::CATEGORY_LAND_PREPARATION, 'Tractor plowing and harrowing (2.75 ha)', 16500.00, '2024-09-03', 'Hired barangay tractor'],
                [$plots['p1'], $cycles['c1_hist'], $maria, ProductionExpense::CATEGORY_PLANTING, 'Planting crew wages (12 laborers x 2 days)', 9600.00, '2024-09-16', 'Direct labor'],
                [$plots['p1'], $cycles['c1_hist'], $maria, ProductionExpense::CATEGORY_TRANSPORTATION, 'Cane hauling truck rental for harvest delivery', 18400.00, '2025-08-29', '4 truckloads'],
                [$plots['p1'], $cycles['c1_active'], $maria, ProductionExpense::CATEGORY_LABOR, 'Manual weeding and off-barring labor wages', 6800.00, '2025-11-29', '10 farm workers'],
                [$plots['p2'], $cycles['c2_harvested'], $maria, ProductionExpense::CATEGORY_LABOR, 'Harvest cutting and loading (tapas-karga)', 22500.00, '2026-01-23', 'Contracted harvest team'],
                [$plots['p2'], $cycles['c2_harvested'], $maria, ProductionExpense::CATEGORY_TRANSPORTATION, 'Hauling to sugar central weighbridge', 14200.00, '2026-01-24', '3 truckloads'],
                [$plots['p3'], $cycles['c3_harvested'], $maria, ProductionExpense::CATEGORY_LABOR, 'Harvesting and cane bundling labor', 19800.00, '2026-02-20', 'Paid upon completion'],
                [$plots['p4'], $cycles['c4_active'], $maria, ProductionExpense::CATEGORY_LAND_PREPARATION, 'Furrowing and land leveling rental', 11200.00, '2026-01-10', 'Local equipment rental'],
                [$plots['p5'], $cycles['c5_harvested'], $jose, ProductionExpense::CATEGORY_LAND_PREPARATION, 'Tractor subsoiling and furrowing (3.20 ha)', 19200.00, '2025-03-19', 'Complete preparation'],
                [$plots['p5'], $cycles['c5_harvested'], $jose, ProductionExpense::CATEGORY_LABOR, 'Harvest labor (cutting & loading)', 26400.00, '2026-03-15', 'Full plot harvest'],
                [$plots['p5'], $cycles['c5_harvested'], $jose, ProductionExpense::CATEGORY_TRANSPORTATION, 'Cane transport trucks (Hacienda Bongyod to mill)', 21000.00, '2026-03-16', '5 truckloads'],
                [$plots['p6'], $cycles['c6_active'], $jose, ProductionExpense::CATEGORY_FARM_SUPPLIES, 'Knapsack sprayer nozzles, bolos, and sacks', 3450.00, '2026-03-20', 'Direct farm supplies'],
                [$plots['p7'], $cycles['c7_active'], $jose, ProductionExpense::CATEGORY_PLANTING, 'Planting labor for 3.10 ha hillside plot', 12400.00, '2026-03-12', 'Direct planting labor'],
            ];

            foreach ($expensesData as [$plot, $cycle, $user, $cat, $desc, $amount, $date, $remarks]) {
                ProductionExpense::query()->create([
                    'farm_plot_id' => $plot->id,
                    'cropping_cycle_id' => $cycle->id,
                    'agricultural_input_id' => null,
                    'recorded_by' => $user->id,
                    'category' => $cat,
                    'description' => $desc,
                    'amount' => $amount,
                    'expense_date' => $date,
                    'remarks' => $remarks,
                ]);
            }

            // Example of a receipt reference linked to an existing Agricultural Input record:
            // Stored for reference, automatically excluded from Combined Expense Totals to prevent double-counting.
            ProductionExpense::query()->create([
                'farm_plot_id' => $plots['p1']->id,
                'cropping_cycle_id' => $cycles['c1_active']->id,
                'agricultural_input_id' => $ureaInput->id,
                'recorded_by' => $admin->id,
                'category' => ProductionExpense::CATEGORY_FERTILIZER,
                'description' => 'Co-op Receipt #OR-4418 for Urea Fertilizer (linked to Input record)',
                'amount' => $ureaInput->total_cost,
                'expense_date' => '2025-10-18',
                'remarks' => 'Linked to Agricultural Input #'.$ureaInput->id.' — excluded from grand total to prevent double-counting.',
            ]);

            // 10. Harvest Records (Mix of Metric Tons and Kilograms -> automatically normalized to kg)
            $harvestsData = [
                [$plots['p1'], $cycles['c1_hist'], $maria, '2025-08-26', 112.500, HarvestRecord::UNIT_TONS, 'First harvest batch — weighbridge ticket #101'],
                [$plots['p1'], $cycles['c1_hist'], $maria, '2025-08-28', 84.250, HarvestRecord::UNIT_TONS, 'Final harvest batch — weighbridge ticket #104'],
                [$plots['p2'], $cycles['c2_harvested'], $maria, '2026-01-20', 98.400, HarvestRecord::UNIT_TONS, 'Batch 1 cane delivery'],
                [$plots['p2'], $cycles['c2_harvested'], $maria, '2026-01-22', 64500.000, HarvestRecord::UNIT_KG, 'Batch 2 recorded directly in kilograms'],
                [$plots['p3'], $cycles['c3_harvested'], $maria, '2026-02-19', 148.750, HarvestRecord::UNIT_TONS, 'Complete upland harvest'],
                [$plots['p5'], $cycles['c5_harvested'], $jose, '2026-03-12', 135.600, HarvestRecord::UNIT_TONS, 'Bongyod East Lot 1 — Batch 1'],
                [$plots['p5'], $cycles['c5_harvested'], $jose, '2026-03-14', 92400.000, HarvestRecord::UNIT_KG, 'Bongyod East Lot 1 — Batch 2 (recorded in kg)'],
            ];

            foreach ($harvestsData as [$plot, $cycle, $user, $date, $qty, $unit, $remarks]) {
                HarvestRecord::query()->create([
                    'farm_plot_id' => $plot->id,
                    'cropping_cycle_id' => $cycle->id,
                    'recorded_by' => $user->id,
                    'harvest_date' => $date,
                    'quantity' => $qty,
                    'unit' => $unit,
                    'remarks' => $remarks,
                ]);
            }
        });
    }
}
