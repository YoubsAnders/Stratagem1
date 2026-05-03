<?php

namespace App\Livewire\CapturedData;

use App\Models\User;
use App\Models\Keyword;
use Livewire\Component;
use App\Models\Competitor;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use App\Models\SummarizationLog;
use App\Models\CapturedInformation;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Builder; // Import Builder for type hinting
use App\Services\AI\Contracts\Summarizer as AISummarizerContract;
use Illuminate\Support\Facades\RateLimiter;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

use Livewire\Attributes\Layout;

// Add the Service model if you haven't already
use App\Models\Service;

#[Layout('components.layouts.app')]
class SummarizationLogList extends Component
{
    use WithPagination, AuthorizesRequests;

    // --- Filters and Search ---
    public $search = '';
    public $dateRange = '30'; // Default: '30' days, 'all'
    public $perPage = 10;
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';

    public $filterEntityType = ''; // 'keyword', 'competitor', or '' for all
    public $filterEntityId = '';
    public $serviceFilter = ''; // Added service filter property

    public $keywords = [];
    public $competitors = [];
    public $services = []; // To hold service options for Super Admin

    // --- Stats Properties ---
    public $totalSummaries = 0;
    public $totalCost = 0.0;
    public $totalTokens = 0;
    public $avgProcessingTime = 0.0;

    // --- Modal Properties ---
    public $selectedLog = null;
    public $showSummaryModal = false;

    // --- AI Summarization Properties ---
    public $showAISummarizerModal = false;
    public $aiSummaryPrompt = '';
    public $aiSystemPrompt = 'summarization_system'; // Default system prompt
    public $aiPromptCategory = 'general'; // Default category
    public $aiQueryLanguage = 'en'; // Default language

    public $aiSummaryLength = 'medium';
    public $aiSummaryFormat = 'bullet_points';
    public $aiSummaryResult = null;
    public $isGeneratingAISummary = false;
    public $aiProcessingTime = 0;
    public $aiTokensUsed = 0;
    public $aiCostEstimate = 0.0;
    public $selectedDateFrom = null;
    public $selectedDateTo = null;
    public $selectedEntityType = 'keyword';
    public $selectedEntityIds = [];

    public array $aiLengthOptions = [
        'short' => 'Short (approx. 100-150 words)',
        'medium' => 'Medium (approx. 200-300 words)',
        'long' => 'Long (approx. 400-600 words)',
    ];

    public array $aiFormatOptions = [
        'bullet_points' => 'Bullet Points',
        'paragraph' => 'Paragraph',
        'executive_summary' => 'Executive Summary',
    ];

    public array $aiSystemPromptOptions = [];
    public array $aiPromptCategoryOptions = [];
    public array $aiLanguageOptions = [];

    protected $queryString = [
        'search' => ['except' => ''],
        'dateRange' => ['except' => '30'],
        'perPage' => ['except' => 10],
        'sortBy' => ['except' => 'created_at'],
        'sortDirection' => ['except' => 'desc'],
        'filterEntityType' => ['except' => ''],
        'filterEntityId' => ['except' => ''],
        'serviceFilter' => ['except' => ''], // Added to query string
    ];

    // --- Lifecycle Methods ---
    public function mount()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        // Populate keywords and competitors based on user role or service filter
        $this->keywords = Keyword::active()
            ->when(!$isSuperAdmin, fn($q) => $q->where('service_id', $user->service_id))
            ->orderBy('phrase')
            ->get(['id', 'phrase']);

        $this->competitors = Competitor::active()
            ->when(!$isSuperAdmin, fn($q) => $q->where('service_id', $user->service_id))
            ->orderBy('name')
            ->get(['id', 'name', 'relationship_type']);

        // Populate services if Super Admin
        if ($isSuperAdmin) {
            $this->services = Service::active()->orderBy('name')->get(['id', 'name']);
        }

        // Set default date range for AI summarization
        $this->selectedDateTo = Carbon::now()->format('Y-m-d');
        $this->selectedDateFrom = Carbon::now()->subDays(7)->format('Y-m-d');
        
        // Initialize AI summary prompt with translation
        $this->aiSummaryPrompt = __('admin.ai_summary_default_prompt');

        // Initialize translated options
        $this->aiLengthOptions = [
            'short' => __('admin.summary_length_short'),
            'medium' => __('admin.summary_length_medium'),
            'long' => __('admin.summary_length_long'),
        ];

        $this->aiFormatOptions = [
            'bullet_points' => __('admin.summary_format_bullet_points'),
            'paragraph' => __('admin.summary_format_paragraph'),
            'executive_summary' => __('admin.summary_format_executive'),
        ];

        // Initialize system prompt options
        $this->aiSystemPromptOptions = $this->getSystemPromptOptions();
        $this->aiPromptCategoryOptions = $this->getPromptCategoryOptions();
        $this->aiLanguageOptions = $this->getLanguageOptions();

        // Set default language to current app locale
        $this->aiQueryLanguage = app()->getLocale();
    }

    // --- Pagination Reset on Filter Update ---
    public function updated($propertyName)
    {
        // Reset page for all filter-related property updates
        if (in_array($propertyName, ['search', 'dateRange', 'perPage', 'filterEntityType', 'filterEntityId', 'serviceFilter'])) {
            $this->resetPage();

            // Re-fetch keywords and competitors if serviceFilter changes for Super Admin
            if ($propertyName === 'serviceFilter' && auth()->user()->hasRole('Super Admin')) {
                $this->keywords = Keyword::active()
                    ->when($this->serviceFilter, fn($q) => $q->where('service_id', $this->serviceFilter))
                    ->orderBy('phrase')
                    ->get(['id', 'phrase']);

                $this->competitors = Competitor::active()
                    ->when($this->serviceFilter, fn($q) => $q->where('service_id', $this->serviceFilter))
                    ->orderBy('name')
                    ->get(['id', 'name', 'relationship_type']);

                // Reset specific entity filter when service changes
                $this->filterEntityId = '';
            }
        }
    }

    // --- Sorting ---
    public function sortBy($field)
    {
        if ($this->sortBy === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $field;
            $this->sortDirection = 'asc';
        }
    }

    // --- Data Retrieval ---
    public function render()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        // Start with a base query
        $baseQuery = SummarizationLog::query();

        // Apply service filtering
        $baseQuery->when($this->serviceFilter && $isSuperAdmin, function ($q) {
            $q->where('service_id', $this->serviceFilter);
        })
            ->when(!$isSuperAdmin, function ($q) use ($user) {
                $q->where('service_id', $user->service_id);
            });

        // Apply filters to the base query
        $this->applyFilters($baseQuery);

        // --- Calculate Statistics for the currently filtered data ---
        $statsQuery = clone $baseQuery; // Clone the query before pagination
        $stats = $statsQuery->selectRaw('COUNT(*) as total_summaries')
            ->selectRaw('SUM(cost_estimate) as total_cost')
            ->selectRaw('SUM(tokens_used) as total_tokens')
            ->selectRaw('AVG(processing_time) as avg_processing_time')
            ->first();

        $this->totalSummaries = $stats->total_summaries ?? 0;
        $this->totalCost = round($stats->total_cost ?? 0.0, 4); // Round to 4 decimal places for cost
        $this->totalTokens = $stats->total_tokens ?? 0;
        $this->avgProcessingTime = round($stats->avg_processing_time ?? 0.0, 2); // Round to 2 decimal places

        // --- Fetch Paginated Logs ---
        $summarizationLogs = $baseQuery->orderBy($this->sortBy, $this->sortDirection)
            ->paginate($this->perPage);

        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => __('app.breadcrumb.captured_data'), 'url' => route('captured-data')],
            ['label' => __('app.breadcrumb.summarization_logs')],
        ];
        return view('livewire.captured-data.summarization-log-list', [
            'summarizationLogs' => $summarizationLogs,
            'isSuperAdmin' => $isSuperAdmin,
        ])->layout('components.layouts.app', [
            'breadcrumbs' => $breadcrumbs,
        ]);
    }

    /**
     * Applies filters to the given query builder instance.
     */
    protected function applyFilters(Builder $query)
    {
        // Apply Search Filter
        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('summary', 'like', '%' . $this->search . '%')
                    ->orWhere('prompt', 'like', '%' . $this->search . '%');
            });
        }

        // Apply Date Range Filter
        if ($this->dateRange !== 'all') {
            $days = (int)$this->dateRange;
            $query->where('created_at', '>=', now()->subDays($days));
        }

        // Apply Entity Filter (based on entities_involved JSON column)
        if (!empty($this->filterEntityType) && !empty($this->filterEntityId)) {
            $filterId = $this->filterEntityId; // Keep as string UUID

            $query->whereJsonContains('entities_involved', [
                ['id' => $filterId, 'type' => $this->filterEntityType]
            ]);
        } elseif (!empty($this->filterEntityType)) {
            // Filter by type only if specific ID is not provided
            $query->whereJsonContains('entities_involved', ['type' => $this->filterEntityType]);
        }
    }

    // --- Actions ---

    public function showSummaryDetails($logId)
    {
        $this->selectedLog = SummarizationLog::with('user')->find($logId);
        if ($this->selectedLog) {
            // Ensure the user is authorized to view this log (e.g., belongs to their service or they are Super Admin)
            $user = auth()->user();
            $isSuperAdmin = $user->hasRole('Super Admin');
            if (!$isSuperAdmin && $this->selectedLog->service_id !== $user->service_id) {
                session()->flash('error', __('admin.unauthorized_view_log'));
                $this->selectedLog = null; // Clear selected log
                return;
            }

            // Resolve actual names for entities_involved for display in modal
            $resolvedEntities = [];
            if ($this->selectedLog->entities_involved) {
                foreach ($this->selectedLog->entities_involved as $entity) {
                    if ($entity['type'] === 'keyword') {
                        $keyword = Keyword::find($entity['id']); // Fetch dynamically, not from pre-loaded properties, for accuracy
                        if ($keyword) {
                            $resolvedEntities[] = ['name' => $keyword->phrase, 'type' => 'Keyword'];
                        }
                    } elseif ($entity['type'] === 'competitor') {
                        $competitor = Competitor::find($entity['id']); // Fetch dynamically
                        if ($competitor) {
                            $resolvedEntities[] = ['name' => $competitor->name, 'type' => ucfirst($competitor->relationship_type)];
                        }
                    }
                }
            }
            $this->selectedLog->resolved_entities = $resolvedEntities; // Attach for display

            $this->showSummaryModal = true;
        }
    }

    public function closeSummaryModal()
    {
        $this->showSummaryModal = false;
        $this->selectedLog = null;
    }

    // --- AI Summarization Methods ---
    public function openAISummarizer()
    {
        $this->authorize('summarization_logs.create'); // Corrected permission
        $this->showAISummarizerModal = true;
        $this->resetAISummaryForm();
    }

    public function closeAISummarizer()
    {
        $this->showAISummarizerModal = false;
        $this->resetAISummaryForm();
    }

    protected function resetAISummaryForm()
    {
        $this->aiSummaryResult = null;
        $this->aiProcessingTime = 0;
        $this->aiTokensUsed = 0;
        $this->aiCostEstimate = 0.0;
        $this->selectedEntityIds = [];
        $this->selectedDateTo = Carbon::now()->format('Y-m-d');
        $this->selectedDateFrom = Carbon::now()->subDays(7)->format('Y-m-d');
        $this->aiSummaryPrompt = 'Provide a comprehensive summary highlighting the key points and trends from the captured data.';
        $this->aiSummaryLength = 'medium';
        $this->aiSummaryFormat = 'bullet_points';
        $this->resetValidation();
    }

    public function generateAISummary(AISummarizerContract $aiSummarizer)
    {
        $this->authorize('summarization_logs.create'); // Corrected permission

        $this->validate([
            'selectedEntityType' => 'required|in:keyword,competitor',
            'selectedEntityIds' => 'required|array|min:1',
            'selectedEntityIds.*' => 'required|string|uuid',
            'selectedDateFrom' => 'required|date',
            'selectedDateTo' => 'required|date|after_or_equal:selectedDateFrom',
            'aiSummaryPrompt' => 'required|string|max:500',
            'aiSummaryLength' => 'required|in:short,medium,long',
            'aiSummaryFormat' => 'required|in:bullet_points,paragraph,executive_summary',
        ]);

        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        $executed = RateLimiter::attempt(
            'ai-summarization:' . $user->id,
            5,
            function () use ($aiSummarizer, $user, $isSuperAdmin) {
                $this->isGeneratingAISummary = true;
                $this->aiSummaryResult = null;
                $this->aiTokensUsed = 0;
                $this->aiCostEstimate = 0.0;
                $startTime = microtime(true);

                try {
                    // Build query to get captured information
                    $query = CapturedInformation::query()
                        ->whereBetween('date_captured', [$this->selectedDateFrom, $this->selectedDateTo])
                        ->orderBy('date_captured', 'desc');

                    // Apply service filter to captured information
                    $query->when($this->serviceFilter && $isSuperAdmin, function ($q) {
                        $q->where('service_id', $this->serviceFilter);
                    })
                        ->when(!$isSuperAdmin, function ($q) use ($user) {
                            $q->where('service_id', $user->service_id);
                        });

                    if ($this->selectedEntityType === 'keyword') {
                        $query->where('monitorable_type', Keyword::class)
                            ->whereIn('monitorable_id', $this->selectedEntityIds);
                    } else { // Competitor
                        $query->where('monitorable_type', Competitor::class)
                            ->whereIn('monitorable_id', $this->selectedEntityIds);
                    }

                    $information = $query->get();

                    if ($information->isEmpty()) {
                        $this->addError('no_data', __('admin.no_data_found_adjust_filters'));
                        return;
                    }

                    // Extract the IDs of the captured information records used
                    $capturedInformationIds = $information->pluck('id')->toArray();

                    // Prepare content for summarization
                    $content = $this->prepareContentForSummarization($information);

                    $options = [
                        'length' => $this->aiSummaryLength,
                        'format' => $this->aiSummaryFormat,
                        'prompt_override' => $this->aiSummaryPrompt,
                        'system_prompt' => $this->aiSystemPrompt !== 'custom' ? $this->aiSystemPrompt : null,
                        'language' => $this->aiQueryLanguage,
                    ];

                    $summaryResult = $aiSummarizer->summarize($content, $options);

                    if (isset($summaryResult['error'])) {
                        $this->addError('api_error', __('admin.ai_summarization_failed', ['message' => $summaryResult['message']]));
                        Log::error('AI Summarization Service Error', ['error_details' => $summaryResult]);
                        return;
                    }

                    $this->aiSummaryResult = $summaryResult['summary'];
                    $this->aiTokensUsed = $summaryResult['tokens_used'];
                    $this->aiCostEstimate = $summaryResult['cost_estimate'];
                    $this->aiProcessingTime = round(microtime(true) - $startTime, 2);

                    // Save to summarization log
                    $entitiesInvolved = [];
                    foreach ($this->selectedEntityIds as $id) {
                        $entitiesInvolved[] = [
                            'id' => $id, // Keep as string UUID
                            'type' => $this->selectedEntityType,
                        ];
                    }

                    SummarizationLog::create([
                        'user_id' => $user->id,
                        'service_id' => $isSuperAdmin && $this->serviceFilter ? $this->serviceFilter : $user->service_id, // Store service_id
                        'entities_involved' => $entitiesInvolved,
                        'captured_information_ids' => $capturedInformationIds,
                        'date_from' => $this->selectedDateFrom,
                        'date_to' => $this->selectedDateTo,
                        'prompt' => $this->aiSummaryPrompt,
                        'length' => $this->aiSummaryLength,
                        'format' => $this->aiSummaryFormat,
                        'summary' => $this->aiSummaryResult,
                        'word_count' => str_word_count($this->aiSummaryResult),
                        'processing_time' => $this->aiProcessingTime,
                        'tokens_used' => $this->aiTokensUsed,
                        'cost_estimate' => $this->aiCostEstimate,
                    ]);

                    $this->dispatch('showToast', [
                        'message' => __('admin.ai_summary_generated_success'),
                        'type' => 'success'
                    ]);
                } catch (\Exception $e) {
                    Log::error('AI Summarization unexpected error: ' . $e->getMessage(), [
                        'user_id' => $user->id,
                        'entity_type' => $this->selectedEntityType,
                        'entity_ids' => $this->selectedEntityIds,
                        'date_from' => $this->selectedDateFrom,
                        'date_to' => $this->selectedDateTo,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                    $this->addError('exception', __('admin.summarization_unexpected_error'));
                } finally {
                    $this->isGeneratingAISummary = false;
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

            // Add Tags if available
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

            // Decide whether to use 'summary' or 'full_content'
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

    public function downloadAISummary()
    {
        if ($this->aiSummaryResult) {
            $this->dispatch('downloadSummary', $this->aiSummaryResult);
        } else {
            $this->dispatch('showToast', ['message' => __('admin.no_ai_summary_download'), 'type' => 'warning']);
        }
    }

    protected function getSystemPromptOptions(): array
    {
        $prompts = config('ai_services.prompts');
        $promptNames = __('admin.prompt_names');
        $categories = config('ai_services.prompt_categories');
        $options = [];

        // Get prompts for the selected category
        $categoryPrompts = $categories[$this->aiPromptCategory] ?? [];
        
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

    public function updatedAiPromptCategory()
    {
        // Update system prompt options when category changes
        $this->aiSystemPromptOptions = $this->getSystemPromptOptions();
        
        // Set default system prompt for the category
        $categories = config('ai_services.prompt_categories');
        $categoryPrompts = $categories[$this->aiPromptCategory] ?? [];
        $this->aiSystemPrompt = !empty($categoryPrompts) ? $categoryPrompts[0] : 'custom';
    }

    public function updatedAiSystemPrompt()
    {
        // No need to clear user prompt - user prompt should always be available
    }

    // Removed getCapturedDataProperty, getKeywordsProperty, getCompetitorsProperty, getSourcesProperty
    // as they seem to be remnants from the previous component.
    // If you intend for this component to also display/filter CapturedInformation directly,
    // you'll need to re-add those methods and their corresponding properties/filters.
    // However, based on the component name `SummarizationLogList`, it's primarily about logs.

    #[On('deleteLog')]
    public function deleteLog($logId)
    {
        // Authorization check
        if (!auth()->user()->can('summarization_logs.delete')) {
            session()->flash('error', __('admin.unauthorized_delete_logs'));
            return;
        }

        try {
            $log = SummarizationLog::find($logId);

            // Additional check: Super Admin can delete any, others can only delete their own service's logs
            if ($log) {
                $user = auth()->user();
                if (!$user->hasRole('Super Admin') && $log->service_id !== $user->service_id) {
                    session()->flash('error', __('admin.unauthorized_delete_log'));
                    return;
                }

                $log->delete();
                session()->flash('message', __('admin.summarization_log_deleted_success'));
                $this->resetPage(); // Refresh list after deletion
            } else {
                session()->flash('error', __('admin.summarization_log_not_found'));
            }
        } catch (\Exception $e) {
            session()->flash('error', 'Error deleting log: ' . $e->getMessage());
            Log::error('Error deleting summarization log: ' . $e->getMessage(), ['log_id' => $logId]);
        }
    }
}
