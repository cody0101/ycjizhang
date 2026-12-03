<?php

namespace App\Admin\Repositories;

use App\Models\ChatRate as Model;
use Dcat\Admin\Repositories\EloquentRepository;

class ChatRate extends EloquentRepository
{
    /**
     * Model.
     *
     * @var string
     */
    protected $eloquentClass = Model::class;
}
