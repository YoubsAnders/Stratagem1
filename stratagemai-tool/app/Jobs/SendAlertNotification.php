<?php

namespace App\Jobs;

use App\Models\CapturedInformation;
use App\Models\Keyword;
use App\Models\Competitor;
use App\Models\User;
use App\Notifications\ContentCapturedAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class SendAlertNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    
    protected $capturedInformation;
    protected $monitorable;
    
    /**
     * The name of the queue the job should be sent to.
     *
     * @var string|null
     */
    public $queue = 'notifications';
    
    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;
    
    /**
     * The maximum number of seconds the job can run before timing out.
     *
     * @var int
     */
    public $timeout = 120;
    
    public function __construct(CapturedInformation $capturedInformation, $monitorable)
    {
        $this->capturedInformation = $capturedInformation;
        $this->monitorable = $monitorable;
    }
    
    public function handle()
    {
        try {
            // Get users who should receive alerts
            $users = $this->getAlertRecipients();
            
            if ($users->isEmpty()) {
                Log::info('No users to notify for alert', [
                    'captured_info_id' => $this->capturedInformation->id,
                    'monitorable_type' => get_class($this->monitorable),
                    'monitorable_id' => $this->monitorable->id
                ]);
                return;
            }
            
            // Send notification to all recipients
            Notification::send($users, new ContentCapturedAlert(
                $this->capturedInformation,
                $this->monitorable
            ));
            
            Log::info('Alert notification sent successfully', [
                'captured_info_id' => $this->capturedInformation->id,
                'monitorable_type' => get_class($this->monitorable),
                'monitorable_id' => $this->monitorable->id,
                'recipients_count' => $users->count()
            ]);
            
        } catch (\Exception $e) {
            Log::error('Failed to send alert notification: ' . $e->getMessage(), [
                'captured_info_id' => $this->capturedInformation->id,
                'monitorable_type' => get_class($this->monitorable),
                'monitorable_id' => $this->monitorable->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
    
    protected function getAlertRecipients()
    {
        // Get all active users who should receive alerts
        $users = User::where('is_active', true)->get();
        
        // Filter based on department or role if needed
        if ($this->monitorable instanceof Keyword) {
            // For keywords, notify users who have access to the keyword's category
            $category = $this->monitorable->category;
            if ($category && $category->department_id) {
                $users = $users->where('department_id', $category->department_id);
            }
        }
        
        if ($this->monitorable instanceof Competitor) {
            // For competitors, notify users who have access to the competitor's category
            $category = $this->monitorable->category;
            if ($category && $category->department_id) {
                $users = $users->where('department_id', $category->department_id);
            }
        }
        
        return $users;
    }
}
