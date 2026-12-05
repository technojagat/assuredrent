<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// add/update by tanmay das 01-08-26: immutable audit record -- `label` is a snapshot
// copied from RequiredDocument at acknowledgment time, not a live lookup, so admin
// edits to the master checklist never rewrite what a landlord/tenant already agreed to.
class RequiredDocumentAcknowledgment extends Model
{
    protected $fillable = [
        'required_document_id',
        'context',
        'label',
        'description',
        'acknowledged_at',
    ];

    protected $casts = [
        'acknowledged_at' => 'datetime',
    ];

    public function acknowledgable()
    {
        return $this->morphTo();
    }

    public function requiredDocument()
    {
        return $this->belongsTo(RequiredDocument::class);
    }
}
