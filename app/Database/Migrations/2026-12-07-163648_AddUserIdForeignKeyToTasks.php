<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUserIdForeignKeyToTasks extends Migration
{
    public function up()
    {
        $tasksTable = $this->db->escapeIdentifiers($this->db->DBPrefix . 'tasks');
        $usersTable = $this->db->escapeIdentifiers($this->db->DBPrefix . 'users');
        $userIdColumn = $this->db->escapeIdentifiers('user_id');
        $idColumn = $this->db->escapeIdentifiers('id');
        $foreignKeyName = $this->db->escapeIdentifiers($this->db->DBPrefix . 'tasks_user_id_foreign');

        if ($this->db->DBDriver === 'SQLite3') {
            $this->db->query(
                "ALTER TABLE {$tasksTable} ADD COLUMN {$userIdColumn} INTEGER NULL "
                . "REFERENCES {$usersTable}({$idColumn}) ON DELETE SET NULL",
            );

            return;
        }

        $this->db->query(
            "ALTER TABLE {$tasksTable} ADD COLUMN {$userIdColumn} INT UNSIGNED NULL, "
            . "ADD CONSTRAINT {$foreignKeyName} "
            . "FOREIGN KEY ({$userIdColumn}) REFERENCES {$usersTable}({$idColumn}) ON DELETE SET NULL",
        );
    }

    public function down()
    {
        if (! $this->db->fieldExists('user_id', 'tasks')) {
            return;
        }

        $foreignKeys = $this->db->getForeignKeyData('tasks');

        if ($this->db->DBDriver === 'SQLite3') {
            $tasksTable = $this->db->DBPrefix . 'tasks';
            $table = (new \CodeIgniter\Database\SQLite3\Table($this->db, $this->forge))
                ->fromTable($tasksTable);

            foreach ($foreignKeys as $name => $foreignKey) {
                if (in_array('user_id', $foreignKey->column_name, true)) {
                    $table->dropForeignKey($name);
                }
            }

            $table->dropColumn('user_id')->run();

            return;
        }

        foreach ($foreignKeys as $name => $foreignKey) {
            if (in_array('user_id', $foreignKey->column_name, true)) {
                $this->forge->dropForeignKey('tasks', $name);
            }
        }

        $this->forge->dropColumn('tasks', 'user_id');
    }
}
