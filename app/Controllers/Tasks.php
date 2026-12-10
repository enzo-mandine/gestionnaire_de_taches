<?php

namespace App\Controllers;

class Tasks extends BaseController
{
    public function taskBoard(): string
    {
        return view('tasks/taskBoard');
    }
}
