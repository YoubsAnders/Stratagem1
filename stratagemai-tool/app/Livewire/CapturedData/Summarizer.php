<?php

namespace App\Livewire\CapturedData;

use Livewire\Component;
use App\Models\CapturedInformation;
use App\Models\Keyword; // Make sure Keyword model is imported
use App\Models\Competitor; // Make sure Competitor model is imported
use App\Models\SummarizationLog;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

use App\Services\AI\Contracts\Summarizer as AISummarizerContract;
use App\Services\AI\EnhancedAIAnalyzer;

class Summarizer extends Component
{
    use AuthorizesRequests;

    public $showSummarizerModal = false;
    public $entityType = 'keyword'; // This dictates 'App\Models\Keyword' or 'App\Models\Competitor'
    public $entityIds = []; // These are the IDs of the Keywords or Competitors

    public $allKeywords;
    public $allCompetitors;

    public $dateFrom;
    public $dateTo;
    public $dateRange = '7'; // Default to 7 days
    public $keywordSearch = '';
    public $competitorSearch = '';

    public $prompt = '';
    public $systemPrompt = 'summarization_system'; // Default system prompt
    public $promptCategory = 'general'; // Default category
    public $queryLanguage = 'en'; // Default language
    public $length = 'medium';
    public $format = 'bullet_points';
    public $summary;
    public $isGenerating = false;
    public $processingTime = 0;
    public $tokensUsed = 0;
    public $costEstimate = 0.0;
    public $analysisMetadata = [];

    public array $lengthOptions = [
        'short' => 'Short (approx. 100-150 words)',
        'medium' => 'Medium (approx. 200-300 words)',
        'long' => 'Long (approx. 400-600 words)',
    ];

    public array $formatOptions = [
        'bullet_points' => 'Bullet Points',
        'paragraph' => 'Paragraph',
        'executive_summary' => 'Executive Summary',
    ];

    public array $systemPromptOptions = [];
    public array $promptCategoryOptions = [];
    public array $languageOptions = [];

    protected $listeners = [
        'openSummarizer' => 'openSummarizer',
        'multiSelectSearchUpdated'
    ];

    protected AISummarizerContract $aiSummarizer;
    protected EnhancedAIAnalyzer $enhancedAnalyzer;

    public function boot(AISummarizerContract $aiSummarizer, EnhancedAIAnalyzer $enhancedAnalyzer)
    {
        $this->aiSummarizer = $aiSummarizer;
        $this->enhancedAnalyzer = $enhancedAnalyzer;
    }

    public function mount()
    {
        $this->authorize('captured_data.view');

        $this->dateTo = Carbon::now()->format('Y-m-d');
        $this->updateDateFromForRange();

        $this->allKeywords = Keyword::active()->orderBy('phrase')->get();
        $this->allCompetitors = Competitor::active()->orderBy('name')->get();

        // Initialize AI prompt with translated default text
        $this->prompt = __('admin.ai_summarizer_default_prompt');

        // Initialize translated options
        $this->lengthOptions = [
            'short' => __('admin.summary_length_short'),
            'medium' => __('admin.summary_length_medium'),
            'long' => __('admin.summary_length_long'),
        ];

        $this->formatOptions = [
            'bullet_points' => __('admin.summary_format_bullet_points'),
            'paragraph' => __('admin.summary_format_paragraph'),
            'executive_summary' => __('admin.summary_format_executive'),
        ];

        // Initialize system prompt options
        $this->systemPromptOptions = $this->getSystemPromptOptions();
        $this->promptCategoryOptions = $this->getPromptCategoryOptions();
        $this->languageOptions = $this->getLanguageOptions();

        // Set default language to current app locale
        $this->queryLanguage = app()->getLocale();

        $this->dispatch('optionsUpdated', $this->getCurrentOptions());
    }

    public function multiSelectSearchUpdated($search, $entityType)
    {
        if ($entityType === 'keyword') {
            $this->keywordSearch = $search;
        } elseif ($entityType === 'competitor') {
            $this->competitorSearch = $search;
        }
        $this->dispatch('optionsUpdated', $this->getCurrentOptions());
    }

    public function updatedDateRange()
    {
        if ($this->dateRange !== 'custom') {
            $this->dateTo = Carbon::now()->format('Y-m-d');
            $this->updateDateFromForRange();
        } else {
            if (empty($this->dateFrom)) {
                $this->dateFrom = Carbon::now()->subDays(30)->format('Y-m-d');
            }
            if (empty($this->dateTo)) {
                $this->dateTo = Carbon::now()->format('Y-m-d');
            }
        }
    }

    protected function updateDateFromForRange()
    {
        switch ($this->dateRange) {
            case '7':
                $this->dateFrom = Carbon::now()->subDays(7)->format('Y-m-d');
                break;
            case '30':
                $this->dateFrom = Carbon::now()->subDays(30)->format('Y-m-d');
                break;
            case '90':
                $this->dateFrom = Carbon::now()->subDays(90)->format('Y-m-d');
                break;
            case '365':
                $this->dateFrom = Carbon::now()->subDays(365)->format('Y-m-d');
                break;
            default:
                $this->dateFrom = Carbon::now()->subDays(7)->format('Y-m-d');
                break;
        }
    }

    public function rules()
    {
        return [
            'entityType' => 'required|in:keyword,competitor',
            'entityIds' => 'required|array|min:1',
            'entityIds.*' => 'required|string|uuid',
            'dateFrom' => [
                'required',
                'date',
                function ($attribute, $value, $fail) {
                    if ($this->dateTo) {
                        $from = Carbon::parse($value);
                        $to = Carbon::parse($this->dateTo);
                        if ($from->greaterThan($to)) {
                            $fail(__('admin.date_from_after_to_error'));
                        }
                        if ($from->diffInDays($to) > 365) {
                            $fail(__('admin.date_range_exceed_year_error'));
                        }
                    }
                }
            ],
            'dateTo' => 'required|date|after_or_equal:dateFrom',
            'prompt' => 'required|string|max:500',
            'length' => 'required|in:short,medium,long',
            'format' => 'required|in:bullet_points,paragraph,executive_summary',
        ];
    }

    public function openSummarizer()
    {
        $this->showSummarizerModal = true;
        if ($this->dateRange !== 'custom') {
            $this->dateTo = Carbon::now()->format('Y-m-d');
            $this->updateDateFromForRange();
        }
        $this->dispatch('optionsUpdated', $this->getCurrentOptions());
    }

    public function closeSummarizer()
    {
        $this->showSummarizerModal = false;
        $this->summary = null;
        $this->tokensUsed = 0;
        $this->costEstimate = 0.0;
        $this->analysisMetadata = [];
        $this->processingTime = 0;
        $this->resetValidation();
        $this->keywordSearch = '';
        $this->competitorSearch = '';
        $this->dateRange = '7';
        $this->dateTo = Carbon::now()->format('Y-m-d');
        $this->updateDateFromForRange();
    }

    public function updatedEntityType()
    {
        $this->entityIds = [];
        $this->resetValidation();
        $this->keywordSearch = '';
        $this->competitorSearch = '';
        $this->dispatch('optionsUpdated', $this->getCurrentOptions());
    }

    public function getCurrentOptions(): array
    {
        if ($this->entityType === 'keyword') {
            return $this->allKeywords
                ->filter(fn($keyword) => stripos($keyword->phrase, $this->keywordSearch) !== false)
                ->pluck('phrase', 'id')
                ->toArray();
        } else {
            return $this->allCompetitors
                ->filter(fn($competitor) => stripos($competitor->name, $this->competitorSearch) !== false)
                ->pluck('name', 'id')
                ->toArray();
        }
    }

    public function generateSummary()
    {
        $this->authorize('captured_data.create');

        $executed = RateLimiter::attempt(
            'summarization:' . auth()->id(),
            5,
            function () {
                $this->validate();
                $this->isGenerating = true;
                $this->summary = null;
                $this->tokensUsed = 0;
                $this->costEstimate = 0.0;
                $startTime = microtime(true);

                try {
                    $query = CapturedInformation::query()
                        ->whereBetween('date_captured', [$this->dateFrom, $this->dateTo])
                        ->orderBy('date_captured', 'desc');

                    if ($this->entityType === 'keyword') {
                        $query->where('monitorable_type', Keyword::class)
                            ->whereIn('monitorable_id', $this->entityIds);
                    } else { // entityType === 'competitor'
                        $query->where('monitorable_type', Competitor::class)
                            ->whereIn('monitorable_id', $this->entityIds);
                    }

                    $information = $query->get();

                    if ($information->isEmpty()) {
                        $this->addError('no_data', __('admin.no_data_found_adjust_filters'));
                        return;
                    }

                    // Extract the IDs of the captured information records used
                    $capturedInformationIds = $information->pluck('id')->toArray(); // <--- NEW LINE

                    $content = $this->prepareContentForSummarization($information);

                    $options = [
                        'length' => $this->length,
                        'format' => $this->format,
                        'prompt_override' => $this->prompt,
                        'system_prompt' => $this->systemPrompt !== 'custom' ? $this->systemPrompt : null,
                        'language' => $this->queryLanguage,
                    ];

                    // Use enhanced analyzer for better results
                    $summaryResult = $this->enhancedAnalyzer->analyzeData($information, $options);

                    // Handle validation errors from enhanced analyzer
                    if (isset($summaryResult['error']) && $summaryResult['error'] === true) {
                        $this->addError('data_validation', $summaryResult['message']);
                        if (!empty($summaryResult['suggestions'])) {
                            foreach ($summaryResult['suggestions'] as $suggestion) {
                                $this->addError('suggestion', "💡 " . $suggestion);
                            }
                        }
                        return;
                    }

                    if (isset($summaryResult['error'])) {
                        $this->addError('api_error', __('admin.ai_summarization_failed', ['message' => $summaryResult['message']]));
                        Log::error('AI Summarization Service Error', ['error_details' => $summaryResult]);
                        return;
                    }

                    $this->summary = $summaryResult['summary'];
                    $this->tokensUsed = $summaryResult['tokens_used'];
                    $this->costEstimate = $summaryResult['cost_estimate']; // This is the total cost from the AI service
                    $this->analysisMetadata = $summaryResult['analysis_metadata'] ?? [];
                    $this->processingTime = round(microtime(true) - $startTime, 2);

                    $entitiesInvolved = [];
                    foreach ($this->entityIds as $id) {
                        $entitiesInvolved[] = [
                            'id' => $id, // Keep as string UUID
                            'type' => $this->entityType,
                        ];
                    }

                    SummarizationLog::create([
                        'user_id' => auth()->id(),
                        'entities_involved' => $entitiesInvolved,
                        'captured_information_ids' => $capturedInformationIds, // <--- ADD THIS LINE
                        'date_from' => $this->dateFrom,
                        'date_to' => $this->dateTo,
                        'prompt' => $this->prompt,
                        'length' => $this->length,
                        'format' => $this->format,
                        'summary' => $this->summary,
                        'word_count' => str_word_count($this->summary),
                        'processing_time' => $this->processingTime,
                        'tokens_used' => $this->tokensUsed,
                        'cost_estimate' => $this->costEstimate,
                    ]);
                } catch (\Exception $e) {
                    Log::error('Summarization unexpected error: ' . $e->getMessage(), [
                        'user_id' => auth()->id(),
                        'entity_type' => $this->entityType,
                        'entity_ids' => $this->entityIds,
                        'date_from' => $this->dateFrom,
                        'date_to' => $this->dateTo,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                    $this->addError('exception', __('admin.summarization_unexpected_error'));
                } finally {
                    $this->isGenerating = false;
                }
            },
            60
        );

        if (!$executed) {
            $this->addError('rate_limit', __('admin.summarization_rate_limit_error'));
        }
    }

    /**
     * Prepares a concatenated string of information from multiple captured items
     * for summarization by the AI model.
     *
     * @param \Illuminate\Support\Collection|array $information A collection of items from the captured_information table.
     * Each item is expected to be an Eloquent model instance or an object.
     * @return string The combined content string for the LLM.
     */
    protected function prepareContentForSummarization($information): string
    {
        $contentStrings = [];

        foreach ($information as $item) {
            $itemContent = [];

            // Always include Date and Summary, as per original logic
            if (isset($item->date_captured)) {
                $itemContent[] = "Date: " . $item->date_captured->format('Y-m-d H:i');
            }

            // Add Title if available
            if (isset($item->title) && !empty($item->title)) {
                $itemContent[] = "Title: " . $item->title;
            }

            // Add Source Name and URL if available
            if (isset($item->source_name) && !empty($item->source_name)) {
                $itemContent[] = "Source: " . $item->source_name;
            }
            if (isset($item->source_url) && !empty($item->source_url)) {
                $itemContent[] = "URL: " . $item->source_url;
            }

            // Add Category if available
            if (isset($item->category) && !empty($item->category)) {
                $itemContent[] = "Category: " . $item->category;
            }

            // Add Tags if available (assuming comma-separated string or array that can be imploded)
            if (isset($item->tags) && !empty($item->tags)) {
                if (is_array($item->tags)) {
                    $itemContent[] = "Tags: " . implode(', ', $item->tags);
                } else {
                    $itemContent[] = "Tags: " . $item->tags;
                }
            }

            // Add Author if available
            if (isset($item->author) && !empty($item->author)) {
                $itemContent[] = "Author: " . $item->author;
            }

            // Decide whether to use 'summary' or 'full_content'.
            // If 'full_content' exists and is the primary text to be summarized, use it.
            // Otherwise, default to 'summary'.
            if (isset($item->full_content) && !empty($item->full_content)) {
                $itemContent[] = "Content: " . $item->full_content;
            } elseif (isset($item->summary) && !empty($item->summary)) {
                $itemContent[] = "Summary: " . $item->summary;
            }

            // Join all parts for this specific item
            $contentStrings[] = implode("\n", $itemContent);
        }

        // Use a clear separator between each item to help the LLM distinguish them
        return implode("\n\n--- ITEM SEPARATOR ---\n\n", $contentStrings);
    }

    public function downloadSummary()
    {
        if ($this->summary) {
            $this->dispatch('downloadSummary', $this->summary);
        } else {
            $this->dispatch('showToast', ['message' => __('admin.no_summary_to_download'), 'type' => 'warning']);
        }
    }

    protected function getSystemPromptOptions(): array
    {
        $prompts = config('ai_services.prompts');
        $promptNames = __('admin.prompt_names');
        $categories = config('ai_services.prompt_categories');
        $options = [];

        // Get prompts for the selected category
        $categoryPrompts = $categories[$this->promptCategory] ?? [];
        
        foreach ($categoryPrompts as $key) {
            if (isset($prompts[$key]) && isset($promptNames[$key])) {
                $options[$key] = $promptNames[$key];
            }
        }

        // Add custom option
        $options['custom'] = __('admin.custom_prompt');

        return $options;
    }

    protected function getPromptCategoryOptions(): array
    {
        $categoryNames = __('admin.prompt_categories');
        return $categoryNames;
    }

    protected function getLanguageOptions(): array
    {
        return [
            'en' => __('admin.language_english'),
            'fr' => __('admin.language_french'),
            'es' => __('admin.language_spanish'),
            'de' => __('admin.language_german'),
            'it' => __('admin.language_italian'),
            'pt' => __('admin.language_portuguese'),
            'ar' => __('admin.language_arabic'),
            'zh' => __('admin.language_chinese'),
            'ja' => __('admin.language_japanese'),
            'ko' => __('admin.language_korean'),
            'ru' => __('admin.language_russian'),
            'hi' => __('admin.language_hindi'),
        ];
    }

    public function updatedPromptCategory()
    {
        // Update system prompt options when category changes
        $this->systemPromptOptions = $this->getSystemPromptOptions();
        
        // Set default system prompt for the category
        $categories = config('ai_services.prompt_categories');
        $categoryPrompts = $categories[$this->promptCategory] ?? [];
        $this->systemPrompt = !empty($categoryPrompts) ? $categoryPrompts[0] : 'custom';
    }

    public function updatedSystemPrompt()
    {
        // No need to clear user prompt - user prompt should always be available
    }
}
