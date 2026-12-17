<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationAudit extends Model
{
    use SoftDeletes;

    protected $table = 'application_audits';

    protected $fillable = [
        'application_info_id',
        'user_id',
        'transaction',
        'transaction_at',
        'seconds_since_previous',
        'changed_fields',
    ];

    protected $casts = [
        'transaction_at' => 'datetime',
        'changed_fields' => 'array',
    ];

    /**
     * Get the application info record associated with this audit entry.
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(ApplicationInfo::class, 'application_info_id');
    }

    /**
     * Get the user who performed this transaction.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
