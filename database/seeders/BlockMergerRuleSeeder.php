<?php

namespace Database\Seeders;

use App\Models\Block;
use App\Models\BlockMergerRule;
use Illuminate\Database\Seeder;

class BlockMergerRuleSeeder extends Seeder
{
    public function run(): void
    {
        $defaultMaxFiles = [
            'type' => 'by_from_marla',
            'map' => ['5' => 2, '10' => 4, '20' => 6],
        ];

        $defaultSizeValidation = [
            'check_to_lte_from' => true,
        ];

        $defaultDpBalance = [
            'type' => 'by_downpayment',
            'map' => [
                '1400000' => 4000000,
                '1600000' => 4500000,
                '1800000' => 7000000,
                '2000000' => 9000000,
            ],
        ];

        $sqYardsOverrides = [
            'type' => 'dp_size_overrides',
            'strict' => false,
            'overrides' => [
                ['dp' => '147000', 'size' => '100sq.yards', 'ledger_amount' => 70000, 'merging_fee' => 77000],
                ['dp' => '210000', 'size' => '150sq.yards', 'ledger_amount' => 100000, 'merging_fee' => 110000],
            ],
        ];

        // 1. Awami Greens (Block ID 14 — per-marla merging fee: toSizeNum * 1000)
        if ($awami = Block::where('name', 'Awami Greens')->first()) {
            foreach ([['1', 'By-name'], ['2', 'Open'], ['3', 'Form']] as [$ft, $label]) {
                $this->upsertRule($awami->id, $ft, null, [
                    'file_type_label' => $label,
                    'max_files_config' => $defaultMaxFiles,
                    'fee_config' => ['type' => 'per_marla', 'rate' => 1000],
                    'size_validation_config' => $defaultSizeValidation,
                ]);
            }
        }

        // 2. Blue World NAC-06
        if ($nac = Block::where('name', 'Blue World NAC-06')->first()) {
            $this->upsertRule($nac->id, '5', '1', [
                'file_type_label' => 'Open',
                'merging_type_label' => 'Commercial',
                'uses_balance_mode' => true,
                'use_plot_title_fields' => true,
                'balance_config' => $defaultDpBalance,
                'max_files_config' => $defaultMaxFiles,
                'fee_config' => $sqYardsOverrides,
                'size_validation_config' => $defaultSizeValidation,
            ]);
        }

        // 3. Down Town
        if ($dt = Block::where('name', 'Down Town')->first()) {
            // Open Awami Greens
            $this->upsertRule($dt->id, '4', '1', [
                'file_type_label' => 'Open',
                'merging_type_label' => 'Open Awami Greens',
                'uses_balance_mode' => true,
                'use_plot_title_fields' => true,
                'balance_config' => $defaultDpBalance,
                'max_files_config' => $defaultMaxFiles,
                'fee_config' => $sqYardsOverrides,
                'size_validation_config' => $defaultSizeValidation,
            ]);

            // Sector A
            $this->upsertRule($dt->id, '4', '2', [
                'file_type_label' => 'Open',
                'merging_type_label' => 'Sector A',
                'uses_balance_mode' => true,
                'use_plot_title_fields' => true,
                'balance_config' => [
                    'type' => 'by_marla',
                    'map' => ['5' => 1100000, '10' => 2000000, '20' => 3300000],
                ],
                'max_files_config' => $defaultMaxFiles,
                'fee_config' => $sqYardsOverrides,
                'size_validation_config' => $defaultSizeValidation,
            ]);

            // DT Open Form Merging
            $this->upsertRule($dt->id, '4', '3', [
                'file_type_label' => 'Open',
                'merging_type_label' => 'DT Open Form Merging',
                'uses_balance_mode' => true,
                'use_plot_title_fields' => true,
                'balance_config' => $defaultDpBalance,
                'max_files_config' => [
                    'type' => 'fixed',
                    'max' => 1,
                    'message' => 'You can only merge a maximum of 1 file for DT Open Form Merging.',
                ],
                'fee_config' => [
                    'type' => 'dp_size_overrides',
                    'strict' => true,
                    'strict_message' => 'Not Allowed!',
                    'overrides' => [
                        ['dp' => '1400000', 'size' => '5marla', 'ledger_amount' => 1300000, 'merging_fee' => 100000],
                        ['dp' => '1600000', 'size' => '5marla', 'ledger_amount' => 1500000, 'merging_fee' => 100000],
                        ['dp' => '1800000', 'size' => '8marla', 'ledger_amount' => 1640000, 'merging_fee' => 160000],
                        ['dp' => '2000000', 'size' => '10marla', 'ledger_amount' => 1800000, 'merging_fee' => 200000],
                    ],
                ],
                'size_validation_config' => $defaultSizeValidation,
            ]);
        }

        // 4. Blue World Convenience Mall
        if ($mall = Block::where('name', 'Blue World Convenience Mall')->first()) {
            $this->upsertRule($mall->id, '6', '4', [
                'file_type_label' => 'Open',
                'merging_type_label' => 'Commercial',
                'uses_balance_mode' => true,
                'show_builder_fields' => true,
                'use_plot_title_fields' => false,
                'balance_config' => [
                    'type' => 'by_builder_type',
                    'rates' => [
                        'shop' => 11000.0,
                        'shops' => 11000.0,
                        'apartment' => 3000.0,
                        'apartments' => 3000.0,
                    ],
                ],
                'max_files_config' => ['type' => 'unlimited'],
                'fee_config' => $sqYardsOverrides,
                'size_validation_config' => $defaultSizeValidation,
            ]);
        }
    }

    private function upsertRule(int $blockId, ?string $fileType, ?string $mergingType, array $attributes): void
    {
        BlockMergerRule::updateOrCreate(
            [
                'block_id' => $blockId,
                'file_type' => $fileType,
                'merging_type' => $mergingType,
            ],
            array_merge([
                'uses_balance_mode' => false,
                'show_builder_fields' => false,
                'use_plot_title_fields' => false,
                'is_active' => true,
            ], $attributes)
        );
    }
}
