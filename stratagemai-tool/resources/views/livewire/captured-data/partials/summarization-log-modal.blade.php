  {{-- The Summarization Log Details Modal --}}
  @if($showSummaryModal && $selectedLog)
  <div class="modal-backdrop-right" wire:click="closeSummaryModal"></div>
  <div class="modal-right-slide show position-fixed top-0 end-0 h-100 bg-white shadow-lg" style="max-width: 1000px; width: 100%; z-index: 1055;">

      <!-- Header -->
      <div class="modal-header bg-dark text-white p-4 border-bottom-0">
          <div class="flex-grow-1">
              <h5 class="modal-title d-flex align-items-center gap-2 mb-2 fs-5 fw-semibold">
                  <svg class="text-white" width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                  </svg>
                  {{ __('admin.summary_details') }} (ID: {{ $selectedLog->id }})
              </h5>
              <p class="text-white-50 mb-0 fs-6">{{ __('admin.detailed_view_ai_summary') }}</p>
          </div>
          <button type="button" class="btn-close" aria-label="{{ __('admin.close') }}" wire:click="closeSummaryModal">
              <svg xmlns="http://www.w3.org/2000/svg" class="text-white" width="34" height="34" fill="currentColor" viewBox="0 0 34 34" aria-hidden="true" focusable="false">
                  <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
              </svg>
          </button>
      </div>

      <!-- Scrollable Body -->
      <div class="modal-body p-0 overflow-auto" style="height: calc(100vh - 120px);">
          <div class="p-4">

              <!-- Overview Section -->
              <div class="row g-4 mb-5">
                  <div class="col-12">
                      <h6 class="text-uppercase text-muted fw-bold mb-3 fs-6 letter-spacing-wide">{{ __('admin.overview') }}</h6>
                  </div>
                  <div class="col-md-6">
                      <div class="border-start border-primary border-3 ps-3">
                          <label class="form-label text-muted fw-medium mb-1 small">{{ __('admin.generated_at') }}</label>
                          <p class="fw-bold mb-0 text-dark">{{ $selectedLog->created_at->format('M d, Y H:i:s') }}</p>
                      </div>
                  </div>
                  <div class="col-md-6">
                      <div class="border-start border-success border-3 ps-3">
                          <label class="form-label text-muted fw-medium mb-1 small">{{ __('admin.generated_by') }}</label>
                          <p class="fw-bold mb-0 text-dark">{{ $selectedLog->user->name ?? 'N/A' }}</p>
                      </div>
                  </div>
                  <div class="col-md-6">
                      <div class="border-start border-info border-3 ps-3">
                          <label class="form-label text-muted fw-medium mb-1 small">{{ __('admin.date_range_used') }}</label>
                          <p class="fw-bold mb-0 text-dark">{{ $selectedLog->date_from->format('M d, Y') }} to {{ $selectedLog->date_to->format('M d, Y') }}</p>
                      </div>
                  </div>
                  <div class="col-md-6">
                      <div class="border-start border-warning border-3 ps-3">
                          <label class="form-label text-muted fw-medium mb-1 small">Length / Format</label>
                          <p class="fw-bold mb-0 text-dark">{{ ucfirst($selectedLog->length) }} ({{ ucfirst(str_replace('_', ' ', $selectedLog->format)) }})</p>
                      </div>
                  </div>
              </div>

              <!-- Prompt Section -->
              <div class="mb-5">
                  <h6 class="text-uppercase text-muted fw-bold mb-3 fs-6">{{ __('admin.prompt_configuration') }}</h6>
                  <div class="card border-0 bg-light">
                      <div class="card-body p-4">
                          <label class="form-label text-muted fw-medium mb-2 small">{{ __('admin.prompt_used') }}</label>
                          <div class="bg-white p-3 rounded border text-break small" style="max-height: 150px; overflow-y: auto; font-family: 'Monaco', 'Consolas', monospace;">
                              {{ $selectedLog->prompt }}
                          </div>
                      </div>
                  </div>
              </div>

              <!-- Entities Section (Conditional) -->
              @if(!empty($selectedLog->entities_involved))
              <div class="mb-5">
                  <h6 class="text-uppercase text-muted fw-bold mb-3 fs-6">{{ __('admin.filtered_entities') }}</h6>
                  <div class="card border-0 bg-light">
                      <div class="card-body p-4">
                          <div class="row g-2">
                              @foreach($selectedLog->resolved_entities as $entity)
                              <div class="col-auto">
                                  @if(Str::lower($entity['type']) === 'keyword' || Str::lower($entity['type']) === 'competitor')
                                  <a href="{{ $entity['type'] === 'keyword' ? route('admin.keywords.management', ['search' => $entity['name']]) : route('admin.competitors.management', ['search' => $entity['name']]) }}" target="_blank" class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 fw-normal text-decoration-none hover-underline">
                                      <i class="fas fa-tag me-1"></i>
                                      {{ $entity['name'] }} <span class="text-primary-emphasis">({{ $entity['type'] }})</span>
                                  </a>
                                  @else
                                  <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 fw-normal">
                                      <i class="fas fa-tag me-1"></i>
                                      {{ $entity['name'] }} <span class="text-primary-emphasis">({{ $entity['type'] }})</span>
                                  </span>
                                  @endif
                              </div>
                              @endforeach
                          </div>
                      </div>
                  </div>
              </div>
              @endif

              <!-- Summary Content Section -->
              <div class="mb-5">
                  <div class="d-flex justify-content-between align-items-center mb-3">
                      <h6 class="text-uppercase text-muted fw-bold mb-0 fs-6">{{ __('admin.generated_summary') }}</h6>
                      <button type="button" class="btn btn-outline-primary btn-sm" onclick="copySummaryToClipboard()">
                          <i class="far fa-copy me-1"></i> {{ __('admin.copy_to_clipboard') }}
                      </button>
                  </div>
                  <div class="card border-0 shadow-sm">
                      <div class="card-body p-4" style="max-height: 400px; overflow-y: auto;">
                          <div class="lh-lg fs-6">
                              {!! nl2br(e($selectedLog->summary)) !!}
                          </div>
                      </div>
                  </div>
              </div>

              <!-- Source Records Section (Conditional) -->
              @if(!empty($selectedLog->captured_information_ids))
              @php
              $totalRecords = count($selectedLog->captured_information_ids);
              $displayRecords = array_slice($selectedLog->captured_information_ids, 0, 10);
              $hasMore = $totalRecords > 10;
              @endphp
              <div class="mb-5">
                  <h6 class="text-uppercase text-muted fw-bold mb-3 fs-6">
                      <i class="fas fa-database me-2"></i>{{ __('admin.source_records') }}
                      <span class="badge bg-secondary-subtle text-secondary ms-2 fs-7 fw-normal">{{ $totalRecords }} {{ __('admin.records') }}</span>
                  </h6>
                  <div class="card border-0 bg-light">
                      <div class="card-body p-4">
                          <div class="alert alert-info border-0 mb-3" role="alert">
                              <i class="fas fa-info-circle me-2"></i>
                              <strong>{{ __('admin.data_source') }}:</strong> {{ __('admin.data_source_note') }}
                          </div>
                          <div class="row g-2">
                              @foreach($displayRecords as $index => $infoId)
                              <div class="col-auto">
                                  {{-- Link to captured data management page, pre-filtering by ID --}}
                                  <a href="{{ route('captured-data', ['search' => $infoId]) }}" target="_blank" class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3 py-2 fw-normal position-relative text-decoration-none hover-underline">
                                      <i class="fas fa-file-alt me-1"></i>
                                      {{ __('admin.record') }} {{ $index + 1 }} (ID: {{ $infoId }})
                                  </a>
                              </div>
                              @endforeach
                              @if($hasMore)
                              <div class="col-auto">
                                  <a href="{{ route('captured-data') }}" target="_blank" class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-2 fw-normal text-decoration-none hover-underline">
                                      <i class="fas fa-ellipsis-h me-1"></i>
                                      +{{ $totalRecords - 10 }} {{ __('admin.more_records') }}
                                  </a>
                              </div>
                              @endif
                          </div>
                          <div class="mt-3 pt-3 border-top">
                              <small class="text-muted">
                                  <i class="fas fa-chart-line me-1"></i>
                                  @if($hasMore)
                                  {{ __('admin.showing_first_records', ['total' => $totalRecords, 'more' => $totalRecords - 10]) }}
                                  @else
                                  {{ __('admin.these_records_processed', ['total' => $totalRecords]) }}
                                  @endif
                              </small>
                          </div>
                      </div>
                  </div>
              </div>
              @endif

              <!-- Performance Metrics Section -->
              <div class="mb-4">
                  <h6 class="text-uppercase text-muted fw-bold mb-3 fs-6">{{ __('admin.performance_metrics') }}</h6>
                  <div class="row g-3">
                      <div class="col-md-3">
                          <div class="card border-0 bg-primary-subtle h-100">
                              <div class="card-body text-center p-3">
                                  <i class="fas fa-file-word text-primary fs-4 mb-2"></i>
                                  <h5 class="fw-bold text-primary mb-1">{{ $selectedLog->word_count }}</h5>
                                  <small class="text-muted fw-medium">{{ __('admin.words') }}</small>
                              </div>
                          </div>
                      </div>
                      <div class="col-md-3">
                          <div class="card border-0 bg-success-subtle h-100">
                              <div class="card-body text-center p-3">
                                  <i class="fas fa-coins text-success fs-4 mb-2"></i>
                                  <h5 class="fw-bold text-success mb-1">{{ number_format($selectedLog->tokens_used) }}</h5>
                                  <small class="text-muted fw-medium">{{ __('admin.total_tokens') }}</small>
                              </div>
                          </div>
                      </div>
                      <div class="col-md-3">
                          <div class="card border-0 bg-warning-subtle h-100">
                              <div class="card-body text-center p-3">
                                  <i class="fas fa-dollar-sign text-warning fs-4 mb-2"></i>
                                  <h5 class="fw-bold text-warning mb-1">${{ number_format($selectedLog->cost_estimate, 6) }}</h5>
                                  <small class="text-muted fw-medium">{{ __('admin.cost') }}</small>
                              </div>
                          </div>
                      </div>
                      <div class="col-md-3">
                          <div class="card border-0 bg-info-subtle h-100">
                              <div class="card-body text-center p-3">
                                  <i class="fas fa-clock text-info fs-4 mb-2"></i>
                                  <h5 class="fw-bold text-info mb-1">{{ $selectedLog->processing_time }}s</h5>
                                  <small class="text-muted fw-medium">{{ __('admin.processing') }}</small>
                              </div>
                          </div>
                      </div>
                  </div>
              </div>
          </div>
      </div>
  </div>
  @endif