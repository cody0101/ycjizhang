<?php

namespace App\Services;

use App\Models\Operator;
use App\Models\TgGroup;
use App\Telegram\Middleware\GroupVerify;
use App\Telegram\Middleware\PrivateVerify;
use Illuminate\Support\Facades\Log;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Attributes\ParseMode;

/**
 * author [@cody](https://t.me/cody0101)
 */
class TelegramService
{

    public static function handle(Nutgram $bot, $botInfo)
    {
        $bot->onMyChatMember(function (Nutgram $bot) {
            //Log::info('onMyChatMember消息日志：' . json_encode($bot->chatMember(),256));
            TgUserService::addJoinGroup($bot);
        });
        $bot->group(PrivateVerify::class, function (Nutgram $bot) use ($botInfo) {
            PrivateService::handle($bot);
            return true;
        });
        $bot->onGroupChatCreated(function (Nutgram $bot) use ($botInfo) {
            //Log::info('onGroupChatCreated=>'.json_encode($bot->update(),256));
            TgUserService::groupAdd($bot);
        });
        $bot->group(GroupVerify::class, function (Nutgram $bot) use ($botInfo) {

            $bot->onMessage(function (Nutgram $bot) use ($botInfo) {
//                Log::info('$messageObj=>'.json_encode($bot->message(),256));
                if (!empty($bot->message()->new_chat_members) || !empty($bot->message()->left_chat_member)) {
                    return false;
                }
                $messageObj = $bot->message();
                $messageText = str_replace(["%", "?", "'", "<", ">", "&", "\\"], '', mb_substr($messageObj->text, 0, 100));

                TgUserService::getUser($bot->user());
                TgUserService::groupAdd($bot);

                if(str_contains($bot->message()->text,"start")){
                    $me = $bot->getMe();
                    if($bot->message()->text =="/start@{$me->username} start"){
                        TgUserService::OperatorAdd($bot);
                        $text = "感谢您把我添加到贵群!
下一步设置费率，请发：<code>设置入金费率x</code>";
                        $bot->sendMessage($text, [
                            'parse_mode' => ParseMode::HTML
                        ]);
                        return true;
                    }
                }
                TgUserService::addMsg($bot);
                if(empty($messageText)){
                    return;
                }
                if($messageText == '群信息'){
                    $bot->sendMessage("群ID：<code>{$bot->chatId()}</code>\n用户ID：<code>{$bot->userId()}</code>", [
                        'parse_mode' => ParseMode::HTML
                    ]);
                    return true;
                }
                if($messageText == '显示USDT价格' || in_array($messageText,['z0','z1','z2','z3','Z0','Z1','Z2','Z3','/z0','/z1','/z2','/z3','/Z0','/Z1','/Z2','/Z3'])){
                    try {
                        $text = TrcService::getquerycommand();
                        $bot->sendMessage($text,['parse_mode' => ParseMode::HTML]);
                    }catch (\Exception $e){
                        Log::error($e);
                    }
                    return true;
                }
                if($messageText == '开课'){
                    try {
                        $text = self::kaiText();
                        $bot->sendMessage($text,['parse_mode' => ParseMode::HTML]);
                    }catch (\Exception $e){
                        Log::error($e);
                    }
                    return true;
                }
                if (in_array($messageText,['la','lk','lz','lw','lmk','lmz','lmw'])) {
                    TrcService::queryokxc2c($bot,$messageText);
                    return true;
                }
                if (preg_match('/^([akzAKZ])\s*([\d.]+)$/', $messageText, $matches)) {
                    $method = $matches[1];
                    $amount = round($matches[2],2);
                    if($amount>0){
                        TrcService::zhuanokxc2c($bot,$method,$amount);
                    }
                    return;
                }
                $count = Operator::query()->where('chat_id',$bot->chatId())->count();
                if($count==0 && !str_contains($messageText,'设置操作人')){
                    try {
                        $bot->sendMessage("请先设置操作人。命令：<code>设置操作人 @xxxxx @xxxx</code>",['parse_mode' => ParseMode::HTML]);
                    }catch (\Exception $e){
                        Log::error($e);
                    }
                    return true;
                }

                if(TgUserService::checkPms($bot)){
                    if ($messageText == '撤销') {
                        BookService::revoke($bot);
                        return true;
                    }

                    if (str_contains($messageText,'分组')) {
                        if (preg_match('/^分组\s*(.*)$/', $messageText, $matches)) {
                            $tag = $matches[1];
                            TgGroup::query()->where('chat_id',$bot->chatId())->update(['tag'=>$tag]);
                            $bot->sendMessage('设置成功',['reply_to_message_id'=>$bot->messageId()]);
                        }
                        return true;
                    }
                    if (str_contains($messageText,'设置操作人') ) {
                        if(preg_match_all('/设置操作人\s*((?:@\w+\s*)+)/', $messageText, $matches)){
                            $usernames_str = $matches[1][0];
                            preg_match_all('/@(\w+)/', $usernames_str, $usernames_matches);
                            $usernames = array_unique($usernames_matches[1]);
                            if(count($usernames)>0){

                                OperatorService::setOperator($bot,$usernames);
                            }
                        }
                        return true;

                    }
                    if (str_contains($messageText,'删除操作人') ) {
                        if(preg_match_all('/删除操作人\s*((?:@\w+\s*)+)/', $messageText, $matches)){
                            $usernames_str = $matches[1][0];
                            preg_match_all('/@(\w+)/', $usernames_str, $usernames_matches);
                            $usernames = array_unique($usernames_matches[1]);
                            if(count($usernames)>0){
                                OperatorService::delOperator($bot,$usernames);
                            }
                        }
                        return true;

                    }
                    if($messageText == '删除所有操作人'){
                        OperatorService::delAll($bot);
                        return true;
                    }
                    if($messageText == '清除今日数据'){
                        BookService::delToadyData($bot);
                        return true;
                    }
                    if($messageText == '清除所有数据'){
                        BookService::delChatData($bot);
                        return true;
                    }
                    if($messageText == '显示账单'){
                        BookService::todayBook($bot);
                        return true;
                    }
                    if($messageText == '显示操作人'){
                        OperatorService::showAll($bot);
                        return true;
                    }
                    if (preg_match('/设置出金费率\s*([\d.]+)\s*$/', $messageText, $matches)) {
                        $rate = $matches[1];
                        if($rate>=0 && $rate<=100){
                            ConfigService::setRate($bot,2,$rate);
                            return  true;
                        }
                    }
                    if (preg_match('/设置入金费率\s*([\d.]+)\s*$/', $messageText, $matches)) {
                        $rate = $matches[1];
                        if($rate>=0 && $rate<=100){
                            ConfigService::setRate($bot,1,$rate);
                            return  true;
                        }
                    }
                    if (preg_match('/设置U汇率\s*([\d.]+)\s*$/', $messageText, $matches)) {
                        $urate = $matches[1];
                        if($urate>=0){
                            ConfigService::setRate($bot,3,$urate);
                            return  true;
                        }
                    }
                    if (preg_match('/U上浮\s*([\d.]+)\s*$/', $messageText, $matches)) {
                        $urate = $matches[1];
                        if($urate>=0){
                            $rateArr = BookService::getRate($bot->chatId());
                            if(!$rateArr || empty($rateArr['usdtRate'])){
                                $bot->sendMessage("未设置U汇率，请先设置\n设置格式：<code>设置U汇率7.05</code>",['parse_mode' => ParseMode::HTML]);
                                return  true;
                            }
                            $urate = round((float)$rateArr['usdtRate']+(float)$urate,2);
                            ConfigService::setRate($bot,3,$urate);
                            return  true;
                        }
                    }
                    if (preg_match('/余额\s*\+([\d.]+)(.*)$/', $messageText, $matches)) {
                        $remark = $matches[2];
                        $number = $matches[1];
                        if($number>0){
                            BookService::pushAmount($bot,$number,0,$remark,1);
                        }
                        return true;
                    }
                    if (preg_match('/余额\s*\-([\d.]+)(.*)$/', $messageText, $matches)) {
                        $remark = $matches[2];
                        $number = $matches[1];
                        if($number>0){
                            BookService::pushAmount($bot,$number,1,$remark,1);
                        }
                        return true;
                    }
                    if (preg_match('/^([\p{L}\d\s]*)\s*\+\s*(-?\d+)\s*$/u', $messageText, $matches)) {
                        $remark = trim($matches[1]);
                        $number = $matches[2];
                        BookService::pushAmount($bot,$number,0,$remark);
                        return true;
                    }
                    if(preg_match('/^([\p{L}\d\s]*)\s*(?:下发|出金)\s*(-?\d+)\s*$/u', $messageText, $matches)){
                        $remark = trim($matches[1]);
                        $number = $matches[2];
                        BookService::pushAmount($bot,$number,1,$remark);
                        return true;
                    }
                }else{
                    if (in_array($messageText,['撤销','删除所有操作人','清除今日数据','清除所有数据','显示账单','显示操作人','清除今日数据'])
                        || str_contains($messageText,'分组')
                        || str_contains($messageText,'设置操作人')
                        || str_contains($messageText,'删除操作人')
                        || preg_match('/U上浮\s*([\d.]+)\s*$/', $messageText, $matches)
                        || preg_match('/设置U汇率\s*([\d.]+)\s*$/', $messageText, $matches)
                        || preg_match('/设置出金费率\s*([\d.]+)\s*$/', $messageText, $matches)
                        || preg_match('/设置入金费率\s*([\d.]+)\s*$/', $messageText, $matches)
                        || preg_match('/余额\s*\-([\d.]+)(.*)$/', $messageText, $matches)
                        || preg_match('/余额\s*\+([\d.]+)(.*)$/', $messageText, $matches)
                        || preg_match('/^([\p{L}\d\s]*)\s*\+\s*(-?\d+)\s*$/u', $messageText, $matches)
                        || preg_match('/^([\p{L}\d\s]*)\s*\下发\s*(-?\d+)\s*$/u', $messageText, $matches)
                    ) {
                        try {
                            $bot->sendMessage("无权限",['parse_mode' => ParseMode::HTML]);
                        }catch (\Exception $e){
                            Log::error($e);
                        }
                    }

                }


            });

            $bot->onChatMember(function (Nutgram $bot) use ($botInfo) {
                //Log::info('onChatMember=' . json_encode($bot->chatMember(),256));
                TgUserService::getUser($bot->user());

            });

            $bot->onCommand('start*',function (Nutgram $bot) use ($botInfo) {
                //Log::info('onChatMember=' . json_encode($bot->chatMember(),256));

                try {
                    $text = self::helpText();
                    $bot->sendMessage($text,['parse_mode' => ParseMode::HTML]);
                }catch (\Exception $e){
                    Log::error($e);
                }

            });
            $bot->onCommand('help*',function (Nutgram $bot) use ($botInfo) {
                try {
                    $text = self::helpText();
                    $bot->sendMessage($text,['parse_mode' => ParseMode::HTML]);
                }catch (\Exception $e){
                    Log::error($e);
                }

            });


            // Called on command "/help"
        });
    }
    public static function helpText(){
        $text ="💡<b>使用帮助</b>
✔️【设置汇率】
<code>设置入金费率3</code>
<code>设置出金费率1.5</code>
<code>设置U汇率7.18</code>

✔️【入金出金】
入金
<code>备注+100</code>

下发|出金
<code>备注下发100</code>

✔️【余额增减(不扣除手续费)】
<code>余额+1000备注</code>
<code>余额-1000备注</code>

✔️【撤销上一操作】
<code>撤销</code>

✔️【查看当日账单】
<code>显示账单</code>

✔️【<code>设置操作人</code> @xxxxx @xxxx】
设置群成员为操作人。先打空格再打@，会弹出选择更方便。

✔️【<code>显示操作人</code>】显示当前群的所有操作人。

✔️【<code>删除操作人</code> @xxxxx】
先输入“删除操作人” 然后空格，再打@，就出来了选择


✔️【<code>清除今日数据</code>】慎用，由权限人发送命令

✔️【<code>清除所有数据</code>】慎用，由权限人发送命令

✔️USDT欧易汇率查询：
【<code>la</code>】  列出所有价格
【<code>lk</code>】  列出银行卡买价
【<code>lz</code>】  列出支付宝买价
【<code>lw</code>】  列出微信买价
【<code>lmk</code>】  列出银行卡卖价
【<code>lmz</code>】  列出支付宝卖价
【<code>lmw</code>】  列出微信卖价

✔️USDT欧易汇率转化计算：
z1000
k1000
w1000";
        return $text;
    }

    private static function kaiText()
    {
        $text = "开始步骤：
1.设置操作人
2.设置费率或U汇率
3.开始记账

使用指南： /help";
        return $text;

    }
}
