<?php

namespace App\Services;

use App\Models\BotKeyboard;
use App\Models\RechargeRecord;
use App\Models\RenewLog;
use App\Models\TgUser;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Nette\Utils\Random;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Attributes\ParseMode;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardMarkup;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * author [@cody](https://t.me/cody0101)
 */
class PrivateService
{

    public static function handle(Nutgram $bot)
    {

        TgUserService::getUser($bot->user());

        $bot->onMessage(function (Nutgram $bot) {
            $messageObj = $bot->message();

            $messageText = str_replace(["%", "?", "'", "<", ">", "&", "\\"], '', mb_substr($messageObj->text, 0, 100));

            if($messageText == '分组统计'){
                if(TgUserService::checkPms($bot)){
                    BookService::getTodayGroupSum($bot);

                    return true;
                }
            }


            $key = 'bot_keyboard_info:' . $messageText;
            $botKeyboardInfo = Redis::get($key);
            if (!$botKeyboardInfo) {
                $botKeyboardInfo = BotKeyboard::query()->where('keyboard_name', $messageText)->first();
                if ($botKeyboardInfo) {
                    Redis::setex($key, 600, json_encode($botKeyboardInfo, 256));
                }
            } else {
                $botKeyboardInfo = json_decode($botKeyboardInfo, true);
            }

            if ($botKeyboardInfo) {
                switch ($botKeyboardInfo['id']) {
                    case 1:
                        self::userinfo($bot);
                        break;
                    case 2:
                        self::recharge($bot);
                        break;
                    case 3:
                        self::getService($bot);
                        break;
                    case 4:
                        self::startBook($bot);
                        break;
                    case 5:
                        self::applyTrial($bot);
                        break;
                    case 6:
                        self::expiredTime($bot);
                        break;
                    case 7:
                        self::usage($bot);
                        break;
                }
            }
        });
        $bot->onCallbackQueryData('close', function (Nutgram $bot) {
            //Log::info($bot->callbackQuery()->data);
            $bot->deleteMessage($bot->chatId(), $bot->messageId());
        });

        //充值
        $bot->onCallbackQueryData('recharge-{amount}', function (Nutgram $bot, $amount) {
            self::doRecharge($bot, $amount);
        });
        $bot->onCallbackQueryData('gorecharge', function (Nutgram $bot) {
            self::recharge($bot);
        });

        $bot->onCallbackQueryData('renew', function (Nutgram $bot) {
            self::renew($bot);
        });

        $bot->onCallbackQueryData('auto_renew', function (Nutgram $bot) {
            self::auto_renew($bot);
        });

        $bot->onCommand('start', function (Nutgram $bot) {
            self::start($bot);
        });
    }

    private static function start(Nutgram $bot)
    {
        $text = ConfigService::getConfig('start_msg');
        $opt = ['parse_mode' => ParseMode::HTML];
        $InlineKeyboardMarkup = get_keyboard('开始', 1, null);
        if ($InlineKeyboardMarkup) {
            $opt['reply_markup'] = $InlineKeyboardMarkup;
        }
        try {
            $bot->sendMessage($text, $opt);
        } catch (\Exception $e) {
            Log::error($e);
        }

    }

    private static function startBook(Nutgram $bot)
    {
        $text = ConfigService::getConfig('start_book_msg');
        $opt = ['parse_mode' => ParseMode::HTML];
        $me = $bot->getMe();
        $opt['reply_markup'] = InlineKeyboardMarkup::make()->addRow(InlineKeyboardButton::make("✍️开始记账", url: 'https://t.me/' . $me->username . '?startgroup=start')
        );
        try {
            $bot->sendMessage($text, $opt);
        } catch (\Exception $e) {
            Log::error($e);
        }
    }

    private static function applyTrial(Nutgram $bot)
    {
        $userInfo = TgUserService::getUser($bot->user());
        if (empty($userInfo['is_trial'])) {
            $trial_time = ConfigService::getConfig('trial_time');
            $expire_time = date('Y-m-d H:i:s', strtotime("+{$trial_time}hours"));
            $update = [
                'is_trial' => 1,
                'expire_time' => $expire_time,
            ];
            TgUser::query()->where(['tg_id' => $userInfo['tg_id']])->update($update);
            $text = "记账试用已激活

欢迎使用记账统计，到期时间: {$expire_time}";
        } else {
            if (strtotime($userInfo['expire_time']) < time()) {
                $text = "您已申请试用

到期时间: {$userInfo['expire_time']}";
            } else {
                $text = "❌您的申请已到期，请联系客服或自助续费！

到期时间：{$userInfo['expire_time']}";
            }

        }
        try {
            $opt = ['parse_mode' => ParseMode::HTML,'reply_markup' => InlineKeyboardMarkup::make()->addRow(
                InlineKeyboardButton::make("去续费", callback_data: 'renew'),
                InlineKeyboardButton::make('去充值', callback_data: 'gorecharge'),
            )];
            $bot->sendMessage($text, $opt);
        } catch (\Exception $e) {
            Log::error($e);
        }

    }

    private static function expiredTime(Nutgram $bot)
    {
        $userInfo = TgUserService::getUser($bot->user());
        $balance = trimTrailingZeros($userInfo['balance']);

        $price = ConfigService::getConfig('price');
        if((float)$userInfo['balance']<(float)$price){
            $tips = "您的余额不足，请先充值";
        }else{
            $tips = "您的余额：{$balance}，点击下方按钮开通/续费";
        }
        if (empty($userInfo['expire_time'])) {

            $text = "您还未开通记账会员！\n{$tips}";
            $btnText = "{$price}U/月，点击开通";
        } else {
            if (strtotime($userInfo['expire_time']) > time()) {
                $text = "到期时间: {$userInfo['expire_time']}";
            } else {
                $text = "❌您的会员已到期，请联系客服或自助续费！

到期时间：{$userInfo['expire_time']}
{$tips}";
            }
            $btnText = "{$price}U/月，点击续费";
        }
        if($userInfo['auto_renew']==1){
            $autoText = '关闭自动续费';
        }else{
            $autoText = '开启自动续费';
        }
        try {
            $opt = [
                'parse_mode' => ParseMode::HTML,
                'reply_markup' => InlineKeyboardMarkup::make()->addRow(
                    InlineKeyboardButton::make($btnText, callback_data: 'renew'),
                    InlineKeyboardButton::make($autoText, callback_data: 'auto_renew'),
                )->addRow(
                    InlineKeyboardButton::make('去充值', callback_data: 'gorecharge'),
                )
            ];
            $bot->sendMessage($text, $opt);
        } catch (\Exception $e) {
            Log::error($e);
        }
    }

    public static function userinfo(Nutgram $bot)
    {
        $userInfo = TgUserService::getUser($bot->user());
        $opt = ['parse_mode' => ParseMode::HTML, 'link_preview_options' => ['is_disabled' => true]];
        $InlineKeyboardMarkup = get_keyboard('开始', 1);
        if ($InlineKeyboardMarkup) {
            $opt['reply_markup'] = $InlineKeyboardMarkup;
        }
        try {
            $balance = trimTrailingZeros($userInfo['balance']);
            $bot->sendMessage("您的ID:  {$userInfo['tg_id']}
您的用户名:  <a href=\"https://t.me/{$userInfo['username']}\">{$userInfo['username']}</a>
注册日期:  {$userInfo['created_at']}

您的余额:  {$balance} U", $opt);
        } catch (\Exception $e) {
            Log::error($e);
        }
    }

    private static function auto_renew(Nutgram $bot)
    {
        $userInfo = TgUserService::getUser($bot->user());
        $opt = ['parse_mode' => ParseMode::HTML];
        if($userInfo['auto_renew']==1){
            $autoText = '关闭自动续费';
            $update = [
                'auto_renew' => 0,
            ];
            $text = "♻️<b>您已开启自动续费</b>\n\n当前到期时间：{$userInfo['expire_time']}";
        }else{
            $update = [
                'auto_renew' => 1,
            ];
            $autoText = '开启自动续费';
            $text = "🚫<b>您已关闭自动续费</b>\n\n当前到期时间：{$userInfo['expire_time']}";
        }
        TgUser::query()->where(['tg_id' => $userInfo['tg_id']])->update($update);
        try {
            $opt = [
                'parse_mode' => ParseMode::HTML,
                'reply_markup' => InlineKeyboardMarkup::make()->addRow(
                    InlineKeyboardButton::make($autoText, callback_data: 'auto_renew'),
                )->addRow(
                    InlineKeyboardButton::make('去充值', callback_data: 'gorecharge'),
                )
            ];
            $bot->editMessageText($text, $opt);
        } catch (\Exception $e) {
            Log::error($e);
        }
    }


    private static function renew(Nutgram $bot)
    {
        $userInfo = TgUserService::getUser($bot->user());
        $opt = ['parse_mode' => ParseMode::HTML];
        $price = ConfigService::getConfig('price');
        if((float)$userInfo['balance']<(float)$price){
            $tips = "当前余额：0 U，余额不足，请先充值";
            $opt['reply_markup'] = InlineKeyboardMarkup::make()->addRow(
                InlineKeyboardButton::make('去充值', callback_data: 'gorecharge'),
            );
            $bot->sendMessage($tips,$opt);
            return true;
        }
        if(strtotime($userInfo['expire_time']) < time()){
            $oldTime = now()->toDateTimeString();
        }else{
            $oldTime = $userInfo['expire_time'];
        }
        $newTime = date('Y-m-d H:i:s',strtotime('+1month',strtotime($oldTime)));

        $update = [
            'expire_time' => $newTime,
            'balance'=>round((float)$userInfo['balance'] - (float)$price,2)
        ];
        TgUser::query()->where(['tg_id' => $userInfo['tg_id']])->update($update);
        $insert = [
            'tg_id'=>$bot->userId(),
            'old_time'=>$oldTime,
            'new_time'=>$newTime,
            'amount'=>$price,
            'remark'=>'续费',
        ];
        RenewLog::query()->create($insert);

        try {
            $opt = [
                'parse_mode' => ParseMode::HTML,
            ];
            $text = "✅续费成功，当前到期时间：{$newTime}";
            if($userInfo['auto_renew']==1){
                $text.="\n♻️您已开启自动续费";
            }else{
                $text.="\n🚫您已关闭自动续费";
            }
            $bot->sendMessage($text, $opt);
        } catch (\Exception $e) {
            Log::error($e);
        }
    }
    private static function getService(Nutgram $bot)
    {
        $username = ConfigService::getConfig('service_user');
        $text = "如有疑问，可以直接联系客服人员：@{$username}";

        try {
            $opt = ['parse_mode' => ParseMode::HTML];
            $InlineKeyboardMarkup = get_keyboard('开始', 1);
            if ($InlineKeyboardMarkup) {
                $opt['reply_markup'] = $InlineKeyboardMarkup;
            }

            $bot->sendMessage($text, $opt);
        } catch (\Exception $e) {
            Log::error($e);
        }
    }

    public static function doRecharge(Nutgram $bot, $amount)
    {
        $userInfo = TgUserService::getUser($bot->user());
        $recharge_addr = ConfigService::getConfig('recharge_addr');
        if (!$recharge_addr) {
            try {
                $bot->sendMessage(trans('telegram.no_recharge_addr'));
            } catch (\Exception $e) {
                Log::error($e);
            }

            return;
        }
        if ($amount <= 0 || $amount > 100000) {
            $text = trans('telegram.amount_err_input');
            try {
                $bot->sendMessage($text);
            } catch (\Exception $e) {
                Log::error($e);
            }

            return;
        }

        $checkAmount = self::generateAmount($amount, 1);
        try {
            $orderNo = time();
            $insert = [
                'tg_id' => $userInfo['tg_id'],
                'username' => $userInfo['username'],
                'first_name' => $userInfo['first_name'],
//                'recharge_addr' => $userInfo['bind_addr'],
                'order_no' => $orderNo,
                'amount' => $checkAmount,
                'remark' => '用户充值',
                'status' => 0,
                'type' => 2,
                'admin_id' => 0,
                'coin' => 'usdt',
                'recharge_amount' => $amount,
                'chat_id' => $bot->chat()->id,
            ];
            $res = RechargeRecord::query()->create($insert);

            $filepath = public_path('qrcodes/qrcode' . time() . '.png');
            QrCode::format('png')->size(200)->merge('/public/images/trxusdt.png', .15)->generate($recharge_addr, $filepath);
            $photo = fopen($filepath, 'r+');
            $text = trans('telegram.pri_recharge_text', [
                'recharge_addr' => $recharge_addr,
                'amount' => $checkAmount,
                'coin' => 'USDT',
                'order_no' => $orderNo,
                'valid_time' => (int)(config('tron.valid_time') / 60),
                'created_time' => date('Y-m-d H:i:s'),
                'end_time' => date('Y-m-d H:i:s', strtotime('+' . config('tron.valid_time') . 'seconds')),
            ]);

            $data = [
                'caption' => $text,
                'parse_mode' => ParseMode::HTML,

            ];
            $bot->sendPhoto($photo, $data);

            if (is_resource($photo)) {
                fclose($photo);
            }

        } catch (\Exception $e) {
            Log::error(trans('telegram.message_err') . $e);
        }
    }


    public static function generateAmount($amount, $decimal = 1)
    {
        $zero = str_repeat('0', $decimal);
        $amount = $amount . '.' . $zero . Random::generate(3, '1-9');
        $newAmount = number_format((float)$amount, $decimal + 3, '.', '');
        $count = RechargeRecord::query()->where('status', 0)->where('amount', $newAmount)->count();
        if ($count > 0) {
            return self::generateAmount($amount);
        }
        return $newAmount;
    }

    public static function recharge($bot)
    {
        $recharge_addr = ConfigService::getConfig('recharge_addr');
        if (!$recharge_addr) {
            try {
                $bot->sendMessage(trans('telegram.no_recharge_addr'));
            } catch (\Exception $e) {
                Log::error($e);
            }

            return;
        }

        $opt = [
            'parse_mode' => ParseMode::HTML,
        ];
        $opt['reply_markup'] = InlineKeyboardMarkup::make()->addRow(InlineKeyboardButton::make("5USDT", null, null, callback_data: 'recharge-' . 5),
            InlineKeyboardButton::make("10USDT", null, null, callback_data: 'recharge-' . 10),
            InlineKeyboardButton::make("30USDT", null, null, callback_data: 'recharge-' . 30),
        )->addRow(InlineKeyboardButton::make("50USDT", null, null, callback_data: 'recharge-' . 50),
            InlineKeyboardButton::make("100USDT", null, null, callback_data: 'recharge-' . 100),
            InlineKeyboardButton::make("300USDT", null, null, callback_data: 'recharge-' . 300),
        )->addRow(InlineKeyboardButton::make("500USDT", null, null, callback_data: 'recharge-' . 500),
            InlineKeyboardButton::make("1000USDT", null, null, callback_data: 'recharge-' . 1000),
            InlineKeyboardButton::make("2000USDT", null, null, callback_data: 'recharge-' . 2000),
        )->addRow(InlineKeyboardButton::make(trans('telegram.cancel_recharge'), null, null, callback_data: 'close'));

        $text = trans('telegram.select_amount');
        try {
            $bot->sendMessage($text, $opt);
        } catch (\Exception $e) {
            Log::error($e);
        }

    }

    private static function usage(Nutgram $bot)
    {
        $usage = ConfigService::getConfig('usage');
        $text = $usage;

        try {
            $opt = ['parse_mode' => ParseMode::HTML];
            $InlineKeyboardMarkup = get_keyboard('开始', 1);
            if ($InlineKeyboardMarkup) {
                $opt['reply_markup'] = $InlineKeyboardMarkup;
            }

            $bot->sendMessage($text, $opt);
        } catch (\Exception $e) {
            Log::error($e);
        }

    }

}
