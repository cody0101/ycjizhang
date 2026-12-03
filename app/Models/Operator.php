<?php

namespace App\Models;

use Dcat\Admin\Traits\HasDateTimeFormatter;

use Illuminate\Database\Eloquent\Model;

class Operator extends Model
{
	use HasDateTimeFormatter;
    protected $table = 'operator';
    protected $fillable = [
        'op_username',
        'tg_id',
        'chat_id',
    ];
    public function tguser()
    {
        return $this->hasOne(TgUser::class,'tg_id','tg_id');
    }
    public function opuser()
    {
        return $this->hasOne(TgUser::class,'username','op_username');
    }
    public function chat()
    {
        return $this->hasOne(TgGroup::class,'chat_id','chat_id');
    }
}
