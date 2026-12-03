<?php

namespace App\Admin\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TgBot;
use App\Models\TgGroup;

class TgGroupController extends Controller
{
    public function lists(){
        $list = TgGroup::query()->select(['chat_id as id','title as text'])->get();
        return response()->json($list);
    }
}
