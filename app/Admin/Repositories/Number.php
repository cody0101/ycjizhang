<?php

namespace App\Admin\Repositories;

use App\Models\Numbers as Model;
use Dcat\Admin\Repositories\EloquentRepository;

class Number extends EloquentRepository
{
    /**
     * Model.
     *
     * @var string
     */
    protected $eloquentClass = Model::class;
}
