<?php

namespace App\Console\Commands;


use App\Models\Book;
use App\Models\Operator;
use App\Models\TgGroup;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Redis;

class TestCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tgtest';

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

//        $this->setGroupAdmin();

    }

    public function setGroupAdmin(){
        $groupList = TgGroup::query()->where('status',1)->whereNull('tg_id')->get();
        foreach ($groupList as $group){
            $book = Book::query()->where('chat_id',$group['chat_id'])->first();

            if($book){
                echo $book['id'].'==='.$group['chat_id'].'=>'.$book['tg_id']."\n";
                $group->tg_id = $book['tg_id'];
                $group->save();
            }
        }
    }


}
