<?php

namespace Administration\Migration;

use Unicaen\BddAdmin\Migration\MigrationAction;

class v25MissionTauxCongesPayes extends MigrationAction
{


    public function description(): string
    {
        return "Taux de congés payés des missions désormais paramétrable par statut";
    }



    public function utile(): bool
    {
        return $this->manager()->hasNewColumn('STATUT', 'MISSION_TAUX_CONGES_PAYES');
    }



    public function after(): void
    {
        $bdd = $this->getBdd();

        // Reprise du paramètre global, appliqué jusqu'ici à toutes les missions, pour ne rien changer au fonctionnement existant.
        $valeur = $bdd->selectOne("SELECT valeur FROM parametre WHERE nom = 'taux_conges_payes'", [], 'VALEUR');
        $taux   = (float)str_replace(',', '.', (string)$valeur);

        if (!$taux) {
            $this->logMsg("Pas de taux de congés payés global : aucun statut n'aura de congés payés sur les missions");
            return;
        }

        try {
            $bdd->exec("UPDATE statut SET mission_taux_conges_payes = :taux", ['taux' => $taux]);
            $this->logMsg("Taux de congés payés des missions initialisé à " . ($taux * 100) . "% sur tous les statuts");
        } catch (\Exception $e) {
            $this->logError($e->getMessage());
        }
    }
}
