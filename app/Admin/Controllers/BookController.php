<?php

namespace App\Admin\Controllers;

use App\Admin\Repositories\Book;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Show;
use Dcat\Admin\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Log;

class BookController extends AdminController
{
    /**
     * Make a grid builder.
     *
     * @return Grid
     */
    protected function grid()
    {
        return Grid::make(new Book(['chat']), function (Grid $grid) {
            $grid->model()->where('status',1)->orderBy('id','desc');
            $grid->column('id')->sortable();
            $grid->column('remark');
            $grid->column('type')->using([0 => '入金', 1 => '出金'])->label([
                0 => 'success',
                1 => 'danger',
            ])->filter();
            $grid->column('amount')->display(function () {
                if($this->type==1){
                    $text = "<span style='font-size:87%;background-color:#ea5455;color:#fff;display: inline;
    padding: .24em .6em .34em;
    line-height: 1;
    text-align: center;
    white-space: nowrap;
    vertical-align: baseline;
    border-radius: .25em;
    cursor: pointer;'>{$this->amount}</span>";
                }else{
                    $text =  "<span style='font-size:87%;background-color:#21b978;color:#fff;padding: .24em .6em .34em;
    line-height: 1;
    text-align: center;
    white-space: nowrap;
    vertical-align: baseline;
    border-radius: .25em;
    cursor: pointer;'>{$this->amount}</span>";
                }
                return $text;
            });
            $grid->column('rate');
            $grid->column('rate_money');
            $grid->column('unit');
            $grid->column('chat.username','群')->display(function () {
                $username = $this->chat->username??'';
                $title = $this->chat->title??'';
                return "{$username} ({$title} )";
            });
            $grid->column('tg_id');
            $grid->column('username')->display(function () {
                return "{$this->username} ({$this->first_name} {$this->last_name})";
            });
            $grid->column('reply_username')->display(function () {
                return "{$this->reply_form_id} {$this->reply_username} ({$this->reply_first_name} {$this->reply_last_name})";
            });

            $grid->column('created_at')->sortable();

            $grid->filter(function (Grid\Filter $filter) {
                $filter->panel();
                $filter->equal('tg_id','用户')->select('/api/user/lists')->width('400px');
                $filter->equal('chat_id','群组')->select('/api/group/lists')->width('400px');
                $filter->between('created_at', '时间')->datetime()->width('450px');

            });
            $grid->footer(function ($collection) use ($grid) {
                $query = \App\Models\Book::query();
                // 拿到表格筛选 where 条件数组进行遍历
                $grid->model()->getQueries()->unique()->each(function ($value) use (&$query) {
                    if (in_array($value['method'], ['paginate', 'get', 'orderBy', 'orderByDesc'], true)) {
                        return;
                    }
                    $query = call_user_func_array([$query, $value['method']], $value['arguments'] ?? []);
                });
                // 查出统计数据
                $arr = $query->groupBy('type')
                    ->selectRaw('type, SUM(amount) as total_amount')
                    ->pluck('total_amount', 'type');
                $totalIn = $arr[0]??0;
                $totalOut = $arr[1]??0;
                $balance = $totalIn - $totalOut;
                return "<div style='padding: 10px;background: #cccc77;'>总入金 ： {$totalIn}  总出金：{$totalOut} 。余额：{$balance}</div>";
            });
        });
    }

    /**
     * Make a show builder.
     *
     * @param mixed $id
     *
     * @return Show
     */
    protected function detail($id)
    {
        return Show::make($id, new Book(), function (Show $show) {
            $show->field('id');
            $show->field('type');
            $show->field('chat_id');
            $show->field('tg_id');
            $show->field('first_name');
            $show->field('last_name');
            $show->field('username');
            $show->field('amount');
            $show->field('status');
            $show->field('rate');
            $show->field('rate_money');
            $show->field('reply_username');
            $show->field('reply_first_name');
            $show->field('reply_last_name');
            $show->field('reply_form_id');
            $show->field('unit');
            $show->field('remark');
            $show->field('created_at');
            $show->field('updated_at');
        });
    }

    /**
     * Make a form builder.
     *
     * @return Form
     */
    protected function form()
    {
        return Form::make(new Book(), function (Form $form) {
            $form->display('id');
            $form->text('type');
            $form->text('chat_id');
            $form->text('tg_id');
            $form->text('first_name');
            $form->text('last_name');
            $form->text('username');
            $form->text('amount');
            //$form->text('status');
            $form->text('rate');
            $form->text('rate_money');
            $form->text('reply_username');
            $form->text('reply_first_name');
            $form->text('reply_last_name');
            $form->text('reply_form_id');
            $form->text('unit');
            $form->text('remark');

            $form->display('created_at');
            $form->display('updated_at');
        });
    }
}
