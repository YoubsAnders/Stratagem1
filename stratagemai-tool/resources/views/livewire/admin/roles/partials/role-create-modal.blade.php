@if($showCreateModal)
<div class="modal-backdrop-right" wire:click="closeModals"></div>
  <div class="modal-right-slide show" style="max-width: 700px; width: 100%;">
      <div class="modal-header">
          <div>
              <h5 class="modal-title" id="createRoleModalLabel">
                  <i class="fas fa-plus-circle me-2"></i>{{ __('admin.create_new_role') }}
              </h5>
              <p class="modal-subtitle mb-0">{{ __('admin.add_role_assign_permissions') }}</p>
          </div>
          <button type="button" class="btn-close" wire:click="closeModals" aria-label="{{ __('admin.close') }}"></button>
      </div>

      <div class="modal-body">
          <form wire:submit.prevent="createRole">
              <div class="mb-4">
                  <label for="roleName" class="form-label fw-semibold text-dark mb-2">{{ __('admin.role_name') }}</label>
                  <input type="text"
                      wire:model="roleName"
                      id="roleName"
                      class="form-control @error('roleName') is-invalid @enderror"
                      placeholder="{{ __('admin.role_name_placeholder') }}"
                      style="padding: 0.75rem 1rem; border-radius: 10px; border: 2px solid #e5e7eb; font-size: 0.95rem;">
                  @error('roleName')
                  <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
              </div>

              <div class="mb-4">
                  <div class="d-flex justify-content-between align-items-center mb-3">
                      <label class="form-label fw-semibold text-dark mb-0">{{ __('admin.permissions') }}</label>
                      <div class="btn-group" role="group">
                          <button type="button" class="btn btn-outline-primary btn-sm" wire:click="selectAllPermissions">
                              {{ __('common.select_all') }}
                          </button>
                          <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="clearAllPermissions">
                              {{ __('common.clear_all') }}
                          </button>
                      </div>
                  </div>

                  <div class="mb-3">
                      <div class="position-relative">
                          <input type="text"
                              wire:model.live.debounce.300ms="permissionSearch"
                              class="form-control ps-4"
                              placeholder="{{ __('admin.search_permissions') }}"
                              style="border-radius: 10px; border: 2px solid #e5e7eb; padding: 0.6rem 1rem;">
                      </div>
                  </div>

                  <div class="permissions-container" style="max-height: 400px; overflow-y: auto; border: 2px solid #e5e7eb; border-radius: 12px; background: #f8fafc;">
                      @foreach($permissions as $category => $categoryPermissions)
                      <div class="permission-category mb-3" style="border-bottom: 1px solid #e5e7eb; padding: 1rem;">
                          <div class="d-flex justify-content-between align-items-center mb-3">
                              <h6 class="fw-bold text-primary mb-0 d-flex align-items-center">
                                  <div class="category-badge me-2 px-2 py-1 rounded" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; font-size: 0.75rem;">
                                      {{ strtoupper(substr($category, 0, 1)) }}
                                  </div>
                                  {{ ucfirst($category) }}
                              </h6>
                              <div class="btn-group" role="group">
                                  <button type="button" class="btn btn-outline-primary btn-sm" wire:click="selectCategoryPermissions('{{ $category }}')">
                                      ✓
                                  </button>
                                  <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="clearCategoryPermissions('{{ $category }}')">
                                      ✕
                                  </button>
                              </div>
                          </div>
                          <div class="row g-2">
                              @foreach($categoryPermissions as $permission)
                              <div class="col-md-6 col-lg-4">
                                  <div class="permission-item p-2 rounded" style="background: white; border: 1px solid #e5e7eb; transition: all 0.2s;">
                                      <div class="form-check">
                                          <input class="form-check-input" type="checkbox"
                                              wire:model="selectedPermissions"
                                              value="{{ $permission->name }}"
                                              id="{{ $permission->name }}_create" {{-- Unique ID for create modal --}}
                                              style="border-radius: 6px; width: 1.1rem; height: 1.1rem;">
                                          <label class="form-check-label fw-medium text-dark" for="{{ $permission->name }}_create">
                                              {{ str_replace([$category . '.', '_'], ['', ' '], $permission->name) }}
                                          </label>
                                      </div>
                                  </div>
                              </div>
                              @endforeach
                          </div>
                      </div>
                      @endforeach
                  </div>

                  <div class="mt-3 p-3 bg-light rounded-3">
                      <div class="d-flex justify-content-between align-items-center">
                          <span class="fw-semibold text-dark">{{ __('admin.selected_permissions') }}</span>
                          <span class="badge bg-primary px-3 py-2" style="font-size: 0.9rem;">{{ count($selectedPermissions ?? []) }}</span>
                      </div>
                      @if(count($selectedPermissions ?? []) > 0)
                      <div class="mt-2">
                          @foreach($selectedPermissions as $permission)
                          <small class="badge bg-success bg-opacity-10 text-dark me-1 mb-1 px-2 py-1 text-muted">{{ $permission }}</small>
                          @endforeach
                      </div>
                      @else
                      <small class="text-muted">{{ __('admin.no_permissions_selected') }}</small>
                      @endif
                  </div>
              </div>
          </form>
      </div>

      <div class="modal-footer d-flex justify-content-between align-items-center">
          <button type="button" wire:click="closeModals" class="btn btn-light ">
              {{ __('app.cancel') }}
          </button>
          <button type="button" wire:click="createRole" class="btn btn-primary" wire:loading.attr="disabled">
              <span wire:loading.remove wire:target="createRole">
                  {{ __('admin.create_role') }}
              </span>
              <span wire:loading wire:target="createRole">
                  <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                  {{ __('admin.creating') }}
              </span>
          </button>
      </div>
  </div>
  @endif

  {{-- Edit Role Modal --}}
  @if($showEditModal)
  <div class="modal-backdrop-right" wire:click="closeModals"></div>
  <div class="modal-right-slide show" style="max-width: 700px; width: 100%;">
      <div class="modal-header">
          <div>
              <h5 class="modal-title" id="editRoleModalLabel">
                  {{ __('admin.edit_role') }}
              </h5>
              <p class="modal-subtitle mb-0">{{ __('admin.update_role_info_permissions') }}</p>
          </div>
          <button type="button" class="btn-close" wire:click="closeModals" aria-label="{{ __('admin.close') }}"></button>
      </div>

      <div class="modal-body">
          <form wire:submit.prevent="updateRole">
              <div class="mb-4">
                  <label for="editRoleName" class="form-label fw-semibold text-dark mb-2">{{ __('admin.role_name') }}</label>
                  <input type="text"
                      wire:model="roleName"
                      id="editRoleName"
                      class="form-control @error('roleName') is-invalid @enderror"
                      placeholder="{{ __('admin.role_name_placeholder') }}"
                      style="padding: 0.75rem 1rem; border-radius: 10px; border: 2px solid #e5e7eb; font-size: 0.95rem;">
                  @error('roleName')
                  <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
              </div>

              @if($editingRole)
              <div class="mb-4 p-3 bg-info bg-opacity-10 border border-info border-opacity-25 rounded-3">
                  <div class="d-flex align-items-center">
                      <div class="me-3 p-2 bg-info bg-opacity-20 rounded-circle">
                          <svg width="16" height="16" fill="currentColor" class="text-info" viewBox="0 0 24 24">
                              <path d="M13,9H11V7H13M13,17H11V11H13M12,2A10,10 0 0,0 2,12A10,10 0 0,0 12,22A10,10 0 0,0 22,12A10,10 0 0,0 12,2Z" />
                          </svg>
                      </div>
                      <div>
                          <div class="fw-semibold text-dark">{{ __('admin.currently_editing') }}: {{ $editingRole->name }}</div>
                          <small class="text-muted">{{ $editingRole->permissions->count() }} {{ __('admin.permissions_currently_assigned') }}</small>
                      </div>
                  </div>
              </div>
              @endif

              <div class="mb-4">
                  <div class="d-flex justify-content-between align-items-center mb-3">
                      <label class="form-label fw-semibold text-dark mb-0">{{ __('admin.permissions') }}</label>
                      <div class="btn-group" role="group">
                          <button type="button" class="btn btn-outline-primary btn-sm" wire:click="selectAllPermissions">
                              {{ __('common.select_all') }}
                          </button>
                          <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="clearAllPermissions">
                              {{ __('common.clear_all') }}
                          </button>
                      </div>
                  </div>

                  <div class="mb-3">
                      <div class="position-relative">
                          <input type="text"
                              wire:model.live.debounce.300ms="permissionSearch"
                              class="form-control ps-4"
                              placeholder="{{ __('admin.search_permissions') }}"
                              style="border-radius: 10px; border: 2px solid #e5e7eb; padding: 0.6rem 1rem;">
                      </div>
                  </div>

                  <div class="permissions-container" style="max-height: 400px; overflow-y: auto; border: 2px solid #e5e7eb; border-radius: 12px; background: #f8fafc;">
                      @foreach($permissions as $category => $categoryPermissions)
                      <div class="permission-category mb-3" style="border-bottom: 1px solid #e5e7eb; padding: 1rem;">
                          <div class="d-flex justify-content-between align-items-center mb-3">
                              <h6 class="fw-bold text-primary mb-0 d-flex align-items-center">
                                  <div class="category-badge me-2 px-2 py-1 rounded" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; font-size: 0.75rem;">
                                      {{ strtoupper(substr($category, 0, 1)) }}
                                  </div>
                                  {{ ucfirst($category) }}
                              </h6>
                              <div class="btn-group" role="group">
                                  <button type="button" class="btn btn-outline-primary btn-sm" wire:click="selectCategoryPermissions('{{ $category }}')">
                                      ✓
                                  </button>
                                  <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="clearCategoryPermissions('{{ $category }}')">
                                      ✕
                                  </button>
                              </div>
                          </div>
                          <div class="row g-2">
                              @foreach($categoryPermissions as $permission)
                              <div class="col-md-6 col-lg-4">
                                  <div class="permission-item p-2 rounded" style="background: white; border: 1px solid #e5e7eb; transition: all 0.2s;">
                                      <div class="form-check">
                                          <input class="form-check-input" type="checkbox"
                                              wire:model="selectedPermissions"
                                              value="{{ $permission->name }}"
                                              id="{{ $permission->name }}_edit" {{-- Unique ID for edit modal --}}>
                                          <label class="form-check-label fw-medium text-dark" for="{{ $permission->name }}_edit" style="font-size: 0.85rem; margin-left: 0.5rem;">
                                              {{ str_replace([$category . '.', '_'], ['', ' '], $permission->name) }}
                                          </label>
                                      </div>
                                  </div>
                              </div>
                              @endforeach
                          </div>
                      </div>
                      @endforeach
                  </div>

                  <div class="mt-3 p-3 bg-light rounded-3">
                      <div class="d-flex justify-content-between align-items-center">
                          <span class="fw-semibold text-dark">{{ __('admin.selected_permissions') }}</span>
                          <span class="badge bg-primary px-3 py-2" style="font-size: 0.9rem;">{{ count($selectedPermissions ?? []) }}</span>
                      </div>
                      @if(count($selectedPermissions ?? []) > 0)
                      <div class="mt-2">
                          @foreach($selectedPermissions as $permission)
                          <span class="badge bg-success bg-opacity-10 text-dark me-1 mb-1 px-2 py-1 text-muted">{{ $permission }}</span>
                          @endforeach
                      </div>
                      @else
                      <small class=" text-muted">{{ __('admin.no_permissions_selected') }}</small>
                              @endif
                      </div>
                  </div>
          </form>
      </div>

      <div class="modal-footer d-flex justify-content-between align-items-center">
          <button type="button" wire:click="closeModals" class="btn btn-light ">
              {{ __('app.cancel') }}
          </button>
          <button
              type="button"
              wire:click="updateRole"
              class="btn btn-primary"
              wire:loading.attr="disabled"
              wire:target="updateRole">

              <span wire:loading.remove wire:target="updateRole">
                  {{ __('admin.update_role') }}
              </span>
          </button>

      </div>
  </div>
  @endif