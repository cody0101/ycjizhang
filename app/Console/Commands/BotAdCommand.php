<?php

namespace App\Console\Commands;


use App\Models\TgBot;
use App\Models\TgBotAd;
use Illuminate\Console\Command;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Attributes\ParseMode;
use SergiX44\Nutgram\Telegram\Types\Internal\InputFile;

class BotAdCommand extends Command
{
    /**
     * 广告
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ad';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';
    protected $telegram;

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $botList = TgBot::query()->where('status',1)->get();
        foreach ($botList as $botInfo){
            if(empty($botInfo)){
                $this->info('机器人数据不存在');
                return;
            }
            $bot = new Nutgram($botInfo->bot_token,[
                'api_url'=>env('BASE_BOT_URL'),
                'timeout' => 86400
            ]);
            $list = TgBotAd::query()->where('status',1)->get();
            foreach ($list as $item){
                $notice_cycle = $item['notice_cycle'];
                //通知周期:1每分钟,2每10分钟,3每30分钟,4每小时,5每天
                if(!empty($item['last_notice_time'])){
                    $diff = time() - strtotime($item['last_notice_time']);
                }else{
                    $diff = -1;
                }
                $send = false;
                if($diff==-1){
                    $send = true;
                }elseif($notice_cycle==1 && $diff>60){
                    $send = true;
                }elseif($notice_cycle==2 && $diff>600){
                    $send = true;
                }elseif($notice_cycle==3 && $diff>1800){
                    $send = true;
                }elseif($notice_cycle==4 && $diff>3600){
                    $send = true;
                }elseif($notice_cycle==5 && $diff>86400){
                    $send = true;
                }
                if($send){

                    $reply_markup = null;
                    if(!empty($item['reply_markup'])){
                        $reply_markup = parse_inline_keyboard(json_decode($item['reply_markup'],true));
                    }

                    $sendList = explode(',',$item['notice_obj']);
                    foreach ($sendList as $sendChatId){
                        $opt = [
                            'chat_id'=>$sendChatId,
                            'parse_mode'=>ParseMode::HTML,
                        ];
                        if($reply_markup){
                            $opt['reply_markup'] = $reply_markup;
                        }
                        if(!empty($item['notice_photo'])){
                            $photo = fopen(public_path('uploads').'/'.$item['notice_photo'], 'r+');
                            $opt['caption'] = $item['notice_ad'];
                            $bot->sendPhoto(InputFile::make($photo),$opt);
                        }else{
                            $bot->sendMessage($item['notice_ad'],$opt);
                        }

                    }
                    $item->last_notice_time = date('Y-m-d H:i:s');
                    $item->save();

                }
            }
        }

    }
}
