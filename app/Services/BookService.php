<?php

namespace App\Services;

use App\Models\Book;
use App\Models\ChatRate;
use App\Models\Operator;
use App\Models\TgGroup;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Attributes\ParseMode;

/**
 * author [@cody](https://t.me/cody0101)
 */
class BookService
{

    public static function getTotalSum($chatId,$lastData=0){
        $addSum = Book::query()->where('chat_id',$chatId)
            ->where('type',0)
            ->where('status',1)
            ->when($lastData==1,function ($query){
                $query->whereDate('created_at','<', Carbon::today());
            })
            ->select(DB::raw('SUM(COALESCE(amount, 0) - COALESCE(rate_money, 0)) as total_amount_minus_rate_money'))
            ->value('total_amount_minus_rate_money');
        $decSum = Book::query()->where('chat_id',$chatId)
            ->where('type',1)
            ->where('status',1)
            ->when($lastData==1,function ($query){
                $query->whereDate('created_at','<', Carbon::today());
            })
            ->select(DB::raw('SUM(COALESCE(amount, 0) + COALESCE(rate_money, 0)) as total_amount_minus_rate_money'))
            ->value('total_amount_minus_rate_money');

        return ['addSum'=>$addSum ,'decSum'=> $decSum];
    }
    public static function getTodaySum($chatId){
        $addSum = Book::query()->where('chat_id',$chatId)->where('type',0)->where('status',1)->whereDate('created_at', Carbon::today())->sum('amount');
        $addFee = Book::query()->where('chat_id',$chatId)->where('type',0)->where('status',1)->whereDate('created_at', Carbon::today())->sum('rate_money');
        $decSum = Book::query()->where('chat_id',$chatId)->where('type',1)->where('status',1)->whereDate('created_at', Carbon::today())->sum('amount');
        $decFee = Book::query()->where('chat_id',$chatId)->where('type',1)->where('status',1)->whereDate('created_at', Carbon::today())->sum('rate_money');

        return ['addSum'=>$addSum ,'decSum'=> $decSum,'addFee'=>$addFee,'decFee'=>$decFee];
    }
    public static function getTodayGroupSum(Nutgram $bot){
        $userId = $bot->userId();
        $adminTgId = Operator::query()->where('op_username',$bot->user()->username)->value('tg_id');
        if($adminTgId){
            $opUserIds[] = $adminTgId;
        }
        $opUserIds[] = $userId;
        $groupIds = TgGroup::query()->whereIn('tg_id',$opUserIds)->pluck('chat_id');
        $addSum = Book::query()->where('books.type',0)
            ->where('books.status',1)
            ->whereIn('books.chat_id',$groupIds)
            ->whereDate('books.created_at', Carbon::today())
            ->join('tg_group', 'books.chat_id', '=', 'tg_group.chat_id')
            ->select('tg_group.tag', DB::raw('SUM(books.amount) as total_amount'))
            ->groupBy('tg_group.tag')->get();

        $text = "入金统计：\n";
        foreach ($addSum as $addItem){
            if(empty($addItem['tag'])){
                continue;
            }
            $text .= "➖➖➖➖➖➖➖➖\n";
            $text .= "<b>{$addItem['tag']}： <code>{$addItem['total_amount']}</code></b>\n";
            $groupList = TgGroup::query()->whereIn('chat_id',$groupIds)->where('tag',$addItem['tag'])->get();
            foreach ($groupList as $group){
                $groupSum = Book::query()->where('chat_id',$group['chat_id'])
                    ->where('type',0)
                    ->where('status',1)
                    ->whereDate('created_at', Carbon::today())
                    ->sum('amount');
                $text .= "  {$group['title']}：<code>{$groupSum}</code>\n";
            }
        }
        try {
            $bot->sendMessage($text,['parse_mode' => ParseMode::HTML]);
        }catch (\Exception $e){
            Log::error($e);
        }
        $decSum = Book::query()->where('books.type',1)
            ->where('books.status',1)
            ->whereIn('books.chat_id',$groupIds)
            ->whereDate('books.created_at', Carbon::today())
            ->join('tg_group', 'books.chat_id', '=', 'tg_group.chat_id')
            ->select('tg_group.tag', DB::raw('SUM(books.amount) as total_amount'))
            ->groupBy('tg_group.tag')->get();
        $text2 = "\n出金统计：\n";
        foreach ($decSum as $decItem){
            if(empty($decItem['tag'])){
                continue;
            }
            $text2 .= "➖➖➖➖➖➖➖➖\n";
            $text2 .= "<b>{$decItem['tag']}： <code>{$decItem['total_amount']}</code></b>\n";
            $groupList2 = TgGroup::query()->whereIn('chat_id',$groupIds)->where('tag',$decItem['tag'])->get();
            foreach ($groupList2 as $group2){
                $groupSum2 = Book::query()->where('chat_id',$group2['chat_id'])
                    ->where('type',1)
                    ->where('status',1)
                    ->whereDate('created_at', Carbon::today())
                    ->sum('amount');
                $text2 .= "  {$group2['title']}：<code>{$groupSum2}</code>\n";
            }
        }

        try {
            $bot->sendMessage($text2,['parse_mode' => ParseMode::HTML]);
        }catch (\Exception $e){
            Log::error($e);
        }
        $yueSum = Book::query()
            ->where('books.status',1)
            ->whereIn('books.chat_id',$groupIds)
//            ->whereDate('books.created_at', Carbon::today())
            ->join('tg_group', 'books.chat_id', '=', 'tg_group.chat_id')
            ->select('tg_group.tag', DB::raw('SUM(books.amount) as total_amount'))
            ->groupBy('tg_group.tag')->get();
        $text3 = "\n余额统计：\n";

        foreach ($yueSum as $yueItem){
            if(empty($yueItem['tag'])){
                continue;
            }
            $text3 .= "➖➖➖➖➖➖➖➖\n";
            $text33 = "";
            //$text2 .= "<b>{$yueItem['tag']}： {$yueItem['total_amount']}</b>\n";
            $groupList3 = TgGroup::query()->whereIn('chat_id',$groupIds)->where('tag',$yueItem['tag'])->get();
            $total3 = 0;
            foreach ($groupList3 as $group3){
                $nowSumArr = self::getTotalSum($group3['chat_id']);
                $nowSum = round($nowSumArr['addSum'] - $nowSumArr['decSum'], 2);
                $total3 += $nowSum;
                $text33 .= "  {$group3['title']}：<code>{$nowSum}</code>\n";

            }
            $text3 .= "<b>{$yueItem['tag']}： <code>{$total3}</code></b>\n";
            $text3 .= $text33;
        }

        try {
            $bot->sendMessage($text3,['parse_mode' => ParseMode::HTML]);
        }catch (\Exception $e){
            Log::error($e);
        }
    }
    public static function getList($chatId,$type=0,$limit=0){
        $list = Book::query()->where('chat_id',$chatId)->where('status',1)->whereDate('created_at', Carbon::today())->where('type',$type)->orderBy('id','desc');

        if($limit>0){
            $list = $list->limit($limit);
        }

        $list = $list->get();
        if($list->isEmpty()){
            $list = [];
        }else{
            $list = $list->toArray();
        }
        $count = Book::query()->where('chat_id',$chatId)->where('status',1)->whereDate('created_at', Carbon::today())->where('type',$type)->count();

        return ['total'=>$count,'list'=>$list];
    }

    public static function getRate($chatId){
        $arrJson = Redis::get('rate_'.$chatId);
        if(!$arrJson){
            $list = ChatRate::query()->where('chat_id',$chatId)->get();
            $inRate = 0 ;
            $outRate = 0 ;
            $usdtRate = 0 ;
            foreach ($list as $item){
                if($item['type'] == 1){
                    $inRate = $item['rate'] ;
                }elseif($item['type'] == 2){
                    $outRate = $item['rate'] ;
                }else{
                    $usdtRate = $item['rate'] ;
                }
            }

//            if(!$inRate || !$outRate){
//                return false;
//            }
            Redis::setex('rate_'.$chatId,60,json_encode(['inRate'=>$inRate,'outRate'=>$outRate,'usdtRate'=>$usdtRate]));
            return ['inRate'=>$inRate,'outRate'=>$outRate,'usdtRate'=>$usdtRate];
        }else{
            $arr = json_decode($arrJson,true);
            return ['inRate'=>$arr['inRate'],'outRate'=>$arr['outRate'],'usdtRate'=>$arr['usdtRate']];
        }
    }

    public static function pushAmount(Nutgram $bot, $amount, $type,string $remark='',$manual=0)
    {
        $rateInfo = self::getRate($bot->chatId());
        if(!$rateInfo){
            $bot->sendMessage("请先设置入金和出金费率，命令：<code>设置入金费率3</code> 或 <code>设置出金费率3</code>",['parse_mode' => ParseMode::HTML]);
            return false;
        }
        if($manual==0){
            $rate = $type==0?$rateInfo['inRate']:$rateInfo['outRate'];
        }else{
            $rate = 0;
        }

        if(Book::query()->where('chat_id',$bot->chatId())->count() == 0){
            TgGroup::query()->where('chat_id',$bot->chatId())->whereNull('tg_id')->update(['tg_id'=>$bot->userId()]);
        }
        $usdtRate = $rateInfo['usdtRate']??0;
        if($usdtRate>0){
            $amount =  $amount/$usdtRate;
        }
        $rate_money = round($amount*$rate/100,2);
        $unit = ConfigService::getConfig('unit');
        $insert = [
            'type'=>$type,
            'chat_id'=>$bot->chatId() ,
            'tg_id'=>$bot->userId() ,
            'first_name'=>$bot->user()->first_name ,
            'last_name'=>$bot->user()->last_name ,
            'username'=>$bot->user()->username ,
            'amount'=>$amount ,
            'status'=>1 ,
            'rate'=>$rate ,
            'rate_money'=>$rate_money,
            'reply_username' =>$bot->message()->reply_to_message->from->username??null,
            'reply_first_name' =>$bot->message()->reply_to_message->from->first_name??null,
            'reply_last_name' =>$bot->message()->reply_to_message->from->last_name??null,
            'reply_form_id' =>$bot->message()->reply_to_message->from->id??null,
            'unit'=>$unit ,
            'remark'=>$remark ,
            'message_id'=>$bot->messageId() ,
        ];
        $rs = Book::query()->create($insert);


        $text = self::getBookText($bot, $rateInfo);

        try {
            $bot->sendMessage($text,['parse_mode' => ParseMode::HTML]);
        }catch (\Exception $e){
            Log::error($e);
        }

    }

    public static function revoke(Nutgram $bot)
    {
        $info = Book::query()->where('chat_id',$bot->chatId())->whereDate('created_at', Carbon::today())->orderBy('id','desc')->first();
        if(!$info){
            try {
                $bot->sendMessage('当天还未入账，无法撤销',['parse_mode' => ParseMode::HTML]);
            }catch (\Exception $e){
                Log::error($e);
            }
            return false;
        }
        $amount = trimTrailingZeros($info['amount']);
        $text = "已撤销上一操作【{$info['remark']}".($info['type']==0?'+':'下发')."{$amount}】";
        Book::query()->where('id',$info->id)->update(['status'=>0]);

        try {
            $bot->sendMessage($text,['parse_mode' => ParseMode::HTML]);
        }catch (\Exception $e){
            Log::error($e);
        }
    }

    public static function delToadyData(Nutgram $bot)
    {
//        $validUserId = TgGroup::query()->where('chat_id',$bot->chatId())->value('tg_id');
//        if(!empty($validUserId) && $validUserId != $bot->userId()){
//            return false;
//        }
//        $userInfo = TgUserService::getUser($bot->user());
//        if(strtotime($userInfo['expire_time']) < time()){
//            return false;
//        }
        $rs = Book::query()->where('chat_id',$bot->chatId())->whereDate('created_at', Carbon::today())->update(['status'=>-1]);
        if(!$rs){
            $text = "今日数据，删除失败";
        }else{
            $text = "今日数据，删除成功";
        }
        try {
            $bot->sendMessage($text,['parse_mode' => ParseMode::HTML]);
        }catch (\Exception $e){
            Log::error($e);
        }
    }

    public static function delChatData(Nutgram $bot)
    {
//        $userInfo = TgUserService::getUser($bot->user());
//        if(strtotime($userInfo['expire_time']) < time()){
//            return false;
//        }
//        $validUserId = TgGroup::query()->where('chat_id',$bot->chatId())->value('tg_id');
//        if(!empty($validUserId) && $validUserId != $bot->userId()){
//            return false;
//        }
        $rs = Book::query()->where('chat_id',$bot->chatId())->update(['status'=>-1]);
        if(!$rs){
            $text = "清除所有数据失败";
        }else{
            $text = "已清空该群所有数据";
        }
        try {
            $bot->sendMessage($text,['parse_mode' => ParseMode::HTML]);
        }catch (\Exception $e){
            Log::error($e);
        }
    }
    public static function todayBook(Nutgram $bot)
    {
        $rateInfo = self::getRate($bot->chatId());
        if(!$rateInfo){
            $bot->sendMessage("请先设置入金和出金费率，命令：<code>设置入金费率3</code> 或 <code>设置出金费率3</code>",['parse_mode' => ParseMode::HTML]);
            return false;
        }

        $text = self::getBookText($bot, $rateInfo,1);

        try {
            $bot->sendMessage($text,['parse_mode' => ParseMode::HTML]);
        }catch (\Exception $e){
            Log::error($e);
        }
    }

    public static function getBookText(Nutgram $bot, array $rateInfo,$isAll=0): string
    {
        $sumArr = self::getTotalSum($bot->chatId(), 1);
        $lastSum = round($sumArr['addSum'] - $sumArr['decSum'], 2);

        $date = date('m月d日');
        $text = "{$date}\n";
        $text .= "余额：{$lastSum}\n";
        if($isAll==1){
            $limit = 0;
        }else{
            $limit = 5;
        }

        $addList = self::getList($bot->chatId(), 0,$limit);

        $text1 = "\n<b>入金({$addList['total']}笔): </b>\n";
        foreach ($addList['list'] as $item) {
            $time = date('H:i:s', strtotime($item['created_at']));
            $inAmount = trimTrailingZeros($item['amount']);
            if($inAmount>0){
                $inAmountText = "+{$inAmount}";
            }else{
                $inAmountText = "{$inAmount}";
            }
            $text1 .= "{$time}  {$inAmountText} {$item['remark']}\n";
        }
        if($isAll==1){
            try {
                $bot->sendMessage($text.$text1,['parse_mode' => ParseMode::HTML]);
            }catch (\Exception $e){
                Log::error($e);
            }
        }
        $decList = self::getList($bot->chatId(), 1,$limit);
        $text2 = "\n<b>出金({$decList['total']}笔):</b> \n";
        foreach ($decList['list'] as $item) {
            $time = date('H:i:s', strtotime($item['created_at']));
            $outAmount = trimTrailingZeros($item['amount']);

            $text2 .= "{$time}  {$outAmount} {$item['remark']}\n";
        }
        if($isAll==1){
            try {
                $bot->sendMessage($text2,['parse_mode' => ParseMode::HTML]);
            }catch (\Exception $e){
                Log::error($e);
            }
        }
        $nowSumArr = self::getTotalSum($bot->chatId());
        $nowSum = round($nowSumArr['addSum'] - $nowSumArr['decSum'], 2);

        $todaySumArr = self::getTodaySum($bot->chatId());


        $inActualAmount = trimTrailingZeros(round($todaySumArr['addSum'] - $todaySumArr['addFee'], 2));
        $inActualFee = trimTrailingZeros(round($todaySumArr['addFee'], 2));

        $outActualAmount = trimTrailingZeros(round($todaySumArr['decSum'] + $todaySumArr['decFee'], 2));
        $outActualFee = trimTrailingZeros(round($todaySumArr['decFee'], 2));

        $totalFee = $todaySumArr['addFee'] + $todaySumArr['decFee'];
        $todayInAmount = trimTrailingZeros($todaySumArr['addSum']);
        $todayOutAmount = trimTrailingZeros($todaySumArr['decSum']);

        $text3 = "\n入金费率: {$rateInfo['inRate']}%
总入金: {$todayInAmount}
入金总计: {$inActualAmount}
入金手续费: {$inActualFee}

出金费率: {$rateInfo['outRate']}%
总出金: {$todayOutAmount}
出金总计: {$outActualAmount}
出金手续费: {$outActualFee}

总手续费 {$totalFee}
当前U汇率 {$rateInfo['usdtRate']}

余额: {$nowSum}";
        if($isAll==0){
            $text = $text.$text1.$text2.$text3;
        }else{
            $text = $text3;

        }
        return $text;
    }



}
