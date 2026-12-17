<?php

namespace App\Observers;

use App\Models\ApplicationInfo;
use App\Models\ApplicationAudit;
use App\Enums\ApplicationStatus;
use Illuminate\Support\Facades\Auth;

class ApplicationInfoObserver
{
    /**
     * Static property to store changes during the request lifecycle.
     * Maps application_id => changed_fields
     */
    private static array $pendingChanges = [];

    /**
     * Handle the ApplicationInfo "created" event.
     * Logs the initial creation of an application.
     */
    public function created(ApplicationInfo $application): void
    {
        try {
            $userId = Auth::check() ? Auth::id() : null;
            
            ApplicationAudit::create([
                'application_info_id' => $application->id,
                'user_id' => $userId,
                'transaction' => 'created',
                'transaction_at' => now(),
                'seconds_since_previous' => null,
                'changed_fields' => null,
            ]);
            
            \Log::info('ApplicationInfoObserver: Application creation audit created', [
                'application_id' => $application->id,
                'user_id' => $userId,
            ]);
        } catch (\Exception $e) {
            \Log::error('ApplicationInfoObserver: Failed to create audit entry on application creation', [
                'application_id' => $application->id,
                'error' => $e->getMessage(),
                'code' => $e->getCode(),
            ]);
        }
    }

    /**
     * Handle the ApplicationInfo "updating" event.
     * Captures all changed fields before the update is persisted.
     */
    public function updating(ApplicationInfo $application): void
    {
        $changes = $application->getChanges();
        $dirty = $application->getDirty();
        
        \Log::debug('ApplicationInfoObserver: Updating event triggered', [
            'application_id' => $application->id,
            'changes_from_getChanges' => $changes,
            'dirty_attributes' => $dirty,
            'all_attributes' => $application->getAttributes(),
            'original_attributes' => $application->getOriginal(),
        ]);

        // Only track if there are actual changes (excluding timestamps)
        if (empty($dirty) || (count($dirty) === 1 && isset($dirty['updated_at']))) {
            \Log::debug('ApplicationInfoObserver: Skipping - no significant changes', [
                'application_id' => $application->id,
                'dirty_count' => count($dirty),
            ]);
            return;
        }

        $changedFields = [];
        foreach ($dirty as $field => $newValue) {
            // Skip timestamp fields as they're handled separately
            if (in_array($field, ['created_at', 'updated_at'])) {
                continue;
            }

            $oldValue = $application->getOriginal($field);
            
            // Store the field change
            $changedFields[$field] = [
                'old' => $oldValue,
                'new' => $newValue,
            ];
        }

        // Store changes in static property for use during audit logging
        if (!empty($changedFields)) {
            self::$pendingChanges[$application->id] = $changedFields;
            \Log::debug('ApplicationInfoObserver: Stored changed fields', [
                'application_id' => $application->id,
                'fields' => array_keys($changedFields),
                'changed_values' => $changedFields,
            ]);
        }
    }

    /**
     * Handle the ApplicationInfo "updated" event.
     * Logs the audit entry after update is persisted.
     */
    public function updated(ApplicationInfo $application): void
    {
        $changedFields = self::$pendingChanges[$application->id] ?? null;

        if ($changedFields) {
            try {
                $transaction = $this->determineTransactionType($changedFields);
                $userId = Auth::check() ? Auth::id() : null;
                
                $now = \now();
                $lastAudit = ApplicationAudit::where('application_info_id', $application->id)
                    ->orderBy('transaction_at', 'desc')
                    ->first();
                
                $secondsSincePrevious = null;
                if ($lastAudit) {
                    // Calculate seconds between timestamps as integer
                    $diff = $now->diff($lastAudit->transaction_at);
                    $secondsSincePrevious = (int) ($diff->s + ($diff->i * 60) + ($diff->h * 3600) + ($diff->d * 86400));
                }

                $audit = ApplicationAudit::create([
                    'application_info_id' => $application->id,
                    'user_id' => $userId,
                    'transaction' => $transaction,
                    'transaction_at' => $now,
                    'seconds_since_previous' => $secondsSincePrevious,
                    'changed_fields' => $changedFields,
                ]);

                \Log::info('ApplicationInfoObserver: Audit entry created', [
                    'audit_id' => $audit->id,
                    'application_id' => $application->id,
                    'transaction' => $transaction,
                    'user_id' => $userId,
                    'changed_fields' => array_keys($changedFields),
                    'seconds_since_previous' => $secondsSincePrevious,
                ]);

                unset(self::$pendingChanges[$application->id]);
            } catch (\Exception $e) {
                \Log::error('ApplicationInfoObserver: Failed to create audit entry on application update', [
                    'application_id' => $application->id,
                    'error' => $e->getMessage(),
                    'code' => $e->getCode(),
                ]);
            }
        }
    }

    /**
     * Determine the transaction type based on changed fields and status transitions.
     */
    private function determineTransactionType(array $changedFields): string
    {
        // Check for status changes first
        if (isset($changedFields['current_status'])) {
            $oldStatus = $changedFields['current_status']['old'];
            $newStatus = $changedFields['current_status']['new'];
            
            // Convert enums to their string values
            $oldStatusStr = $oldStatus instanceof ApplicationStatus ? $oldStatus->value : (string)$oldStatus;
            $newStatusStr = $newStatus instanceof ApplicationStatus ? $newStatus->value : (string)$newStatus;
            
            // Match on transition (old -> new)
            $transition = "{$oldStatusStr}->{$newStatusStr}";
            
            return match($transition) {
                'draft->gs_screening' => 'submitted',
                'gs_screening->draft' => 'withdrawn',
                'gs_screening->unit_review' => 'screening_passed',
                'gs_screening->gs_returned' => 'returned_for_missing_requirements',
                'unit_review->gs_final_review' => 'evaluated_by_gpmc',
                'gs_final_review->admitted' => 'admitted',
                'gs_final_review->denied' => 'denied_admission',
                'enrolled->admitted'       => 'rescinded_decision',
                'declined->admitted'       => 'rescinded_decision',
                'deferred->admitted'       => 'rescinded_decision',
                'defer_request->admitted'  => 'rescinded_decision',
                default => "status_changed_to_{$newStatusStr}",
            };
        }

        // Check for submission timestamp
        if (isset($changedFields['submitted_at'])) {
            $submitted = $changedFields['submitted_at']['new'];
            $wasSubmitted = $changedFields['submitted_at']['old'];
            return $submitted && !$wasSubmitted ? 'submitted' : 'updated';
        }

        // Default to 'updated' for other changes
        $primaryField = array_key_first($changedFields) ?? 'unknown';
        return "updated_{$primaryField}";
    }

    /**
     * Handle the ApplicationInfo "deleted" event.
     */
    public function deleted(ApplicationInfo $application): void
    {
        $application->unsearchable();
    }

    /**
     * Handle the ApplicationInfo "restored" event.
     */
    public function restored(ApplicationInfo $application): void
    {
        $application->searchable();
    }

    /**
     * Handle the ApplicationInfo "force deleted" event.
     */
    public function forceDeleted(ApplicationInfo $application): void
    {
        $application->unsearchable();
    }
}
