<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MaintenanceTicket;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Users (Admin & Staff)
        $admin = User::updateOrCreate(
            ['email' => 'admin@smartrental.local'],
            [
                'name' => 'System Admin',
                'role' => 'admin',
                'phone' => '012 100 100',
                'is_active' => true,
                'password' => Hash::make('password'),
            ]
        );

        $staff = User::updateOrCreate(
            ['email' => 'staff@smartrental.local'],
            [
                'name' => 'Meter Staff',
                'role' => 'staff',
                'phone' => '012 200 200',
                'is_active' => true,
                'password' => Hash::make('password'),
            ]
        );

        // 2. Buildings
        $buildingA = Building::updateOrCreate(
            ['code' => 'A'],
            [
                'name' => 'Sunrise Residence (Building A)',
                'address' => 'St. 271, Sangkat Boeng Tumpun, Phnom Penh',
                'floors' => 3,
                'default_electricity_rate' => 0.25,
                'default_water_rate' => 0.60,
                'electricity_rate_type' => 'tiered',
                'water_rate_type' => 'flat',
                'description' => 'Main rental building with tiered electricity billing.',
            ]
        );

        $buildingB = Building::updateOrCreate(
            ['code' => 'B'],
            [
                'name' => 'Emerald Condo (Building B)',
                'address' => 'St. 310, Sangkat Boeng Keng Kang, Phnom Penh',
                'floors' => 2,
                'default_electricity_rate' => 0.24,
                'default_water_rate' => 0.65,
                'electricity_rate_type' => 'flat',
                'water_rate_type' => 'tiered',
                'description' => 'Condo units with flat electricity and tiered water rates.',
            ]
        );

        // 3. Rooms (12 rooms total)
        $roomsData = [
            [$buildingA, '101', 1, 'Standard', 150.00, 24, 'occupied'],
            [$buildingA, '102', 1, 'Standard', 150.00, 24, 'occupied'],
            [$buildingA, '201', 2, 'Deluxe', 220.00, 32, 'occupied'],
            [$buildingA, '202', 2, 'Deluxe', 220.00, 32, 'available'],
            [$buildingA, '301', 3, 'Studio', 280.00, 38, 'occupied'],
            [$buildingA, '302', 3, 'Studio', 280.00, 38, 'maintenance'],
            [$buildingB, '101', 1, '1BR Condo', 320.00, 42, 'occupied'],
            [$buildingB, '102', 1, '1BR Condo', 320.00, 42, 'available'],
            [$buildingB, '201', 2, '2BR Condo', 450.00, 58, 'occupied'],
            [$buildingB, '202', 2, '2BR Condo', 450.00, 58, 'available'],
        ];

        $rooms = [];
        foreach ($roomsData as [$building, $number, $floor, $type, $price, $area, $status]) {
            $rooms["{$building->code}-{$number}"] = Room::updateOrCreate(
                ['building_id' => $building->id, 'room_number' => $number],
                [
                    'floor' => $floor,
                    'room_type' => $type,
                    'rent_price' => $price,
                    'area_sqm' => $area,
                    'status' => $status,
                ]
            );
        }

        // 4. Tenants & 5. Active Contracts
        $tenantsData = [
            ['A-101', 'Sok Dara', '012 333 101', 'sokdara@example.com', '010123456', 10.00, 12],
            ['A-102', 'Chan Sreynich', '012 333 102', 'sreynich@example.com', '010234567', 5.00, 6],
            ['A-201', 'Vannak Rithy', '012 333 201', 'rithy@example.com', '010345678', 15.00, 1], // expiring soon!
            ['A-301', 'Bopha Meas', '012 333 301', 'bopha@example.com', '010456789', 10.00, 12],
            ['B-101', 'Kosal Phan', '012 333 401', 'kosal@example.com', '010567890', 20.00, 12],
            ['B-201', 'Narin Ly', '012 333 501', 'narin@example.com', '010678901', 25.00, 12],
        ];

        $billingMonth = now()->format('Y-m');
        $index = 1;

        foreach ($tenantsData as [$roomKey, $name, $phone, $email, $nid, $extraFee, $monthsLeft]) {
            $room = $rooms[$roomKey];

            $tenant = Tenant::firstOrCreate(
                ['phone' => $phone],
                [
                    'full_name' => $name,
                    'email' => $email,
                    'national_id' => $nid,
                    'emergency_contact' => '012 999 000',
                    'address' => 'Phnom Penh',
                ]
            );

            $contract = Contract::updateOrCreate(
                ['contract_no' => sprintf('CTR-%s-%03d', now()->format('Y'), $index)],
                [
                    'room_id' => $room->id,
                    'tenant_id' => $tenant->id,
                    'start_date' => now()->subMonths(6)->startOfMonth(),
                    'end_date' => $monthsLeft === 1
                        ? now()->addDays(18)
                        : now()->addMonths($monthsLeft)->endOfMonth(),
                    'monthly_rent' => $room->rent_price,
                    'deposit_amount' => $room->rent_price,
                    'extra_service_fee' => $extraFee,
                    'billing_day' => 1,
                    'status' => 'active',
                ]
            );

            // 6. Sample Meter Reading
            $prevElec = 1000 + ($index * 120);
            $currElec = $prevElec + 65 + ($index * 15);
            $prevWater = 200 + ($index * 18);
            $currWater = $prevWater + 6 + $index;

            $reading = MeterReading::updateOrCreate(
                ['room_id' => $room->id, 'billing_month' => $billingMonth],
                [
                    'contract_id' => $contract->id,
                    'reading_date' => now()->startOfMonth()->addDay(),
                    'prev_electricity' => $prevElec,
                    'curr_electricity' => $currElec,
                    'prev_water' => $prevWater,
                    'curr_water' => $currWater,
                    'recorded_by' => $staff->id,
                ]
            );

            // 7. Sample Invoice (first 4 rooms)
            if ($index <= 4) {
                $elecCost = round($reading->electricity_usage * 0.22, 2);
                $waterCost = round($reading->water_usage * 0.60, 2);
                $total = round((float) $contract->monthly_rent + $elecCost + $waterCost + $extraFee, 2);

                $invoice = Invoice::updateOrCreate(
                    ['contract_id' => $contract->id, 'billing_month' => $billingMonth],
                    [
                        'invoice_no' => sprintf('INV-%s-%03d', now()->format('Ym'), $index),
                        'room_id' => $room->id,
                        'tenant_id' => $tenant->id,
                        'meter_reading_id' => $reading->id,
                        'room_rent' => $contract->monthly_rent,
                        'electricity_cost' => $elecCost,
                        'water_cost' => $waterCost,
                        'extra_services' => $extraFee,
                        'total_amount' => $total,
                        'paid_amount' => $index === 1 ? $total : 0,
                        'due_date' => now()->addDays(7),
                        'status' => $index === 1 ? 'paid' : 'unpaid',
                    ]
                );

                // 8. Payments (1 approved, 1 pending slip for Admin verification)
                if ($index === 1) {
                    Payment::firstOrCreate(
                        ['invoice_id' => $invoice->id, 'status' => 'approved'],
                        [
                            'tenant_id' => $tenant->id,
                            'amount' => $total,
                            'payment_method' => 'khqr',
                            'payment_date' => now()->subDay(),
                            'verified_by' => $admin->id,
                            'verified_at' => now()->subDay(),
                            'notes' => 'Verified via KHQR slip.',
                        ]
                    );
                } elseif ($index === 2) {
                    Payment::firstOrCreate(
                        ['invoice_id' => $invoice->id, 'status' => 'pending'],
                        [
                            'tenant_id' => $tenant->id,
                            'amount' => $total,
                            'payment_method' => 'khqr',
                            'payment_date' => now(),
                            'notes' => 'Uploaded via Telegram Bot (sample pending).',
                        ]
                    );
                }
            }

            $index++;
        }

        // 9. Sample Maintenance Tickets
        MaintenanceTicket::firstOrCreate(
            ['ticket_no' => 'MNT-' . now()->format('Ym') . '-001'],
            [
                'room_id' => $rooms['A-302']->id,
                'tenant_id' => null,
                'category' => 'ac',
                'title' => 'Air conditioner not cooling properly',
                'description' => 'Needs cleaning and gas check before next tenant moves in.',
                'priority' => 'high',
                'status' => 'in_progress',
            ]
        );

        MaintenanceTicket::firstOrCreate(
            ['ticket_no' => 'MNT-' . now()->format('Ym') . '-002'],
            [
                'room_id' => $rooms['A-101']->id,
                'tenant_id' => Tenant::where('phone', '012 333 101')->value('id'),
                'category' => 'plumbing',
                'title' => 'Bathroom faucet slight leak',
                'description' => 'Water drips slowly when fully closed.',
                'priority' => 'medium',
                'status' => 'open',
            ]
        );
    }
}
