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
