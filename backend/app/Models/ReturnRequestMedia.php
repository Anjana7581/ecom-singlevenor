<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturnRequestMedia extends Model
{
    protected $table = 'return_request_media';

    protected $fillable = [
        'return_request_id',
        'file_path',
        'original_name',
        'mime_type',
        'media_type',
        'file_size',
    ];

    public function returnRequest()
    {
        return $this->belongsTo(ReturnRequest::class);
    }
}
