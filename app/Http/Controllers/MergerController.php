<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\MergeMultipleFile;
use App\Models\Merger;
use Illuminate\Http\Request;
use App\Services\MergerRuleService;
use App\Services\MergerService;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MergerController extends Controller
{
    public function __construct(
        private MergerService $mergerService,
        private MergerRuleService $mergerRuleService
    ) {}

    public function index(Request $request)
    {
        $conditions = [];
        if ($request->filled('filters')) {
            $decoded = json_decode($request->input('filters'), true);
            if (is_array($decoded)) {
                $conditions = $decoded;
            }
        }
        $filters = [
            'conditions' => $conditions,
            'sort' => $request->input('sort'),
            'direction' => $request->input('direction'),
        ];
        $mergers = $this->mergerService->getAllMergers($filters);
        $blocks = Block::orderBy('name')->get(['id', 'name']);
        $statuses = Merger::query()->whereNotNull('status')->distinct()->orderBy('status')->pluck('status');

        return Inertia::render('Mergers/Index', [
            'mergers' => $mergers,
            'blocks' => $blocks,
            'statuses' => $statuses,
            'filters' => $filters
        ]);
    }

    public function create()
    {
        $data = $this->mergerService->getCreateData();
        return Inertia::render('Mergers/Create', $data);
    }

    public function store(Request $request)
    {
        // dd($request->all());
        $request->validate([
            'society_id' => 'required',
            // 'dealer_name' => 'required',
            // 'from_app_no' => [
            //     'required',
            //     \Illuminate\Validation\Rule::unique('invoice_merge', 'from_reg_no')->where(function ($query) use ($request) {
            //         return $query->where('society_id', $request->society_id);
            //     })
            // ]
        ], [
            'from_app_no.unique' => 'This Form No has already been used in the selected block.',
        ]);


        $computed = $this->mergerRuleService->validateAndCompute($request->all());

        try {
            DB::beginTransaction();
            $merger = Merger::create([
                'society_id' => $request->society_id,
                'is_open' => $request->sub_option_1 ?? 0,
                'reg_no' => $request->registration_no,
                'from_reg_no' => $request->from_app_no,
                'from_security_code' => $request->from_security_code,
                'size' => $request->from_size,
                'client_name' => $request->client_name,
                'client_cnic' => $request->client_cnic,
                'plot_type' => $request->app_type,
                'payment_plan_plot_price' => $request->payment_plan_plot_price ?? 0,
                'payment_plan_live_id' => $request->payment_plan_live_id ?? 0,
                'payment_plan_down_payment' => $request->payment_plan_down_payment ?? 0,
                'legder_down_payment' => $request->ledger_down_payment ?? 0,
                'legder_plot_price' => $request->ledger_plot_price ?? 0,
                'sum_payment' => $request->sum_payment ?? 0,
                'received_downpayment' => $request->received_downpayment ?? 0,
                'sub_category' => $request->sub_category,
                'builder_type' => $request->builder_type,

                'box_no' => $request->box_no,
                'tracking_code' => $request->tracking_code,
                'dealer_id' => $request->dealer_id,
                'dealer_phone' => $request->dealer_phone ?? '',
                'submitter_cnic' => $request->submitter_cnic,
                'status' => 'In-Process',
                'time' => now()->format('H:i:s'),
                'received_by' => auth()->id() ?? 1,
            ]);

            // 2. Store in merge_multiple_files using backend-validated & computed values
            foreach ($computed['merge_to_details'] as $detail) {
                MergeMultipleFile::create([
                    'invoice_merge_id' => $merger->id,
                    'merge_to' => $detail['merge_to'] ?? 0,
                    'reg_no' => $detail['merge_to_no'] ?? null,
                    'security_code' => $detail['to_security_code'] ?? null,
                    'size' => $detail['to_size'] ?? null,
                    'merge_app_type' => $detail['merge_app_type'] ?? null,
                    'ledger_amount' => $detail['ledger_amount'] ?? null,
                    'merging_fee' => $detail['merging_fee'] ?? null,
                    'payment_plan_plot_price' => $detail['to_payment_plan_plot_price'] ?? 0,
                    'payment_plan_live_id' => $detail['to_payment_plan_live_id'] ?? null,
                    'payment_plan_down_payment' => $detail['to_payment_plan_down_payment'] ?? 0,
                    'created_by' => auth()->id() ?? 1,
                    'box_no' => $request->box_no,
                    'tracking_code' => $request->tracking_code,
                    'merge_society_id' => $request->society_id,
                    'office_id' => 0,
                    'sr_no' => 0,
                ]);
            }

            DB::commit();

            return redirect()->route('mergers.index')->with('success', 'Merger created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'An error occurred while saving the merger: ' . $e->getMessage()]);
        }
    }

    public function fetchMainAppData(Request $request)
    {
        $request->validate([
            'reg_no' => 'required',
            'society_id' => 'required'
        ]);

        $payload = $this->resolveMainAppDataPayload($request);

        if (is_array($payload) && ($payload['success'] ?? true) !== false) {
            $fromRegNo = $payload['data']['reg_no'] ?? $payload['reg_no'] ?? $request->reg_no;
            $payload['already_merged_amount'] = $this->mergerRuleService->getAlreadyMergedLedger(
                (int) $request->society_id,
                (string) $request->reg_no,
                (string) $fromRegNo
            );
            $payload['already_merged_count'] = $this->mergerRuleService->getAlreadyMergedCount(
                (int) $request->society_id,
                (string) $request->reg_no,
                (string) $fromRegNo
            );
        }

        return response()->json($payload);
    }

    private function resolveMainAppDataPayload(Request $request): array
    {
        $block = \App\Models\Block::find($request->society_id);

        if ($block && $block->name === 'Blue World Convenience Mall') {
            if ($request->is_open == '6' && $request->merging_type == '4') {
                $response = \Illuminate\Support\Facades\Http::withHeaders([
                    'Content-Type' => 'application/json',
                    'Authorization' => '6XesrAM2Nu',
                ])->get('http://202.166.160.200:9099/api/App/GetUnitByBookingId', [
                    'Id' => $request->reg_no,
                    'AppDateTime' => now()->toDateString(),
                ]);

                $json = $response->json();

                if (($json['Status'] ?? null) == 200 && !empty($json['Data'])) {
                    $d = $json['Data'];
                    return [
                        'success' => true,
                        'data' => [
                            'reg_no' => $d['reg_no'] ?? $request->reg_no,
                            'security_code' => $d['security_code'] ?? null,
                            'size' => $d['size'] ?? null,
                            'marla_display_size' => $d['size'] ?? null,
                            'member_name' => $d['member_name'] ?? null,
                            'client_cnic' => $d['from_cnic'] ?? null,
                            'plot_type_title' => $d['plot_type'] ?? ($d['unit'] ?? null),
                            'payment_plan_plot_price' => $d['payment_plan_plot_price'] ?? 0,
                            'payment_plan_id' => $d['payment_plan_id'] ?? null,
                            'payment_plan_down_payment' => $d['payment_plan_down_payment'] ?? 0,
                            'legder_down_payment' => $d['payment_plan_down_payment'] ?? 0,
                            'legder_plot_price' => $d['payment_plan_plot_price'] ?? 0,
                            'sum_payment' => $d['from_payments'] ?? 0,
                            'received_downpayment' => $d['from_payments'] ?? 0,
                            'sub_category' => $d['sub_category_type'] ?? null,
                            'builder_type' => $d['from_type_id'] ?? null,
                        ],
                    ];
                }

                return [
                    'success' => false,
                    'message' => $json['Message'] ?? 'Data not found. Please check the App No.',
                ];
            }
        }

        if ($block && $block->name === 'Down Town') {
            if ($request->is_open == '4' && $request->merging_type == '1') {
                $response = \Illuminate\Support\Facades\Http::withHeaders([
                    'Content-Type' => 'application/json',
                    'token' => config('services.mapserver.token')
                ])->get(config('services.mapserver.base_url') . '/get-dt-open-awami-green', [
                    'reg_no' => $request->reg_no
                ]);
                return $response->json() ?? [];
            }
            if ($request->is_open == '4' && $request->merging_type == '2') {
                $response = \Illuminate\Support\Facades\Http::withHeaders([
                    'Content-Type' => 'application/json',
                    'token' => config('services.mapserver.token')
                ])->get(config('services.mapserver.base_url') . '/get-dt-open-sector-a', [
                    'reg_no' => $request->reg_no
                ]);
                return $response->json() ?? [];
            }
            if ($request->is_open == '4' && $request->merging_type == '3') {
                $response = \Illuminate\Support\Facades\Http::withHeaders([
                    'Content-Type' => 'application/json',
                    'token' => config('services.mapserver.token')
                ])->get(config('services.mapserver.base_url') . '/get-down-town-com-six', [
                    'reg_no' => $request->reg_no
                ]);
                return $response->json() ?? [];
            }
        }

        // dd($request->all());
        if ($request->is_open == '3') {
            // Form Search
            $form = \App\Models\Form::where('inv_reg_no', $request->reg_no)
                ->where('society_id', $request->society_id)
                ->first();
            // dd($form);
            if ($form) {
                return [
                    'success' => true,
                    'data' => [
                        'reg_no' => $form->inv_reg_no,
                        'security_code' => null,
                        'plot_size_title' => $form->size,
                        'member_name' => $form->client_name,
                        'client_cnic' => $form->client_cnic,
                        'plot_type_title' => $form->reg_type ?? $form->form_type,
                        'payment_plan_plot_price' => $form->plot_price,
                        'payment_plan_id' => $form->payment_plan_id,
                        'payment_plan_down_payment' => $form->down_payment,
                        'legder_down_payment' => $form->down_payment,
                        'legder_plot_price' => $form->plot_price,
                        'sum_payment' => 0,
                        'received_downpayment' => 0,
                    ]
                ];
            }

            return [
                'success' => false,
                'message' => 'Data not found in Form. Please check the App No.'
            ];
        }

        if ($request->is_open == '2') {
            // Invoice/Open Search
            $invoice = \App\Models\Invoice::where('reg_no', $request->reg_no)
                ->where('society_id', $request->society_id)
                ->first();
            if ($invoice) {
                return [
                    'success' => true,
                    'data' => [
                        'reg_no' => $invoice->reg_no,
                        'security_code' => $invoice->security_code,
                        'plot_size_title' => $invoice->size,
                        'member_name' => $invoice->client_name,
                        'client_cnic' => $invoice->client_cnic,
                        'plot_type_title' => $invoice->plot_type,
                        'payment_plan_plot_price' => $invoice->payment_plan_plot_price,
                        'payment_plan_id' => $invoice->payment_plan_live_id,
                        'payment_plan_down_payment' => $invoice->payment_plan_down_payment,
                        'legder_down_payment' => $invoice->legder_down_payment,
                        'legder_plot_price' => $invoice->legder_plot_price,
                        'sum_payment' => $invoice->sum_payment,
                        'received_downpayment' => $invoice->received_downpayment,
                    ]
                ];
            }

            return [
                'success' => false,
                'message' => 'Data not found in Invoice. Please check the App No.'
            ];
        }

        // By-Name Search (Third Party API)
        $response = \Illuminate\Support\Facades\Http::withHeaders([
            'Content-Type' => 'application/json',
            'token' => config('services.awamigreen.token')
        ])->get(config('services.awamigreen.base_url') . '/mergerinvnew/merger-open-byname-file', [
            'reg_no' => $request->reg_no,
            'society_id' => $request->society_id,
            // 'society_id' => 14,
            'is_open' => $request->is_open
        ]);

        return $response->json() ?? [];
    }

    public function fetchMergeToData(Request $request)
    {
        $request->validate([
            'reg_no' => 'required'
        ]);

        if ($request->has('society_id')) {
            $block = \App\Models\Block::find($request->society_id);
            if ($block && $block->name === 'Down Town') {
                if ($request->is_open == '4' && $request->merging_type == '3') {
                    $response = \Illuminate\Support\Facades\Http::withHeaders([
                        'Content-Type' => 'application/json',
                        'token' => config('services.mapserver.token')
                    ])->get(config('services.mapserver.base_url') . '/get-down-town-com-six-cancel', [
                        'reg_no' => $request->reg_no
                    ]);
                    return $response->json();
                }
            }
        }

        $response = \Illuminate\Support\Facades\Http::withHeaders([
            'Content-Type' => 'application/json',
            'token' => config('services.awamigreen.token', '')
        ])->get(config('services.awamigreen.base_url') . '/mergerinvnew/get-open-data-reg', [
            'reg_no' => $request->reg_no
        ]);

        return $response->json();
    }
}
