<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Competitor;
use Illuminate\Support\Facades\DB;

class ValidateCrawlerDataFormat extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'crawler:validate-data-format 
                            {--fix : Automatically fix format issues}
                            {--check-only : Only check for issues without fixing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Validate and optionally fix data format issues that could cause crawler problems';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔍 Scanning competitors for data format issues...');

        $competitors = Competitor::all();
        $issuesFound = 0;
        $issuesFixed = 0;

        foreach ($competitors as $competitor) {
            $issues = $this->checkCompetitorFormat($competitor);
            
            if (!empty($issues)) {
                $issuesFound++;
                $this->warn("\n⚠️  Issues found for competitor: {$competitor->name} (ID: {$competitor->id})");
                
                foreach ($issues as $field => $details) {
                    $this->error("   {$field}: {$details['issue']}");
                    
                    if ($this->option('fix') && !$this->option('check-only')) {
                        $this->fixFieldFormat($competitor, $field, $details);
                        $this->info("   ✅ Fixed {$field}");
                        $issuesFixed++;
                    } else {
                        $this->info("   💡 Suggested fix: {$details['fix']}");
                    }
                }
            }
        }

        if ($issuesFound === 0) {
            $this->info("\n✅ All competitor data is in correct format for crawler!");
        } else {
            $this->info("\n📊 Summary:");
            $this->info("   Issues found: {$issuesFound}");
            
            if ($this->option('fix')) {
                $this->info("   Issues fixed: {$issuesFixed}");
                $this->info("\n✅ Run the command again to verify all issues are resolved.");
            } else {
                $this->info("   Run with --fix to automatically resolve issues");
            }
        }

        return 0;
    }

    /**
     * Check a competitor for format issues
     */
    private function checkCompetitorFormat(Competitor $competitor): array
    {
        $issues = [];

        // Check key_products_services
        if (!empty($competitor->key_products_services)) {
            if (!is_array($competitor->key_products_services)) {
                $issues['key_products_services'] = [
                    'issue' => 'Field is not an array (crawler will split into characters)',
                    'fix' => 'Convert to array format',
                    'current_value' => $competitor->key_products_services
                ];
            } else {
                // Check for single character entries
                foreach ($competitor->key_products_services as $item) {
                    if (is_string($item) && strlen(trim($item)) === 1) {
                        $issues['key_products_services'] = [
                            'issue' => 'Contains single character entries that cause false positives',
                            'fix' => 'Remove single character entries',
                            'current_value' => $competitor->key_products_services
                        ];
                        break;
                    }
                }
            }
        }

        // Check key_personnel
        if (!empty($competitor->key_personnel)) {
            if (!is_array($competitor->key_personnel)) {
                $issues['key_personnel'] = [
                    'issue' => 'Field is not an array (crawler will split into characters)',
                    'fix' => 'Convert to array format',
                    'current_value' => $competitor->key_personnel
                ];
            } else {
                // Check for single character entries
                foreach ($competitor->key_personnel as $item) {
                    if (is_string($item) && strlen(trim($item)) === 1) {
                        $issues['key_personnel'] = [
                            'issue' => 'Contains single character entries that cause false positives',
                            'fix' => 'Remove single character entries',
                            'current_value' => $competitor->key_personnel
                        ];
                        break;
                    }
                }
            }
        }

        return $issues;
    }

    /**
     * Fix field format issues
     */
    private function fixFieldFormat(Competitor $competitor, string $field, array $details): void
    {
        $currentValue = $details['current_value'];

        if (!is_array($currentValue)) {
            // Convert string to array
            if (is_string($currentValue)) {
                $items = array_filter(array_map('trim', explode("\n", $currentValue)));
                $competitor->$field = array_values($items);
            } else {
                $competitor->$field = [];
            }
        } else {
            // Filter out single character entries
            $filtered = array_filter($currentValue, function($item) {
                return is_string($item) && strlen(trim($item)) > 1;
            });
            $competitor->$field = array_values($filtered);
        }

        $competitor->save();
    }
}
