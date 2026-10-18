<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalWorkflowStep extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'approval_workflow_steps';

    protected $fillable = [
        'approval_workflow_id',
        'step_order',
        'role_name',
        'step_name',
        'deadline_hours',
        'is_required',
    ];

    protected function casts(): array
    {
        return [
            'step_order' => 'integer',
            'deadline_hours' => 'integer',
            'is_required' => 'boolean',
        ];
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'approval_workflow_id');
    }
}
