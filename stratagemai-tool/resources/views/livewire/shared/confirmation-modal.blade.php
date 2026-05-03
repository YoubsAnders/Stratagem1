<?php

use Livewire\Volt\Component;

new class extends Component {
    public $title = '';
    public $message = '';
    public $confirmText = '';
    public $confirmClass = 'btn-danger';
    public $cancelText = '';
    public $cancelClass = 'btn-gray-300 text-white';
    public $iconClass = 'text-danger';
    public $iconPath = 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z';
    public $action = '';
    public $parameters = [];

    protected $listeners = ['showConfirmation'];

    public function showConfirmation(...$params)
    {
        $config = $params ?? [];

        $this->show($config);
    }

    public function show($config)
    {
        if (is_array($config)) {
            $this->title = $config[0] ?? __('Are you sure?');
            $this->message = $config[1] ?? __('You can\'t go back.!');
            $this->confirmText = $config[2] ?? __('Delete');
            $this->confirmClass = $config[3] ?? 'btn-danger';
            $this->cancelText = $config[4] ?? __('Cancel');
            $this->cancelClass = $config[5] ?? 'btn-light text-dark';
            $this->iconClass = $config[6] ?? 'text-danger';
            $this->iconPath = $config[7] ?? 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z';
            $this->action = $config[8] ?? '';
            $this->parameters = $config[9] ?? [];
        }

        $this->dispatch('show-modal');
    }

    public function confirm()
    {
        if ($this->action) {
            $this->dispatch($this->action, ...$this->parameters);
        }
        $this->dispatch('hide-modal');
    }
}; ?>

<div>
    <!-- Modal -->
    <div wire:ignore.self class="modal fade" id="ConfirmationModal" tabindex="-1" role="dialog" aria-labelledby="confirmationModal" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-body">
                    <div class="p-2 p-lg-3">
                        <div class="mb-2 mt-md-0 text-center">
                            <svg class="icon icon-xxl {{ $iconClass }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="{{ $iconPath }}"></path>
                            </svg>
                            <h3 class="mb-0 h3 fw-bolder">{{ $title }}</h3>
                            <p class="pt-2">{{ $message }}</p>
                        </div>
                        <div class="d-flex justify-content-center">
                            <button type="button" wire:click="confirm" class="btn {{ $confirmClass }} mx-3">
                                {{ $confirmText }}
                            </button>
                            <button type="button" class="btn {{ $cancelClass }}" data-bs-dismiss="modal">
                                {{ $cancelText }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('livewire:init', function() {
        Livewire.on('show-modal', function() {
            let modal = new bootstrap.Modal(document.getElementById('ConfirmationModal'));
            modal.show();
        });

        Livewire.on('hide-modal', function() {
            let modal = bootstrap.Modal.getInstance(document.getElementById('ConfirmationModal'));
            if (modal) {
                modal.hide();
            }
        });
    });
</script>