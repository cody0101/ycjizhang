<?php

namespace App\Models;

use App\Traits\DateTrait;

use Illuminate\Database\Eloquent\Model;

class TgUser extends Model
{
    use  DateTrait;
    protected $table = 'tg_users';
    protected $fillable = [
        'username',
        'first_name',
        'last_name',
        'tg_id',
        'balance',
        'status',
        'invite_user',
        'expire_time',
        'is_trial',
    ];
    public function invite()
    {
        return $this->hasOne(TgUser::class,'tg_id','invite_user');
    }
}



