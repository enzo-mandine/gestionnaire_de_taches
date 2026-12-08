<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPriorityAndDueDateToTasks extends Migration
{
    public function up()
    {
        $this->forge->addColumn('tasks', [
            'priority' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'due_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('tasks', 'priority');
        $this->forge->dropColumn('tasks', 'due_date');
    }
}
