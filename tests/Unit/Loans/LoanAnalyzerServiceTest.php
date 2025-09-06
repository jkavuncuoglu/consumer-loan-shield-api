<?php

declare(strict_types=1);

namespace Tests\Unit\Loans;

use App\Domain\Loans\LoanAnalyzerService;
use Tests\TestCase;

class LoanAnalyzerServiceTest extends TestCase
{
    private LoanAnalyzerService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new LoanAnalyzerService();
    }

    public function test_analyze_basic_loan_calculation(): void
    {
        $input = [
            'car_make' => 'Toyota',
            'car_model' => 'Camry',
            'car_year' => 2023,
            'car_trim' => 'LE',
            'loan_amount' => 30000.0,
            'down_payment' => 5000.0,
            'interest_rate' => 5.0,
            'loan_term_months' => 60,
            'trade_in_value' => 0.0,
            'kbb_value' => 28000.0,
        ];

        $result = $this->service->analyze($input);

        $this->assertArrayHasKey('car', $result);
        $this->assertArrayHasKey('inputs', $result);
        $this->assertArrayHasKey('calculations', $result);
        $this->assertArrayHasKey('amortization_schedule', $result);
        $this->assertArrayHasKey('graph', $result);
        $this->assertArrayHasKey('warnings', $result);

        // Verify car details
        $this->assertEquals('Toyota', $result['car']['make']);
        $this->assertEquals('Camry', $result['car']['model']);
        $this->assertEquals(2023, $result['car']['year']);
        $this->assertEquals('LE', $result['car']['trim']);

        // Verify inputs are properly processed
        $this->assertEquals(30000.0, $result['inputs']['loan_amount']);
        $this->assertEquals(5000.0, $result['inputs']['down_payment']);
        $this->assertEquals(5.0, $result['inputs']['interest_rate']);
        $this->assertEquals(60, $result['inputs']['loan_term_months']);

        // Verify calculations
        $this->assertEquals(25000.0, $result['calculations']['total_debt']); // 30000 - 5000
        $this->assertEquals(25000.0, $result['calculations']['principal_financed']);
        $this->assertGreaterThan(0, $result['calculations']['total_interest']);
        $this->assertIsFloat($result['calculations']['initial_ltv_percent']);

        // Verify amortization schedule structure
        $this->assertNotEmpty($result['amortization_schedule']);
        $firstPayment = $result['amortization_schedule'][0];
        $this->assertArrayHasKey('month', $firstPayment);
        $this->assertArrayHasKey('payment', $firstPayment);
        $this->assertArrayHasKey('interest', $firstPayment);
        $this->assertArrayHasKey('principal', $firstPayment);
        $this->assertArrayHasKey('balance', $firstPayment);
        $this->assertEquals(1, $firstPayment['month']);

        // Verify monthly payment is reasonable
        $this->assertGreaterThan(400, $result['inputs']['monthly_payment']);
        $this->assertLessThan(600, $result['inputs']['monthly_payment']);
    }

    public function test_analyze_with_custom_monthly_payment(): void
    {
        $input = [
            'car_make' => 'Honda',
            'car_model' => 'Civic',
            'car_year' => 2022,
            'loan_amount' => 25000.0,
            'down_payment' => 3000.0,
            'interest_rate' => 4.5,
            'loan_term_months' => 48,
            'monthly_payment' => 600.0,
            'kbb_value' => 23000.0,
        ];

        $result = $this->service->analyze($input);

        $this->assertEquals(600.0, $result['inputs']['monthly_payment']);
        $this->assertNotEmpty($result['amortization_schedule']);
        
        // Verify that with higher payment, loan pays off faster
        $lastPayment = end($result['amortization_schedule']);
        $this->assertLessThan(48, $lastPayment['month']);
    }

    public function test_analyze_with_negative_equity_trade_in(): void
    {
        $input = [
            'car_make' => 'Ford',
            'car_model' => 'F-150',
            'car_year' => 2021,
            'loan_amount' => 35000.0,
            'down_payment' => 2000.0,
            'interest_rate' => 6.0,
            'loan_term_months' => 72,
            'trade_in_value' => -5000.0, // Negative equity rolled in
            'kbb_value' => 32000.0,
        ];

        $result = $this->service->analyze($input);

        // Total debt should include rolled-in negative equity
        $expectedTotalDebt = 35000.0 + (-5000.0) - 2000.0; // 28000
        $this->assertEquals(28000.0, $result['calculations']['total_debt']);
        $this->assertEquals(28000.0, $result['calculations']['principal_financed']);
    }

    public function test_analyze_zero_interest_rate(): void
    {
        $input = [
            'car_make' => 'Tesla',
            'car_model' => 'Model 3',
            'car_year' => 2023,
            'loan_amount' => 40000.0,
            'down_payment' => 8000.0,
            'interest_rate' => 0.0,
            'loan_term_months' => 36,
            'kbb_value' => 38000.0,
        ];

        $result = $this->service->analyze($input);

        $this->assertEquals(0.0, $result['calculations']['total_interest']);
        
        // With 0% interest, monthly payment should be exactly principal / term
        $expectedPayment = 32000.0 / 36; // (40000 - 8000) / 36
        $this->assertEqualsWithDelta($expectedPayment, $result['inputs']['monthly_payment'], 0.01);

        // All payments should have zero interest
        foreach ($result['amortization_schedule'] as $payment) {
            $this->assertEquals(0.0, $payment['interest']);
        }
    }

    public function test_analyze_underwater_loan_warnings(): void
    {
        $input = [
            'car_make' => 'BMW',
            'car_model' => 'X5',
            'car_year' => 2020,
            'loan_amount' => 45000.0,
            'down_payment' => 1000.0,
            'interest_rate' => 7.5,
            'loan_term_months' => 84,
            'kbb_value' => 35000.0, // Car worth less than loan
        ];

        $result = $this->service->analyze($input);

        $this->assertTrue($result['warnings']['underwater_now']);
        $this->assertGreaterThan(100, $result['warnings']['ltv_now_percent']);
        $this->assertEquals('critical', $result['warnings']['ltv_warning_level']);
        $this->assertGreaterThan(0, $result['warnings']['underwater_amount_now']);
        $this->assertIsInt($result['warnings']['months_to_positive_equity']);
    }

    public function test_analyze_without_kbb_value(): void
    {
        $input = [
            'car_make' => 'Nissan',
            'car_model' => 'Altima',
            'car_year' => 2022,
            'loan_amount' => 28000.0,
            'down_payment' => 4000.0,
            'interest_rate' => 5.5,
            'loan_term_months' => 60,
        ];

        $result = $this->service->analyze($input);

        $this->assertNull($result['inputs']['kbb_value']);
        $this->assertNull($result['calculations']['initial_ltv_percent']);
        $this->assertNull($result['calculations']['compare_to_kbb']);
        $this->assertNull($result['graph']['car_values']);
        $this->assertFalse($result['warnings']['underwater_now']);
        $this->assertNull($result['warnings']['months_to_positive_equity']);
    }

    public function test_analyze_non_amortizing_loan(): void
    {
        $input = [
            'car_make' => 'Luxury',
            'car_model' => 'Car',
            'car_year' => 2023,
            'loan_amount' => 50000.0,
            'down_payment' => 0.0,
            'interest_rate' => 8.0,
            'loan_term_months' => 60,
            'monthly_payment' => 200.0, // Too low to cover interest
            'kbb_value' => 45000.0,
        ];

        $result = $this->service->analyze($input);

        $this->assertTrue($result['notes']['non_amortizing']);
        $this->assertNotEmpty($result['amortization_schedule']);
        
        // First payment should show principal payment of 0
        $firstPayment = $result['amortization_schedule'][0];
        $this->assertEquals(0.0, $firstPayment['principal']);
        $this->assertGreaterThan(200, $firstPayment['interest']); // Interest exceeds payment
    }

    public function test_analyze_with_mileage_impact(): void
    {
        $input = [
            'car_make' => 'Jeep',
            'car_model' => 'Wrangler',
            'car_year' => 2021,
            'car_trim' => 'Sport',
            'mileage' => 75000,
            'loan_amount' => 30000.0,
            'down_payment' => 3000.0,
            'interest_rate' => 6.5,
            'loan_term_months' => 60,
            'kbb_value' => 28000.0,
        ];

        $result = $this->service->analyze($input);

        $this->assertEquals(75000, $result['car']['mileage']);
        $this->assertNotEmpty($result['amortization_schedule']);
        $this->assertArrayHasKey('graph', $result);
        $this->assertNotNull($result['graph']['car_values']);
    }

    public function test_analyze_extra_payment_scenario(): void
    {
        $input = [
            'car_make' => 'Subaru',
            'car_model' => 'Outback',
            'car_year' => 2022,
            'loan_amount' => 32000.0,
            'down_payment' => 4000.0,
            'interest_rate' => 4.0,
            'loan_term_months' => 60,
            'kbb_value' => 30000.0,
        ];

        $result = $this->service->analyze($input);

        if ($result['warnings']['months_to_positive_equity'] !== null) {
            $this->assertIsInt($result['warnings']['extra_50_saves_months']);
            $this->assertGreaterThanOrEqual(0, $result['warnings']['extra_50_saves_months']);
        }
    }

    public function test_analyze_car_depreciation_model(): void
    {
        $input = [
            'car_make' => 'Mazda',
            'car_model' => 'CX-5',
            'car_year' => 2023,
            'loan_amount' => 30000.0,
            'down_payment' => 5000.0,
            'interest_rate' => 5.0,
            'loan_term_months' => 60,
            'kbb_value' => 28000.0,
        ];

        $result = $this->service->analyze($input);

        $carValues = $result['graph']['car_values'];
        $this->assertNotNull($carValues);
        $this->assertNotEmpty($carValues);
        $this->assertEquals(28000.0, $carValues[0]); // Initial value

        // Car should depreciate over time
        $this->assertLessThan($carValues[0], $carValues[12]); // After 12 months
        $this->assertLessThan($carValues[12], $carValues[24]); // After 24 months

        // Check depreciation is faster in early months
        $month1Depreciation = $carValues[0] - $carValues[1];
        $month25Depreciation = $carValues[24] - $carValues[25];
        $this->assertGreaterThan($month25Depreciation, $month1Depreciation);
    }

    public function test_analyze_months_depreciation_faster_than_principal(): void
    {
        $input = [
            'car_make' => 'Audi',
            'car_model' => 'A4',
            'car_year' => 2023,
            'loan_amount' => 40000.0,
            'down_payment' => 2000.0,
            'interest_rate' => 8.0, // Higher rate = more interest, less principal
            'loan_term_months' => 84, // Longer term = smaller principal payments
            'kbb_value' => 37000.0,
        ];

        $result = $this->service->analyze($input);

        $this->assertGreaterThanOrEqual(0, $result['warnings']['months_depreciation_faster']);
        $this->assertIsInt($result['warnings']['months_depreciation_faster']);
    }

    public function test_analyze_early_payoff_scenario(): void
    {
        $input = [
            'car_make' => 'Volkswagen',
            'car_model' => 'Jetta',
            'car_year' => 2022,
            'loan_amount' => 20000.0,
            'down_payment' => 5000.0,
            'interest_rate' => 3.0,
            'loan_term_months' => 60,
            'monthly_payment' => 1000.0, // Very high payment for early payoff
        ];

        $result = $this->service->analyze($input);

        $lastPayment = end($result['amortization_schedule']);
        $this->assertLessThan(60, $lastPayment['month']); // Should pay off early
        $this->assertLessThanOrEqual(0.01, $lastPayment['balance']); // Balance should be near zero
    }

    public function test_analyze_handles_string_numeric_inputs(): void
    {
        $input = [
            'car_make' => 'Hyundai',
            'car_model' => 'Elantra',
            'car_year' => '2023', // String year
            'loan_amount' => '25000.00', // String amount
            'down_payment' => '3000',
            'interest_rate' => '4.5',
            'loan_term_months' => '48',
            'mileage' => '15000',
            'kbb_value' => '24000.0',
        ];

        $result = $this->service->analyze($input);

        $this->assertEquals(2023, $result['car']['year']);
        $this->assertEquals(15000, $result['car']['mileage']);
        $this->assertEquals(25000.0, $result['inputs']['loan_amount']);
        $this->assertEquals(3000.0, $result['inputs']['down_payment']);
        $this->assertEquals(4.5, $result['inputs']['interest_rate']);
        $this->assertEquals(48, $result['inputs']['loan_term_months']);
    }
}