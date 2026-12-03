<?php

namespace App\Admin\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MessageRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageRecordController extends Controller
{
    public function lists(Request $request){
        $chatId = $request->get('chat_id');
        $url = config('app.url');
        $messages = MessageRecord::query()->with(['user','chat'])->where('chat_id',$chatId)->orderBy('created_at', 'desc')->paginate(10);
        foreach ($messages as &$item){
            $item['photo'] = !empty($item['photo'])?$url.'/'.$item['photo']:'';
        }
        unset($item);
//        return $messages;
        return response()->json($messages);
    }
}
