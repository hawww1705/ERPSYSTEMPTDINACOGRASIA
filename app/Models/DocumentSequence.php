<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentSequence extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'include_period' => 'boolean',
        'current_number' => 'integer',
        'padding' => 'integer',
    ];

    public function previewNext(): string
    {
        $next = str_pad((string) ($this->current_number + 1), $this->padding, '0', STR_PAD_LEFT);
        if ($this->include_period) {
            return $this->prefix . now()->format('Ym') . '-' . $next;
        }
        return $this->prefix . $next;
    }
}
