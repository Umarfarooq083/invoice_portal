<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\BlockMergerRule;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BlockMergerRuleController extends Controller
{
    public function index(Request $request)
    {
        $query = BlockMergerRule::with('block:id,name')->orderBy('block_id')->orderBy('id');

        if ($request->filled('block_id')) {
            $query->where('block_id', $request->input('block_id'));
        }

        $rules = $query->paginate(20)->withQueryString();
        $blocks = Block::orderBy('name')->get(['id', 'name']);

        return Inertia::render('BlockMergerRules/Index', [
            'rules' => $rules,
            'blocks' => $blocks,
            'filters' => $request->only(['block_id']),
        ]);
    }

    public function create()
    {
        return Inertia::render('BlockMergerRules/Create', [
            'blocks' => Block::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateRule($request);
        BlockMergerRule::create($validated);

        return redirect()->route('block-merger-rules.index')
            ->with('success', 'Merger rule created successfully.');
    }

    public function edit(BlockMergerRule $blockMergerRule)
    {
        return Inertia::render('BlockMergerRules/Edit', [
            'rule' => $blockMergerRule->load('block:id,name'),
            'blocks' => Block::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, BlockMergerRule $blockMergerRule)
    {
        $validated = $this->validateRule($request);
        $blockMergerRule->update($validated);

        return redirect()->route('block-merger-rules.index')
            ->with('success', 'Merger rule updated successfully.');
    }

    public function destroy(BlockMergerRule $blockMergerRule)
    {
        $blockMergerRule->delete();

        return redirect()->route('block-merger-rules.index')
            ->with('success', 'Merger rule deleted successfully.');
    }

    private function validateRule(Request $request): array
    {
        return $request->validate([
            'block_id' => 'required|exists:blocks,id',
            'file_type' => 'nullable|string|max:50',
            'file_type_label' => 'nullable|string|max:100',
            'merging_type' => 'nullable|string|max:50',
            'merging_type_label' => 'nullable|string|max:100',
            'uses_balance_mode' => 'boolean',
            'show_builder_fields' => 'boolean',
            'use_plot_title_fields' => 'boolean',
            'is_active' => 'boolean',
            'balance_config' => 'nullable|array',
            'max_files_config' => 'nullable|array',
            'fee_config' => 'nullable|array',
            'size_validation_config' => 'nullable|array',
        ]);
    }
}
