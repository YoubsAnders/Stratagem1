{{-- Report Generator Modal --}}
<div>
    @if($showModal)
    <div class="modal-backdrop-right" wire:click="closeModal"></div>
    <div class="modal-right-slide show" style="max-width: 700px; width: 100%;">
        <div class="modal-header">
            <div>
                <h5 class="modal-title d-flex align-items-center gap-2">
                    <svg class="text-white" width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    {{ __('reports.generate_new_report') }}
                </h5>
                <p class="modal-subtitle mb-0">{{ __('reports.create_comprehensive_reports') }}</p>
            </div>
            <button type="button" class="btn-close" aria-label="{{ __('admin.close') }}" wire:click="closeModal">
                <svg xmlns="http://www.w3.org/2000/svg" class="text-white" width="34" height="34" fill="currentColor" viewBox="0 0 34 34" aria-hidden="true" focusable="false">
                    <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
                </svg>
            </button>
        </div>
        <div class="modal-body pb-4">
            <form wire:submit.prevent="generate">
                {{-- Report Basic Information --}}
                <div class="row g-3 mb-4">
                    <div class="col-md-12">
                        <label class="form-label small text-muted fw-medium">{{ __('reports.report_title') }}</label>
                        <input type="text" class="form-control" wire:model="title" placeholder="{{ __('reports.report_title_placeholder') }}" required>
                        @error('title') <div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-12">
                        <label class="form-label small text-muted fw-medium">{{ __('reports.description_optional') }}</label>
                        <textarea class="form-control" wire:model="description" rows="2" placeholder="{{ __('reports.description_placeholder') }}"></textarea>
                        @error('description') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>

                {{-- Report Configuration --}}
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label small text-muted fw-medium">{{ __('reports.report_type') }}</label>
                        <select class="form-select" wire:model="type" required>
                            <option value="executive_summary">{{ __('reports.executive_summary') }}</option>
                            <option value="competitive_analysis">{{ __('reports.competitive_analysis') }}</option>
                            <option value="sentiment_analysis">{{ __('reports.sentiment_analysis') }}</option>
                            <option value="trend_analysis">{{ __('reports.trend_analysis') }}</option>
                            <option value="keyword_performance">{{ __('reports.keyword_performance') }}</option>
                        </select>
                        @error('type') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small text-muted fw-medium">{{ __('reports.output_format') }}</label>
                        <select class="form-select" wire:model="format" required>
                            <option value="pdf">{{ __('reports.pdf') }}</option>
                            <option value="xlsx">{{ __('reports.xlsx') }}</option>
                            <option value="csv">{{ __('reports.csv') }}</option>
                            <option value="json">{{ __('reports.json') }}</option>
                        </select>
                        @error('format') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>

                {{-- Date Range --}}
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label small text-muted fw-medium">{{ __('reports.start_date') }}</label>
                        <input type="date" class="form-control" wire:model="periodStart" required>
                        @error('periodStart') <div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small text-muted fw-medium">{{ __('reports.end_date') }}</label>
                        <input type="date" class="form-control" wire:model="periodEnd" required>
                        @error('periodEnd') <div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                </div>

                {{-- Options --}}
                <div class="form-group mb-4">
                    <label class="form-label small text-muted fw-medium">{{ __('reports.report_options') }}</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="includeFilters" wire:model="includeFilters">
                        <label class="form-check-label" for="includeFilters">
                            {{ __('reports.include_current_filters') }}
                        </label>
                    </div>
                </div>

                {{-- Scheduling Options --}}
                <div class="form-group mb-4">
                    <label class="form-label small text-muted fw-medium">{{ __('reports.scheduling') }}</label>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="scheduleReport" wire:model="scheduleReport">
                        <label class="form-check-label" for="scheduleReport">
                            {{ __('reports.schedule_this_report') }}
                        </label>
                    </div>
                </div>

                @if($scheduleReport)
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label small text-muted fw-medium">{{ __('reports.schedule_frequency') }}</label>
                        <select class="form-select" wire:model="scheduleFrequency" required>
                            <option value="once">{{ __('reports.once') }}</option>
                            <option value="daily">{{ __('reports.daily') }}</option>
                            <option value="weekly">{{ __('reports.weekly') }}</option>
                            <option value="monthly">{{ __('reports.monthly') }}</option>
                        </select>
                        @error('scheduleFrequency') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label small text-muted fw-medium">{{ __('reports.schedule_date') }}</label>
                        <input type="date" class="form-control" wire:model="scheduleDate" required>
                        @error('scheduleDate') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label small text-muted fw-medium">{{ __('reports.schedule_time') }}</label>
                        <input type="time" class="form-control" wire:model="scheduleTime" required>
                        @error('scheduleTime') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>
                @endif

                {{-- Action Buttons --}}
            </form>
        </div>
        <div class="modal-footer">
            <div class="d-flex gap-2 mt-3 justify-content-end">
                <button type="button" class="btn btn-light mx-3" wire:click="closeModal">{{ __('reports.cancel') }}</button>
                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:click="generate">
                    <span wire:loading wire:target="generate" class="spinner-border spinner-border-sm me-1"></span>
                    {{ $scheduleReport ? __('reports.schedule_this_report') : __('reports.generate_report') }}
                </button>
            </div>
        </div>                {{-- Action Buttons --}}
            </form>
        </div> {{-- End modal-body --}}
        <div class="modal-footer">
            <div class="d-flex gap-2 mt-3 justify-content-end">
                <button type="button" class="btn btn-light mx-3" wire:click="closeModal">{{ __('reports.cancel') }}</button>
                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:click="generate">
                    <span wire:loading wire:target="generate" class="spinner-border spinner-border-sm me-1"></span>
                    {{ $scheduleReport ? __('reports.schedule_report') : __('reports.generate_now') }}
                </button>
            </div>
        </div> {{-- End modal-footer --}}
    </div>
    @endif
</div>