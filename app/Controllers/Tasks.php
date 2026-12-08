<?php

namespace App\Controllers;

class Tasks extends BaseController
{
    public function taskBoard(): string
    {
        $tasks = [
            [
                'title' => 'Préparer le planning de la semaine',
                'description' => 'Lister les priorités et organiser les créneaux de travail.',
                'status' => 'pending',
                'priority' => 'haute',
                'due_date' => '2026-12-10',
                'created_at' => '2026-12-08 09:00:00',
            ],
            [
                'title' => 'Répondre aux courriels importants',
                'description' => 'Faire le tri dans la boîte de réception et traiter les urgences.',
                'status' => 'pending',
                'priority' => 'moyenne',
                'due_date' => '2026-12-11',
                'created_at' => '2026-12-08 09:30:00',
            ],
            [
                'title' => 'Créer le tableau de suivi',
                'description' => 'Mettre en place les colonnes et les indicateurs du projet.',
                'status' => 'in_progress',
                'priority' => 'haute',
                'due_date' => '2026-12-09',
                'created_at' => '2026-12-07 14:15:00',
            ],
            [
                'title' => 'Relire la documentation',
                'description' => 'Vérifier les consignes avant la prochaine livraison.',
                'status' => 'in_progress',
                'priority' => 'basse',
                'due_date' => '2026-12-12',
                'created_at' => '2026-12-07 16:00:00',
            ],
            [
                'title' => 'Mettre à jour les dépendances',
                'description' => 'Installer les mises à jour validées et contrôler les tests.',
                'status' => 'completed',
                'priority' => 'moyenne',
                'due_date' => '2026-12-06',
                'created_at' => '2026-12-06 10:20:00',
            ],
            [
                'title' => "Planifier la réunion d'équipe",
                'description' => "Envoyer une invitation avec l'ordre du jour.",
                'status' => 'completed',
                'priority' => 'basse',
                'due_date' => '2026-12-05',
                'created_at' => '2026-12-05 11:45:00',
            ],
        ];

        return view('tasks/taskBoard', ['tasks' => $tasks]);
    }
}
