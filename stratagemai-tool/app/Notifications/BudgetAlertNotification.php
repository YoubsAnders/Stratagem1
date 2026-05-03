<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BudgetAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private int $threshold;
    private array $budgetStatus;

    public function __construct(int $threshold, array $budgetStatus)
    {
        $this->threshold = $threshold;
        $this->budgetStatus = $budgetStatus;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $subject = "AI Budget Alert: {$this->threshold}% Used";
        $usage = number_format($this->budgetStatus['current_usage'], 2);
        $budget = number_format($this->budgetStatus['monthly_budget'], 2);
        $remaining = number_format($this->budgetStatus['remaining_budget'], 2);

        return (new MailMessage)
                    ->subject($subject)
                    ->line("Your AI service budget has reached {$this->threshold}% usage.")
                    ->line("Current Usage: \${$usage}")
                    ->line("Monthly Budget: \${$budget}")
                    ->line("Remaining: \${$remaining}")
                    ->line("Current Strategy: {$this->budgetStatus['strategy']}")
                    ->when($this->threshold >= 95, function ($mail) {
                        return $mail->line('⚠️ CRITICAL: AI services may be automatically restricted.')
                                   ->line('Consider increasing your monthly budget or reducing AI usage.');
                    })
                    ->when($this->threshold >= 80 && $this->threshold < 95, function ($mail) {
                        return $mail->line('⚡ WARNING: Approaching budget limit.')
                                   ->line('AI usage will be automatically optimized to stay within budget.');
                    })
                    ->action('View Budget Dashboard', url('/admin/ai-budget'))
                    ->line('Monitor your AI usage to ensure optimal cost management.');
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'ai_budget_alert',
            'threshold' => $this->threshold,
            'budget_status' => $this->budgetStatus,
            'message' => "AI budget has reached {$this->threshold}% usage",
            'action_required' => $this->threshold >= 95,
        ];
    }
}
