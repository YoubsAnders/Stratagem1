<div>
    @if($showSummarizerModal)
    <div class="modal-backdrop-right" wire:click="closeSummarizer"></div>
    <div class="modal-right-slide show" style="max-width: 1000px; width: 100%;">
        <div class="modal-header">
            <div>
                <h5 class="modal-title d-flex align-items-center gap-2">
                    <i class="fas fa-brain text-white"></i> {{ __('admin.ai_content_analyzer') }}
                </h5>
                <p class="modal-subtitle mb-0">{{ __('admin.generate_intelligent_analysis') }}</p>
            </div>
            <button type="button" class="btn-close" aria-label="Close" wire:click="closeSummarizer">
                <svg xmlns="http://www.w3.org/2000/svg" class="text-white" width="34" height="34" fill="currentColor" viewBox="0 0 34 34" aria-hidden="true" focusable="false">
                    <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
                </svg>
            </button>
        </div>
        <div class="modal-body">
            <form wire:submit.prevent="generateSummary">
                <div class="form-group mb-3">
                    <label class="form-label">{{ __('captured_data.entity_type') }}</label>
                    <select class="form-select" wire:model.live="entityType">
                        <option value="keyword">{{ __('app.keyword') }}</option>
                        <option value="competitor">{{ __('app.competitor') }}</option>
                    </select>
                </div>
                <div class="form-group mb-3">
                    <x-multi-select
                        wire-model="entityIds"
                        :options="$this->getCurrentOptions()"
                        :label="$entityType === 'keyword' ? __('captured_data.select_keywords') : __('captured_data.select_competitors')"
                        :placeholder="$entityType === 'keyword' ? __('captured_data.choose_keywords') : __('captured_data.choose_competitors')"
                        :search-placeholder="$entityType === 'keyword' ? __('captured_data.search_keywords') : __('captured_data.search_competitors')"
                        entity-type="{{ $entityType }}"
                        required />
                    @error('entityIds') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="form-group mb-3">
                    <div class="d-flex align-items-center justify-content-between gap-3 mt-2">
                        <label class="form-label">{{ __('captured_data.date_range_type') }}</label>
                        @if ($dateRange !== 'custom')
                        {{-- Display the automatically calculated range for fixed options --}}
                        <div class="d-flex align-items-between text-muted small gap-4">
                            <p class="mb-0 text-muted ">{{ __('captured_data.from_label') }}: <strong>{{ $dateFrom }}</strong></p>
                            <p class="mb-0 text-muted">{{ __('captured_data.to_label') }}: <strong>{{ $dateTo }}</strong></p>
                        </div>
                        @endif

                    </div>
                    <select class="form-select" wire:model.live="dateRange">
                        <option value="7">{{ __('captured_data.last_7_days') }}</option>
                        <option value="30">{{ __('captured_data.last_30_days') }}</option>
                        <option value="90">{{ __('captured_data.last_90_days') }}</option>
                        <option value="365">{{ __('captured_data.last_365_days') }}</option>
                        <option value="custom">{{ __('captured_data.custom_range') }}</option>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    @if ($dateRange === 'custom')
                    <div class="col-md-6">
                        <label class="form-label">{{ __('captured_data.from_date') }}</label>
                        <input type="date" class="form-control @error('dateFrom') is-invalid @enderror"
                            wire:model.live="dateFrom" max="{{ now()->format('Y-m-d') }}"> {{-- Use .live for responsiveness --}}
                        @error('dateFrom') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">{{ __('captured_data.to_date') }}</label>
                        <input type="date" class="form-control @error('dateTo') is-invalid @enderror"
                            wire:model.live="dateTo" max="{{ now()->format('Y-m-d') }}"> {{-- Use .live for responsiveness --}}
                        @error('dateTo') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                    @endif
                </div>
                <div class="row">
                    <div class="form-group col-md-4">
                        <label class="form-label">{{ __('captured_data.summary_length') }}</label>
                        <select class="form-select" wire:model="length">
                            @foreach($lengthOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="form-label">{{ __('captured_data.summary_format') }}</label>
                        <select class="form-select" wire:model="format">
                            @foreach($formatOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="form-label">{{ __('admin.query_language_selection') }}</label>
                        <select class="form-select" wire:model="queryLanguage">
                            @foreach($languageOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <!-- <div class="form-text">{{ __('admin.query_language_help') }}</div> -->
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label class="form-label">{{ __('admin.prompt_category_selection') }}</label>
                        <select class="form-select" wire:model.live="promptCategory">
                            @foreach($promptCategoryOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-9 form-group">
                        <label class="form-label">{{ __('admin.system_prompt_selection') }}</label>
                        <select class="form-select" wire:model.live="systemPrompt">
                            @foreach($systemPromptOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @if($systemPrompt !== 'custom')
                <div class="form-group">
                    <div class="alert alert-info ">
                        <h6 class="mb-1">{{ __('admin.selected_analysis_type') }}: {{ $systemPromptOptions[$systemPrompt] ?? '' }}</h6>
                        <small class="text-muted">{{ config('ai_services.prompts.' . $systemPrompt) }}</small>
                    </div>
                </div>
                @endif
                <div class="form-group mb-3">
                    <label class="form-label">
                        @if($systemPrompt === 'custom')
                        {{ __('admin.custom_prompt') }}
                        @else
                        {{ __('admin.user_prompt_label') }}
                        @endif
                    </label>
                    <textarea class="form-control @error('prompt') is-invalid @enderror"
                        rows="3" wire:model="prompt"
                        placeholder="@if($systemPrompt === 'custom'){{ __('admin.provide_specific_instructions_ai') }}@else{{ __('admin.user_prompt_help') }}@endif"></textarea>
                    @error('prompt') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    <div class="form-text">
                        @if($systemPrompt === 'custom')
                        {{ __('admin.custom_prompt_help') }}
                        @else
                        {{ __('admin.user_prompt_help') }}
                        @endif
                    </div>
                </div>
                @if($errors->any())
                <div class="alert alert-danger mt-3">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif
                <div class="d-flex justify-content-between align-items-center mt-4">
                    <button type="button" wire:click="closeSummarizer" class="btn btn-secondary">
                        {{ __('app.cancel') }}
                    </button>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                        @if($isGenerating)
                        <span class="d-flex align-items-center">
                            <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                            {{ __('admin.analyzing') }}
                        </span>
                        @else
                        {{ __('admin.generate_analysis') }}
                        @endif
                    </button>
                </div>
                @if($summary)
                <div class="mt-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0">{{ __('admin.generated_analysis') }}</h6>
                        <div class="text-muted small">
                            <i class="fas fa-clock me-1"></i> {{ $processingTime }}s |
                            <i class="fas fa-font me-1"></i> {{ str_word_count($summary) }} {{ __('captured_data.words') }}
                            @if ($tokensUsed)
                            | <i class="fas fa-microchip me-1"></i> {{ $tokensUsed }} {{ __('captured_data.tokens') }}
                            @endif
                            @if ($costEstimate > 0)
                            | <i class="fas fa-dollar-sign me-1"></i> {{ number_format($costEstimate, 6) }}
                            @endif
                        </div>
                    </div>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-0">
                            <div class="p-4" style="max-height: 400px; overflow-y: auto;">
                                <div class="prose max-w-none">
                                    {!! nl2br(e($summary)) !!}
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Analysis Metadata Dashboard -->
                    @include('livewire.captured-data.partials.analysis-metadata')
                    
                    <div class="d-flex gap-2 mt-3">
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="copyToClipboard()">
                            {{ __('admin.copy_analysis') }}
                        </button>
                        <button type="button" class="btn btn-outline-success btn-sm" wire:click="generateSummary" wire:loading.attr="disabled">
                            @if($isGenerating)
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                            {{ __('admin.regenerating_analysis') }}
                            @else
                            {{ __('admin.regenerate_analysis') }}
                            @endif
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm ms-auto" wire:click="downloadSummary">
                            {{ __('admin.download_analysis') }}
                        </button>
                    </div>
                </div>
                @endif
            </form>
        </div>
    </div>
    @endif
</div>

@push('scripts')
<script>
    function copyToClipboard() {
        const summaryText = @js($summary);
        navigator.clipboard.writeText(summaryText).then(() => {
            Livewire.dispatch('showToast', {
                message: '{{ __('admin.analysis_copied_clipboard') }}',
                type: 'success'
            });
        }).catch(() => {
            const textArea = document.createElement('textarea');
            textArea.value = summaryText;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);
            Livewire.dispatch('showToast', {
                message: 'Summary copied to clipboard!',
                type: 'success'
            });
        });
    }

    document.addEventListener('livewire:init', () => {
        Livewire.on('downloadSummary', (content) => {
            const blob = new Blob([content], {
                type: 'text/plain'
            });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'summary-' + new Date().toISOString().split('T')[0] + '.txt';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        });

        // IMPORTANT: Your x-multi-select component's JS needs to handle these events.
        // It should update its internal list of options when 'optionsUpdated' is received.
        // And it MUST dispatch 'multiSelectSearchUpdated' when its internal search input changes.
        Livewire.on('optionsUpdated', (options) => {
            // Example: If your x-multi-select is an Alpine component, it might update its data like this:
            // document.querySelectorAll('[x-data]').forEach(el => {
            //     if (el.__alpine && el.__alpine.$data.hasOwnProperty('options')) {
            //         el.__alpine.$data.options = Object.entries(options).map(([id, name]) => ({ id: parseInt(id), name: name }));
            //     }
            // });
            console.log('x-multi-select options updated via Livewire.on:', options);
        });
    });
</script>
@endpush