<?php

namespace App\Models;

use Dcat\Admin\Traits\HasDateTimeFormatter;

use Illuminate\Database\Eloquent\Model;

class ChatRate extends Model
{
	use HasDateTimeFormatter;
    protected $table = 'chat_rate';
    protected $fillable = [
        'chat_id',
        'rate',
        'type',
    ];
    public function chat()
    {
        return $this->hasOne(TgGroup::class,'chat_id','chat_id');
    }
}
