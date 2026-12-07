<?php

namespace App\Models;

use CodeIgniter\Model;

class Task extends Model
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
    ];

    protected $useTimestamps = true;
}
