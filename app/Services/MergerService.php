<?php

namespace App\Services;

use App\Models\Merger;
use App\Models\Block;
use Illuminate\Pagination\LengthAwarePaginator;

class MergerService
{
    /**
     * Get all mergers with optional sorting, paginated.
     */
    public function getAllMergers(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $sortField = $filters['sort'] ?? 'id';
        $sortDirection = $filters['direction'] ?? 'desc';
        $query = Merger::with('block', 'dealer');

        $allowedFields = ['reg_no', 'client_name', 'client_cnic', 'tracking_code', 'box_no', 'society_id', 'status'];
        foreach (($filters['conditions'] ?? []) as $cond) {
            $field = $cond['field'] ?? null;
            $operator = $cond['operator'] ?? 'equals';
            $value = $cond['value'] ?? '';
            if (!in_array($field, $allowedFields, true) || $value === '' || $value === null) {
                continue;
            }
            switch ($operator) {
                case 'contains':
                    $query->where($field, 'like', "%{$value}%");
                    break;
                case 'starts_with':
                    $query->where($field, 'like', "{$value}%");
                    break;
                case 'ends_with':
                    $query->where($field, 'like', "%{$value}");
                    break;
                case 'equals':
                default:
                    $query->where($field, $value);
                    break;
            }
        }
        // Filter out mergers that belong to blocks the user doesn't have access to
        // $query->whereHas('block', function ($q) {
        //     $q->whereDoesntHave('blockRoles')
        //         ->orWhereHas('blockRoles', function ($roleQuery) {
        //             $roleQuery->whereIn('block_roles.id', auth()->check() ? auth()->user()->blockRoles->pluck('id') : []);
        //         });
        // });
        return $query->orderBy($sortField, $sortDirection)->paginate($perPage)->appends(request()->query());
    }

    /**
     * Get data required for the create merger view.
     */
    public function getCreateData(): array
    {
        $boxNo = now()->format('dmy');
        $blocks = Block::with(['mergerRules' => function ($query) {
            $query->where('is_active', true)->orderBy('id');
        }])->whereHas('modules', function ($query) {
            $query->where('module_name', 'merger');
        })->where(function ($query) {
            $query->whereDoesntHave('blockRoles')
                ->orWhereHas('blockRoles', function ($roleQuery) {
                    $roleQuery->whereIn('block_roles.id', auth()->check() ? auth()->user()->blockRoles->pluck('id') : []);
                });
        })->orderBy('name')->get(['id', 'name']);

        return [
            'blocks' => $blocks,
            'box_no' => $boxNo,
            'dealers' => \App\Models\Dealer::all(['id', 'name'])->toArray()
        ];
    }
}
