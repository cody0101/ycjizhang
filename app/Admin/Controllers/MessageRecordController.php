<?php

namespace App\Admin\Controllers;

use App\Admin\Repositories\MessageRecord;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Show;
use Dcat\Admin\Http\Controllers\AdminController;
use Illuminate\Http\Request;

class MessageRecordController extends AdminController
{
    public function chatView(Request $request)
    {
        $chatId = $request->get('chat_id');
        $title = $request->get('title');
        return view('admin.message-record',['chat_id'=>$chatId,'title'=>$title]);
    }
    /**
     * Make a grid builder.
     *
     * @return Grid
     */
    protected function grid()
    {
        return Grid::make(new MessageRecord(['user','chat']), function (Grid $grid) {
            $grid->model()->orderBy('id','desc');
            $grid->column('id')->sortable();
            $grid->column('content')->limit(50);
            $grid->column('photo')->display(function ($photo) {
                if($photo && $photo != 'null'){
                    return $photo;
                }else{
                    return '';
                }
            })->image(config('app.url'), 70);
            $grid->column('tg_id','用户ID');
            $grid->column('user.username','用户名');
            $grid->column('user.first_name','用户昵称');
            $grid->column('chat.username','群用户名');
            $grid->column('chat.title','群标题');
//            $grid->column('message_id');
            $grid->column('created_at')->sortable();

            $grid->filter(function (Grid\Filter $filter) {
                $filter->panel();
                $filter->equal('tg_id','用户')->select('/api/user/lists')->width('400px');
                $filter->equal('chat_id','群组')->select('/api/group/lists')->width('400px');
            });
            // 禁用新增
            $grid->disableCreateButton();
            $grid->actions(function (\App\Admin\Actions\TextActions $actions) {
                $actions->disableDelete();
                $actions->disableEdit();
                $actions->disableView();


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
        return Show::make($id, new MessageRecord(), function (Show $show) {
            $show->field('id');
            $show->field('message_id');
            $show->field('chat_id');
            $show->field('content');
            $show->field('tg_id');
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
        return Form::make(new MessageRecord(), function (Form $form) {
            $form->display('id');
            $form->text('message_id');
            $form->text('chat_id');
            $form->text('content');
            $form->text('tg_id');

            $form->display('created_at');
            $form->display('updated_at');
        });
    }
}
