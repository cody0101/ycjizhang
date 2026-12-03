<?php

namespace App\Admin\Repositories;

use App\Models\MessageRecord as Model;
use Dcat\Admin\Repositories\EloquentRepository;

class MessageRecord extends EloquentRepository
{
    /**
     * Model.
     *
     * @var string
     */
    protected $eloquentClass = Model::class;
}
