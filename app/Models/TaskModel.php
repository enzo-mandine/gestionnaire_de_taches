<?php

namespace App\Models;

use CodeIgniter\Model;

class TaskModel extends Model
{
    protected $table         = 'tasks';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'title',
        'status',
        'priority',
        'due_date',
        'user_id',
        'description',
    ];

    protected $useTimestamps = true;
}
