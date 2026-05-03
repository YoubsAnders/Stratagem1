<?php

namespace App\Livewire\Components;

use App\Models\Alert;
use Livewire\Component;
use Illuminate\Support\Facades\Cache;

class AlertNotifications extends Component
{
    public int $unreadCount = 0;
    public array $unreadAlerts = [];

    public function mount(): void
    {
        $this->loadAlerts();
    }

    public function loadAlerts(): void
    {
        if (!auth()->check()) {
            return;
        }

        $user = auth()->user();
        
        // Get unread count
        $this->unreadCount = Alert::where('user_id', $user->id)
            ->unread()
            ->when(!$user->isSuperAdmin(), fn($q) => $q->where('service_id', $user->service_id))
            ->count();

        // Get recent unread alerts (last 10)
        $this->unreadAlerts = Alert::where('user_id', $user->id)
            ->unread()
            ->when(!$user->isSuperAdmin(), fn($q) => $q->where('service_id', $user->service_id))
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn($alert) => [
                'id' => $alert->id,
                'title' => $alert->title,
                'message' => $alert->message,
                'priority' => $alert->priority,
                'alert_type' => $alert->alert_type,
                'created_at' => $alert->created_at->diffForHumans(),
            ])->toArray();
    }

    public function markAlertAsRead(int $alertId): void
    {
        $alert = Alert::where('user_id', auth()->user()->id)->find($alertId);
        if ($alert) {
            $alert->markAsRead();
            $this->loadAlerts();
            
            // Dispatch event to update other components
            $this->dispatch('alertMarkedAsRead');
        }
    }

    public function markAllAlertsAsRead(): void
    {
        Alert::where('user_id', auth()->user()->id)
            ->unread()
            ->when(!auth()->user()->isSuperAdmin(), fn($q) => $q->where('service_id', auth()->user()->service_id))
            ->update(['is_read' => true]);

        $this->loadAlerts();
        
        // Dispatch event to update other components
        $this->dispatch('allAlertsMarkedAsRead');
    }

    public function render()
    {
        return view('livewire.components.alert-notifications');
    }
}
