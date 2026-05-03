<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\AIUsageLog;
use App\Notifications\BudgetAlertNotification;
use App\Models\User;

class AIBudgetManager
{
    private const CACHE_KEY_MONTHLY_USAGE = 'ai_monthly_usage';
    private const CACHE_TTL = 3600; // 1 hour

    private float $monthlyBudget;
    private float $maxCostPerAnalysis;
    private string $fallbackMode;
    private string $preferredModel;

    public function __construct()
    {
        $this->monthlyBudget = (float) config('ai_services.budget_controls.monthly_budget', 50.00);
        $this->maxCostPerAnalysis = (float) config('ai_services.budget_controls.cost_per_analysis', 0.10);
        $this->fallbackMode = config('ai_services.budget_controls.fallback_mode', 'template');
        $this->preferredModel = config('ai_services.budget_controls.preferred_model', 'gemini-1.5-flash');
    }

    /**
     * Check if we can afford the estimated cost
     */
    public function checkBudget(float $estimatedCost): bool
    {
        $currentUsage = $this->getCurrentMonthUsage();
        $remainingBudget = $this->monthlyBudget - $currentUsage;

        // Check against monthly budget
        if ($estimatedCost > $remainingBudget) {
            Log::warning('AI analysis request exceeds remaining monthly budget', [
                'estimated_cost' => $estimatedCost,
                'remaining_budget' => $remainingBudget,
                'monthly_budget' => $this->monthlyBudget
            ]);
            return false;
        }

        // Check against per-analysis limit
        if ($estimatedCost > $this->maxCostPerAnalysis) {
            Log::warning('AI analysis request exceeds per-analysis cost limit', [
                'estimated_cost' => $estimatedCost,
                'max_cost_per_analysis' => $this->maxCostPerAnalysis
            ]);
            return false;
        }

        return true;
    }

    /**
     * Get current month's AI usage cost
     */
    public function getCurrentMonthUsage(): float
    {
        $cacheKey = self::CACHE_KEY_MONTHLY_USAGE . '_' . date('Y_m');
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () {
            return DB::table('ai_usage_logs')
                ->whereYear('created_at', date('Y'))
                ->whereMonth('created_at', date('m'))
                ->sum('cost') ?? 0.0;
        });
    }

    /**
     * Log AI usage for tracking
     */
    public function logUsage(array $data): void
    {
        try {
            AIUsageLog::create([
                'model' => $data['model'] ?? 'unknown',
                'tokens_used' => $data['tokens_used'] ?? 0,
                'cost' => $data['cost'] ?? 0.0,
                'request_type' => $data['request_type'] ?? 'analysis',
                'user_id' => auth()->id(),
                'metadata' => json_encode($data['metadata'] ?? [])
            ]);

            // Clear cache to get fresh usage data
            $cacheKey = self::CACHE_KEY_MONTHLY_USAGE . '_' . date('Y_m');
            Cache::forget($cacheKey);

            // Check if we need to send budget alerts
            $this->checkBudgetAlerts();

        } catch (\Exception $e) {
            Log::error('Failed to log AI usage', [
                'error' => $e->getMessage(),
                'data' => $data
            ]);
        }
    }

    /**
     * Get the strategy to use based on budget status
     */
    public function getAnalysisStrategy(): string
    {
        $usage = $this->getCurrentMonthUsage();
        $budgetUsedPercentage = ($usage / $this->monthlyBudget) * 100;

        if ($budgetUsedPercentage >= 95) {
            return 'emergency_template'; // No AI, emergency mode
        } elseif ($budgetUsedPercentage >= 80) {
            return 'conservative_ai'; // Minimal AI usage
        } elseif ($budgetUsedPercentage >= 50) {
            return 'selective_ai'; // Smart AI usage
        } else {
            return 'full_ai'; // Normal AI usage
        }
    }

    /**
     * Estimate cost for a given analysis
     */
    public function estimateCost(array $data, string $model = null): float
    {
        $model = $model ?? $this->preferredModel;
        $inputTokens = $this->estimateTokens($data['input'] ?? '');
        $outputTokens = $this->estimateOutputTokens($data['analysis_type'] ?? 'basic');

        return $this->calculateCost($inputTokens, $outputTokens, $model);
    }

    /**
     * Get budget status information
     */
    public function getBudgetStatus(): array
    {
        $currentUsage = $this->getCurrentMonthUsage();
        $remainingBudget = $this->monthlyBudget - $currentUsage;
        $usagePercentage = ($currentUsage / $this->monthlyBudget) * 100;

        return [
            'monthly_budget' => $this->monthlyBudget,
            'current_usage' => $currentUsage,
            'remaining_budget' => max(0, $remainingBudget),
            'usage_percentage' => min(100, $usagePercentage),
            'status' => $this->getBudgetStatusColor($usagePercentage),
            'strategy' => $this->getAnalysisStrategy(),
            'days_remaining' => date('t') - date('j') + 1, // Days left in month
        ];
    }

    /**
     * Check if analysis should use AI based on priority and budget
     */
    public function shouldUseAI(array $criteria): bool
    {
        $strategy = $this->getAnalysisStrategy();

        switch ($strategy) {
            case 'emergency_template':
                return false;

            case 'conservative_ai':
                return ($criteria['priority'] ?? 'medium') === 'high' && 
                       ($criteria['data_quality'] ?? 0.5) > 0.8;

            case 'selective_ai':
                return ($criteria['priority'] ?? 'medium') !== 'low' && 
                       ($criteria['data_quality'] ?? 0.5) > 0.6;

            case 'full_ai':
            default:
                return true;
        }
    }

    /**
     * Get cost-optimized model recommendation
     */
    public function getOptimalModel(string $analysisType = 'basic'): string
    {
        $strategy = $this->getAnalysisStrategy();

        switch ($strategy) {
            case 'emergency_template':
                return 'template'; // No AI model

            case 'conservative_ai':
            case 'selective_ai':
                return 'gemini-1.5-flash'; // Cheapest option

            case 'full_ai':
            default:
                return match($analysisType) {
                    'complex', 'strategic' => 'gpt-4o-mini',
                    'summary', 'basic' => 'gemini-1.5-flash',
                    default => $this->preferredModel
                };
        }
    }

    /**
     * Private helper methods
     */
    private function estimateTokens(string $text): int
    {
        // Rough estimation: 1 token ≈ 4 characters
        return (int) ceil(strlen($text) / 4);
    }

    private function estimateOutputTokens(string $analysisType): int
    {
        return match($analysisType) {
            'summary' => 200,
            'basic' => 400,
            'detailed' => 800,
            'strategic' => 1200,
            default => 400
        };
    }

    private function calculateCost(int $inputTokens, int $outputTokens, string $model): float
    {
        // Use the same pricing logic as in your AI services
        switch ($model) {
            case 'gpt-4o-mini':
                return ($inputTokens * 0.00000015) + ($outputTokens * 0.0000006);
            
            case 'gemini-1.5-flash':
                return (($inputTokens + $outputTokens) / 1_000_000) * 0.35;
            
            case 'gpt-3.5-turbo':
                return ($inputTokens * 0.0000005) + ($outputTokens * 0.0000015);
            
            default:
                return 0.01; // Default estimate
        }
    }

    private function getBudgetStatusColor(float $percentage): string
    {
        if ($percentage >= 95) return 'red';
        if ($percentage >= 80) return 'yellow';
        if ($percentage >= 50) return 'orange';
        return 'green';
    }

    private function checkBudgetAlerts(): void
    {
        $status = $this->getBudgetStatus();
        $percentage = $status['usage_percentage'];

        // Send alerts at specific thresholds
        $alertThresholds = [50, 80, 95];
        
        foreach ($alertThresholds as $threshold) {
            if ($percentage >= $threshold && !$this->alertSentThisMonth($threshold)) {
                $this->sendBudgetAlert($threshold, $status);
                $this->markAlertSent($threshold);
            }
        }
    }

    private function alertSentThisMonth(int $threshold): bool
    {
        $cacheKey = "budget_alert_{$threshold}_" . date('Y_m');
        return Cache::has($cacheKey);
    }

    private function markAlertSent(int $threshold): void
    {
        $cacheKey = "budget_alert_{$threshold}_" . date('Y_m');
        $daysInMonth = date('t');
        $ttl = $daysInMonth * 24 * 3600; // Cache until end of month
        Cache::put($cacheKey, true, $ttl);
    }

    private function sendBudgetAlert(int $threshold, array $status): void
    {
        try {
            $admins = User::where('role', 'admin')->get();
            
            foreach ($admins as $admin) {
                $admin->notify(new BudgetAlertNotification($threshold, $status));
            }
            
            Log::info("Budget alert sent for {$threshold}% threshold", $status);
        } catch (\Exception $e) {
            Log::error('Failed to send budget alert', [
                'threshold' => $threshold,
                'error' => $e->getMessage()
            ]);
        }
    }
}
