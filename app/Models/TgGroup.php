<?php

namespace App\Models;

use Dcat\Admin\Traits\HasDateTimeFormatter;

use Illuminate\Database\Eloquent\Model;

class TgGroup extends Model
{
	use HasDateTimeFormatter;
    protected $table = 'tg_group';
    protected $fillable = [
        'bot_id',
        'type',
        'chat_id',
        'username',
        'title',
        'status',
        'tg_id',
    ];
    public function bot()
    {
        return $this->hasOne(TgBot::class,'id','bot_id');
    }
    public function tguser()
    {
        return $this->hasOne(TgUser::class,'tg_id','tg_id');
    }
}
