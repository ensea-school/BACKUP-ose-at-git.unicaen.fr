<?php declare(strict_types=1);

namespace tests\TblContrat;

use Administration\Entity\Db\Parametre;
use Contrat\Tbl\Process\Model\Contrat;

final class CalculTauxCongesPayesTest extends TblContratTestCase
{
    private const INTERVENANT_ID = 1;



    protected function setUp(): void
    {
        parent::setUp();

        $this->useParametres([
            Parametre::AVENANT     => Parametre::AVENANT_AUTORISE,
            Parametre::CONTRAT_MIS => Parametre::CONTRAT_MIS_MISSION,
            Parametre::CONTRAT_ENS => Parametre::CONTRAT_ENS_GLOBAL,
        ]);
    }



    /**
     * Simule le taux de congés payés porté par le statut de l'intervenant (STATUT.MISSION_TAUX_CONGES_PAYES)
     */
    private function useTauxCongesPayesStatut(?float $taux): void
    {
        \Closure::bind(function (int $intervenantId, ?float $taux) {
            $this->tauxCongesPayesParIntervenant[$intervenantId] = $taux;
        }, $this->process, $this->process)(self::INTERVENANT_ID, $taux);
    }



    private function makeContrat(bool $isMission): Contrat
    {
        $contrat                = new Contrat();
        $contrat->id            = 1;
        $contrat->intervenantId = self::INTERVENANT_ID;
        $contrat->isMission     = $isMission;

        return $contrat;
    }



    public function testMissionAvecTauxStatut()
    {
        $this->useTauxCongesPayesStatut(0.3);

        $contrat = $this->makeContrat(true);
        $this->process->calculTauxCongesPayes($contrat);

        self::assertEquals(0.3, $contrat->tauxCongesPayes);
    }



    public function testMissionSansTauxStatut()
    {
        $this->useTauxCongesPayesStatut(null);

        $contrat = $this->makeContrat(true);
        $this->process->calculTauxCongesPayes($contrat);

        self::assertEquals(0, $contrat->tauxCongesPayes);
    }



    public function testEnseignements()
    {
        $this->useTauxCongesPayesStatut(0.3);

        $contrat = $this->makeContrat(false);
        $this->process->calculTauxCongesPayes($contrat);

        self::assertEquals(0, $contrat->tauxCongesPayes);
    }
}
