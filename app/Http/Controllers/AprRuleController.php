<?php

namespace App\Http\Controllers;

use App\Models\AprRule;
use App\Models\Block;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AprRuleController extends Controller
{
    public function index(Request $request)
    {
        $query = AprRule::with('block:id,name')->orderBy('block_id')->orderBy('id');

        if ($request->filled('block_id')) {
            $query->where('block_id', $request->input('block_id'));
        }

        $rules = $query->paginate(20)->withQueryString();
        $blocks = Block::orderBy('name')->get(['id', 'name']);

        return Inertia::render('AprRules/Index', [
            'rules' => $rules,
            'blocks' => $blocks,
            'filters' => $request->only(['block_id']),
        ]);
    }

    public function create()
    {
        return Inertia::render('AprRules/Create', [
            'blocks' => Block::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateRule($request);
        AprRule::create($validated);

        return redirect()->route('apr-rules.index')
            ->with('success', 'APR rule created successfully.');
    }

    public function edit(AprRule $aprRule)
    {
        return Inertia::render('AprRules/Edit', [
            'rule' => $aprRule->load('block:id,name'),
            'blocks' => Block::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, AprRule $aprRule)
    {
        $validated = $this->validateRule($request, $aprRule);
        $aprRule->update($validated);

        return redirect()->route('apr-rules.index')
            ->with('success', 'APR rule updated successfully.');
    }

    public function destroy(AprRule $aprRule)
    {
        $aprRule->delete();

        return redirect()->route('apr-rules.index')
            ->with('success', 'APR rule deleted successfully.');
    }

    private function validateRule(Request $request, ?AprRule $aprRule = null): array
    {
        return $request->validate([
            'block_id' => [
                'required',
                'exists:blocks,id',
                Rule::unique('apr_rules', 'block_id')->whereNull('deleted_at')->ignore($aprRule?->id),
            ],
            'percentage' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'block_id.unique' => 'An APR rule already exists for this block.',
        ]);
    }
}
