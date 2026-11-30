<?php

namespace Administration\Migration;

use Unicaen\BddAdmin\Migration\MigrationAction;

class v25ChampsAutres extends MigrationAction
{
    /**
     * Tables dont les colonnes CODES_CORRESP_* deviennent des champs AUTRE_*
     */
    private const TABLES = ['DISCIPLINE', 'STATUT'];

    /**
     * Paramètres de libellés à renommer : ancien préfixe => nouveau préfixe
     */
    private const PARAMETRES = [
        'discipline_codes_corresp_'         => 'discipline_autre_',
        'statut_intervenant_codes_corresp_' => 'statut_intervenant_autre_',
    ];



    public function description(): string
    {
        return "Renommage des colonnes CODES_CORRESP_* en AUTRE_* pour les disciplines et les statuts (champs autres)";
    }



    public function utile(): bool
    {
        foreach (self::TABLES as $table) {
            if ($this->manager()->hasColumn($table, 'CODES_CORRESP_1')) {
                return true;
            }
        }

        return false;
    }



    public function before()
    {
        $bdd = $this->getBdd();

        foreach (self::TABLES as $table) {
            for ($i = 1; $i <= 4; $i++) {
                if ($this->manager()->hasColumn($table, 'CODES_CORRESP_' . $i)) {
                    $this->logMsg("$table : renommage de CODES_CORRESP_$i en AUTRE_$i");
                    $bdd->exec("ALTER TABLE $table RENAME COLUMN CODES_CORRESP_$i TO AUTRE_$i");
                }
            }
            // AUTRE_5 sera créée par la mise à jour de la DDL
        }

        // Les libellés paramétrés sont conservés : on renomme les paramètres avant que la mise à jour des données ne crée les nouveaux
        foreach (self::PARAMETRES as $ancien => $nouveau) {
            for ($i = 1; $i <= 4; $i++) {
                $bdd->exec(
                    "UPDATE parametre SET nom = :nouveau WHERE nom = :ancien",
                    ['ancien' => $ancien . $i . '_libelle', 'nouveau' => $nouveau . $i . '_libelle']
                );
            }
        }
    }

}
