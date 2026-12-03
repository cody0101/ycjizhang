<?php

namespace App\Models;

use Dcat\Admin\Traits\HasDateTimeFormatter;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
	use HasDateTimeFormatter;
    protected $table = 'books';
    protected $fillable = [
        'type' ,
        'chat_id' ,
        'tg_id' ,
        'first_name' ,
        'last_name' ,
        'username' ,
        'amount' ,
        'status' ,
        'rate' ,
        'rate_money' ,
        'reply_username' ,
        'reply_first_name' ,
        'reply_last_name' ,
        'chat_admin_id' ,
        'order_id' ,
        'is_freeze' ,
        'reply_form_id' ,
        'unit' ,
        'remark' ,
        'message_id' ,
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
