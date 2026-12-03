<?php

namespace App\Models;

use Dcat\Admin\Traits\HasDateTimeFormatter;

use Illuminate\Database\Eloquent\Model;

class RenewLog extends Model
{
	use HasDateTimeFormatter;
    protected $table = 'renew_log';
    protected $fillable = [
        'tg_id',
        'old_time',
        'new_time',
        'amount',
        'remark',
    ];

    public function user()
    {
        return $this->hasOne(TgUser::class,'tg_id','tg_id');
    }
}
