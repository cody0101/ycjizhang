<?php

namespace App\Models;

use Dcat\Admin\Traits\HasDateTimeFormatter;

use Illuminate\Database\Eloquent\Model;

class MessageRecord extends Model
{
	use HasDateTimeFormatter;
    protected $table = 'message_record';
    protected $fillable = [
        'message_id',
        'chat_id',
        'content',
        'tg_id',
        'status',
        'photo',
    ];
    public function user()
    {
        return $this->hasOne(TgUser::class,'tg_id','tg_id');
    }
    public function chat()
    {
        return $this->hasOne(TgGroup::class,'chat_id','chat_id');
    }

}
