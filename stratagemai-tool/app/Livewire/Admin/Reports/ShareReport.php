<?php

namespace App\Livewire\Admin\Reports;

use Livewire\Component;
use App\Models\Report;

class ShareReport extends Component
{
    public $reportId;
    public $email;
    public $message;
    public $permission = 'view';

    protected $listeners = ['loaadReport' => 'mount'];

    public function share()
    {
        $this->validate([
            'email' => 'required|email',
            'permission' => 'required|in:view,download',
        ]);

        // Implement sharing logic

        $this->dispatch('report-shared');
        $this->dispatch('close-modal');
    }

    public function render()
    {
        return view('livewire.admin.reports.share-report', [
            'report' => Report::find($this->reportId)
        ]);
    }
}
