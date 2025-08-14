<?php

namespace App\Domains\Loans\Http\Controllers;

use App\Domains\Loans\Http\Requests\AnalyzeRequest;
use App\Domains\Loans\LoanAnalyzerService;
use App\Domains\Garage\GarageService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class LoanAnalyzerController extends Controller
{
    public function __construct(private readonly LoanAnalyzerService $service)
    {
    }

    public function view(Request $request): Response
    {
        return Inertia::render('website/Analyze', [
            'result' => null,
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('application/tools/LoanAnalyzer', [
            'result' => null,
        ]);
    }

    public function store(AnalyzeRequest $request): Response|RedirectResponse
    {
        $validated = $request->validated();
        $result = $this->service->analyze($validated);

        // Optionally persist the analysis (simple JSON blob)
        try {
            DB::table('loan_analyses')->insert([
                'user_id' => Auth::id(),
                'inputs' => json_encode($validated, JSON_UNESCAPED_UNICODE),
                'result' => json_encode($result, JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // table may not exist yet or DB driver limitations, ignore persistence errors for UX
        }

        return Inertia::render('application/tools/LoanAnalyzer', [
            'result' => $result,
            'last_inputs' => $validated,
        ]);
    }
}
