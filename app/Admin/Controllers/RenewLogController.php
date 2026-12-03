<?php

namespace App\Admin\Controllers;

use App\Admin\Repositories\RenewLog;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Show;
use Dcat\Admin\Http\Controllers\AdminController;

class RenewLogController extends AdminController
{
    /**
     * Make a grid builder.
     *
     * @return Grid
     */
    protected function grid()
    {
        return Grid::make(new RenewLog(['user']), function (Grid $grid) {
            $grid->model()->orderBy('id','desc');
            $grid->column('id')->sortable();
            $grid->column('user.username','用户名');
            $grid->column('user.first_name','用户昵称');
            $grid->column('old_time');
            $grid->column('new_time');
            $grid->column('remark');
            $grid->column('amount');
            $grid->column('created_at');
            $grid->column('updated_at')->sortable();

            $grid->filter(function (Grid\Filter $filter) {
                // 更改为 panel 布局
                $filter->panel();
                $filter->equal('tg_id','用户')->select('/api/user/lists')->width('400px');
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
        return Show::make($id, new RenewLog(), function (Show $show) {
            $show->field('id');
            $show->field('tg_id');
            $show->field('old_time');
            $show->field('new_time');
            $show->field('remark');
            $show->field('amount');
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
        return Form::make(new RenewLog(), function (Form $form) {
            $form->display('id');
            $form->text('tg_id');
            $form->text('old_time');
            $form->text('new_time');
            $form->text('remark');
            $form->text('amount');

            $form->display('created_at');
            $form->display('updated_at');
        });
    }
}
