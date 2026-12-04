<?php

namespace App\Services;

use App\Models\BlockMergerRule;
use App\Models\MergeMultipleFile;
use Illuminate\Validation\ValidationException;

class MergerRuleService
{
    public function parseMarla(?string $sizeStr): float
    {
        if (!$sizeStr) {
            return 0.0;
        }

        $str = strtolower(trim($sizeStr));
        if (!preg_match('/^\d+(\.\d+)?/', $str, $matches)) {
            return 0.0;
        }

        $num = (float) $matches[0];
        return str_contains($str, 'kanal') ? $num * 20.0 : $num;
    }

    public function resolveRule(int $societyId, ?string $fileType, ?string $mergingType): ?BlockMergerRule
    {
        $rules = BlockMergerRule::where('block_id', $societyId)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($rules->isEmpty()) {
            return null;
        }

        $hasFileTypes = $rules->contains(fn($r) => $r->file_type !== null && $r->file_type !== '');
        if ($hasFileTypes && ($fileType === null || $fileType === '')) {
            throw ValidationException::withMessages([
                'sub_option_1' => 'Please select File Type for the selected block.',
            ]);
        }

        $matchingMergingTypes = $rules->filter(function ($r) use ($fileType) {
            if ($r->merging_type === null || $r->merging_type === '') {
                return false;
            }
            return !$r->file_type || !$fileType || (string) $r->file_type === (string) $fileType;
        });

        if ($matchingMergingTypes->isNotEmpty() && ($mergingType === null || $mergingType === '')) {
            throw ValidationException::withMessages([
                'sub_option_2' => 'Please select Merging Type for the selected block.',
            ]);
        }

        $exact = $rules->first(function ($r) use ($fileType, $mergingType) {
            $ftMatch = !$r->file_type || (string) $r->file_type === (string) $fileType;
            $mtMatch = !$r->merging_type || (string) $r->merging_type === (string) $mergingType;
            return $ftMatch && $mtMatch;
        });

        return $exact ?? $rules->first(fn($r) => !$r->file_type && !$r->merging_type);
    }

    /**
     * Validate all merger rules and return backend-computed merge_to_details and balance info.
     */
    public function validateAndCompute(array $payload): array
    {
        $societyId = (int) ($payload['society_id'] ?? 0);
        $fileType = isset($payload['sub_option_1']) ? (string) $payload['sub_option_1'] : null;
        $mergingType = isset($payload['sub_option_2']) ? (string) $payload['sub_option_2'] : null;

        $rule = $this->resolveRule($societyId, $fileType, $mergingType);

        $details = array_values(array_filter(
            $payload['merge_to_details'] ?? [],
            fn($d) => is_array($d) && !empty($d['merge_to'])
        ));

        if (empty($details)) {
            throw ValidationException::withMessages([
                'merge_to_details' => 'At least one Merge To file is required.',
            ]);
        }

        $fromSizeStr = (string) ($payload['from_size'] ?? '');
        $fromSizeNum = $this->parseMarla($fromSizeStr);
        $alreadyMergedCount = $this->getAlreadyMergedCount(
            $societyId,
            isset($payload['registration_no']) ? (string) $payload['registration_no'] : null,
            isset($payload['from_app_no']) ? (string) $payload['from_app_no'] : null
        );

        // 1. Validate Max Files Limit (including previously merged files)
        $this->validateMaxFiles($rule, $fromSizeNum, $fromSizeStr, count($details), $alreadyMergedCount);

        // 2. Validate each Merge To row and recompute fees & ledger amounts
        $computedDetails = [];
        $totalLedger = 0.0;

        foreach ($details as $index => $detail) {
            $toSizeStr = (string) ($detail['to_size'] ?? '');
            $toSizeNum = $this->parseMarla($toSizeStr);

            $this->validateSize($rule, $index, $fromSizeNum, $fromSizeStr, $toSizeNum, $toSizeStr);

            $downPaymentVal = (float) ($detail['to_payment_plan_down_payment'] ?? 0);
            $feeResult = $this->calculateFeeAndLedger($rule, $index, $toSizeNum, $toSizeStr, $downPaymentVal, $detail);

            $detail['merging_fee'] = $feeResult['merging_fee'];
            $detail['ledger_amount'] = $feeResult['ledger_amount'];
            $totalLedger += (float) $feeResult['ledger_amount'];

            $computedDetails[] = $detail;
        }

        // 3. Validate Initial & Remaining Balance (deducting any previously merged ledger amounts)
        $initialBalance = $this->calculateInitialBalance($rule, $payload, $fromSizeNum);
        $alreadyMerged = $this->getAlreadyMergedLedger(
            $societyId,
            isset($payload['registration_no']) ? (string) $payload['registration_no'] : null,
            isset($payload['from_app_no']) ? (string) $payload['from_app_no'] : null
        );
        $availableBalance = $initialBalance - $alreadyMerged;
        $remainingBalance = $availableBalance - $totalLedger;

        if ($rule?->uses_balance_mode) {
            if ($availableBalance <= 0) {
                throw ValidationException::withMessages([
                    'balance' => 'Available balance is 0 (after deducting already merged amount). You cannot merge files for this selection.',
                ]);
            }

            if ($remainingBalance < 0) {
                throw ValidationException::withMessages([
                    'balance' => 'Insufficient balance! Total ledger amount exceeds remaining available balance.',
                ]);
            }
        }

        return [
            'rule' => $rule,
            'merge_to_details' => $computedDetails,
            'initial_balance' => $initialBalance,
            'already_merged_amount' => $alreadyMerged,
            'available_balance' => $availableBalance,
            'remaining_balance' => $remainingBalance,
            'total_ledger' => $totalLedger,
        ];
    }

    public function getAlreadyMergedLedger(int $societyId, ?string $regNo, ?string $fromRegNo = null): float
    {
        return (float) $this->alreadyMergedFilesQuery($societyId, $regNo, $fromRegNo)->sum('ledger_amount');
    }

    public function getAlreadyMergedCount(int $societyId, ?string $regNo, ?string $fromRegNo = null): int
    {
        return (int) $this->alreadyMergedFilesQuery($societyId, $regNo, $fromRegNo)->count();
    }

    private function alreadyMergedFilesQuery(int $societyId, ?string $regNo, ?string $fromRegNo = null)
    {
        $keys = array_values(array_unique(array_filter([
            $regNo ? trim($regNo) : null,
            $fromRegNo ? trim($fromRegNo) : null,
        ])));

        if (empty($keys)) {
            return MergeMultipleFile::whereRaw('1 = 0');
        }

        return MergeMultipleFile::whereIn('invoice_merge_id', function ($query) use ($societyId, $keys) {
            $query->select('id')
                ->from('invoice_merge')
                ->where('society_id', $societyId)
                ->where(function ($sub) use ($keys) {
                    $sub->whereIn('reg_no', $keys)
                        ->orWhereIn('from_reg_no', $keys);
                });
        });
    }

    private function validateMaxFiles(?BlockMergerRule $rule, float $fromSizeNum, string $fromSizeStr, int $count, int $alreadyMergedCount = 0): void
    {
        $cfg = $rule?->max_files_config ?? [
            'type' => 'by_from_marla',
            'map' => ['5' => 2, '10' => 4, '20' => 6],
        ];

        $type = $cfg['type'] ?? 'by_from_marla';
        if ($type === 'unlimited') {
            return;
        }

        $maxAllowed = 0;
        if ($type === 'fixed') {
            $maxAllowed = (int) ($cfg['max'] ?? 0);
        } elseif ($type === 'by_from_marla') {
            $key = (string) (intval($fromSizeNum) == $fromSizeNum ? (int) $fromSizeNum : $fromSizeNum);
            $maxAllowed = (int) ($cfg['map'][$key] ?? 0);
        }

        if ($maxAllowed > 0 && ($alreadyMergedCount + $count) > $maxAllowed) {
            if ($alreadyMergedCount >= $maxAllowed) {
                $message = "Maximum file limit ({$maxAllowed}) has already been reached for this App ({$alreadyMergedCount} file(s) already merged).";
            } elseif ($alreadyMergedCount > 0) {
                $remaining = max(0, $maxAllowed - $alreadyMergedCount);
                $message = "You can only merge {$remaining} more file(s). ({$alreadyMergedCount} already merged out of maximum {$maxAllowed}).";
            } else {
                $message = $cfg['message'] ?? "You can only merge a maximum of {$maxAllowed} files for a {$fromSizeStr} plot.";
            }

            throw ValidationException::withMessages([
                'merge_to_details' => $message,
            ]);
        }
    }

    private function validateSize(
        ?BlockMergerRule $rule,
        int $index,
        float $fromSizeNum,
        string $fromSizeStr,
        float $toSizeNum,
        string $toSizeStr
    ): void {
        $sizeCfg = $rule?->size_validation_config ?? [];
        $checkToLteFrom = $sizeCfg['check_to_lte_from'] ?? true;

        if ($checkToLteFrom && $fromSizeNum > 0 && $toSizeNum > 0 && $toSizeNum > $fromSizeNum) {
            throw ValidationException::withMessages([
                "merge_to_details.{$index}.merge_to" => "Merge To size ({$toSizeStr}) cannot be greater than From size ({$fromSizeStr}).",
            ]);
        }

        $allowedToSizes = $sizeCfg['allowed_to_sizes'] ?? null;
        if (is_array($allowedToSizes) && !empty($allowedToSizes) && $toSizeNum > 0) {
            $normalized = array_map('floatval', $allowedToSizes);
            if (!in_array($toSizeNum, $normalized, true)) {
                throw ValidationException::withMessages([
                    "merge_to_details.{$index}.merge_to" => "Merge To size ({$toSizeStr}) is not allowed for this block.",
                ]);
            }
        }
    }

    private function calculateFeeAndLedger(?BlockMergerRule $rule, int $index, float $toSizeNum, string $toSizeStr, float $downPaymentVal, array $detail): array
    {
        $feeCfg = $rule?->fee_config;
        $mergingFee = 0.0;

        if (($feeCfg['type'] ?? null) === 'per_marla' && $toSizeNum > 0) {
            $mergingFee = $toSizeNum * (float) ($feeCfg['rate'] ?? 0);
        } elseif (!empty($detail['merging_fee'])) {
            $mergingFee = (float) $detail['merging_fee'];
        }

        $ledgerAmount = $downPaymentVal > 0
            ? ($downPaymentVal - $mergingFee)
            : (float) ($detail['ledger_amount'] ?? 0);

        if (($feeCfg['type'] ?? null) === 'dp_size_overrides' && !empty($feeCfg['overrides']) && is_array($feeCfg['overrides'])) {
            $dpGen = (string) ($detail['to_payment_plan_down_payment'] ?? '');
            $pSize = strtolower(preg_replace('/\s+/', '', $toSizeStr));

            $matched = null;
            foreach ($feeCfg['overrides'] as $ov) {
                $ovDp = (string) ($ov['dp'] ?? '');
                $dpMatch = ($ovDp === $dpGen) || ($dpGen !== '' && is_numeric($dpGen) && is_numeric($ovDp) && (float) $ovDp === (float) $dpGen);
                $sizeMatch = strtolower(preg_replace('/\s+/', '', (string) ($ov['size'] ?? ''))) === $pSize;

                if ($dpMatch && $sizeMatch) {
                    $matched = $ov;
                    break;
                }
            }

            if ($matched !== null) {
                $ledgerAmount = (float) ($matched['ledger_amount'] ?? 0);
                $mergingFee = (float) ($matched['merging_fee'] ?? 0);
            } elseif (!empty($feeCfg['strict'])) {
                $msg = $feeCfg['strict_message'] ?? 'Not Allowed!';
                throw ValidationException::withMessages([
                    "merge_to_details.{$index}.merge_to" => $msg,
                ]);
            }
        }

        return [
            'merging_fee' => $mergingFee,
            'ledger_amount' => $ledgerAmount,
        ];
    }

    private function calculateInitialBalance(?BlockMergerRule $rule, array $payload, float $fromSizeNum): float
    {
        $cfg = $rule?->balance_config;
        if (!$cfg || empty($cfg['type'])) {
            return 0.0;
        }

        if ($cfg['type'] === 'by_downpayment') {
            $dp = $payload['payment_plan_down_payment'] ?? 0;
            if (!$dp) {
                return 0.0;
            }
            $dpFloat = (float) $dp;
            $dpKey = (string) (intval($dpFloat) == $dpFloat ? (int) $dpFloat : $dpFloat);
            return (float) ($cfg['map'][$dpKey] ?? 0);
        }

        if ($cfg['type'] === 'by_marla') {
            $marlaKey = (string) (intval($fromSizeNum) == $fromSizeNum ? (int) $fromSizeNum : $fromSizeNum);
            return (float) ($cfg['map'][$marlaKey] ?? 0);
        }

        if ($cfg['type'] === 'by_builder_type') {
            $bType = strtolower(trim((string) ($payload['builder_type'] ?? '')));
            $rate = (float) ($cfg['rates'][$bType] ?? 0);
            return $fromSizeNum * $rate;
        }

        return 0.0;
    }
}
