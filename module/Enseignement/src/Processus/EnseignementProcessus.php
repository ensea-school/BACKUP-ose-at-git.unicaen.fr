<?php

namespace Enseignement\Processus;

use Administration\Service\ParametresServiceAwareTrait;
use Application\Processus\AbstractProcessus;
use Application\Service\Traits\ContextServiceAwareTrait;
use Application\Service\Traits\PeriodeServiceAwareTrait;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\QueryBuilder;
use Enseignement\Entity\Db\Service;
use Enseignement\Entity\Db\VolumeHoraire;
use Enseignement\Service\ServiceServiceAwareTrait;
use Enseignement\Service\VolumeHoraireServiceAwareTrait;
use Intervenant\Entity\Db\Intervenant;
use Intervenant\Service\IntervenantService;
use Intervenant\Service\IntervenantServiceAwareTrait;
use Lieu\Service\StructureServiceAwareTrait;
use OffreFormation\Service\Traits\ElementPedagogiqueServiceAwareTrait;
use OffreFormation\Service\Traits\EtapeServiceAwareTrait;
use OffreFormation\Service\Traits\TypeInterventionServiceAwareTrait;
use OffreFormation\Service\TypeInterventionService;
use Paiement\Service\MotifNonPaiementService;
use Service\Entity\Db\TypeVolumeHoraire;
use Service\Entity\Recherche;
use Service\Service\EtatVolumeHoraireService;
use Service\Service\EtatVolumeHoraireServiceAwareTrait;
use Service\Service\TypeVolumeHoraireServiceAwareTrait;


/**
 * Description of EnseignementProcessus
 *
 * @author LECLUSE Laurent <laurent.lecluse at unicaen.fr>
 */
class EnseignementProcessus extends AbstractProcessus
{
    use ContextServiceAwareTrait;
    use VolumeHoraireServiceAwareTrait;
    use ElementPedagogiqueServiceAwareTrait;
    use StructureServiceAwareTrait;
    use EtapeServiceAwareTrait;
    use PeriodeServiceAwareTrait;
    use TypeInterventionServiceAwareTrait;
    use IntervenantServiceAwareTrait;
    use ParametresServiceAwareTrait;
    use TypeVolumeHoraireServiceAwareTrait;
    use ServiceServiceAwareTrait;
    use EtatVolumeHoraireServiceAwareTrait;


    /**
     * @param Recherche $recherche
     *
     * @return array|Service[]
     */
    public function getEnseignements(Recherche $recherche): array
    {
        if ($this->getServiceContext()->getIntervenant()) {
            $intervenant = $this->getServiceContext()->getIntervenant();
        } else {
            $intervenant = $recherche->getIntervenant();
        }

        $service                   = $this->getServiceService();
        $volumeHoraireService      = $this->getServiceVolumeHoraire();
        $elementPedagogiqueService = $this->getServiceElementPedagogique();
        $structureService          = $this->getServiceStructure();
        $etapeService              = $this->getServiceEtape();
        $periodeService            = $this->getServicePeriode();
        $intervenantService        = $this->getServiceIntervenant();

        $qb = $service->initQuery()[0];
        /* @var $qb \Doctrine\ORM\QueryBuilder */

        //@formatter:off
        $service
            ->join(     IntervenantService::class,  $qb, 'intervenant',        ['id', 'nomUsuel', 'prenom', 'sourceCode'] )
            ->leftJoin( $elementPedagogiqueService, $qb, 'elementPedagogique', ['id', 'code', 'sourceCode', 'libelle', 'histoDestruction', 'fi', 'fc', 'fa', 'tauxFi', 'tauxFc', 'tauxFa', 'tauxFoad'] )
            ->leftJoin( $volumeHoraireService,      $qb, 'volumeHoraire',      ['id', 'heures', 'autoValidation', 'horaireDebut', 'horaireFin', 'histoDestruction'] );

        $elementPedagogiqueService
            ->leftJoin( $structureService, $qb, 'structure', ['id', 'libelleCourt'] )
            ->leftJoin( $etapeService,     $qb, 'etape',     ['id', 'code', 'libelle', 'niveau', 'histoDestruction', 'sourceCode'] );

        $volumeHoraireService
            ->leftJoin( $periodeService,                 $qb, 'periode',          ['id', 'code', 'libelleLong', 'libelleCourt', 'ordre'] )
            ->leftJoin( TypeInterventionService::class,  $qb, 'typeIntervention', ['id', 'code', 'libelle', 'ordre'] )
            ->leftJoin( MotifNonPaiementService::class,  $qb, 'motifNonPaiement', ['id', 'libelleCourt', 'libelleLong'] )
            ->leftJoin( EtatVolumeHoraireService::class, $qb, 'etatVolumeHoraire',['id', 'code', 'libelle', 'ordre'] );
        //@formatter:on

        $aServ  = $service->getAlias();
        $aInt   = $intervenantService->getAlias();
        $aEtp   = $etapeService->getAlias();

        // Étape portée directement par le service (prioritaire, comme dans la vue)
        $qb->leftJoin("$aServ.etape", 'etpServ')
            ->addSelect('partial etpServ.{id, code, libelle, niveau, histoDestruction, sourceCode}');

        // Filtres d'historique (comme la vue)
        // Les VH historisés ne sont pas filtrés ici : VolumeHoraireListe les ignore déjà,
        // et un filtre dans le WHERE tronquerait la collection hydratée par le fetch-join.
        $qb->andWhere("$aServ.histoDestruction IS NULL");
        $qb->andWhere("$aInt.histoDestruction IS NULL");

        $service->finderByContext($qb);
        $service->finderByFilterObject(
            $recherche,
            new \Laminas\Hydrator\ClassMethodsHydrator(false),
            $qb,
            null,
            ['typeVolumeHoraire', 'etatVolumeHoraire', 'etape']   // gérés à la main ci-dessous
        );

        // Type de VH (prévu / réalisé) et état (un VH validé compte aussi comme saisi).
        // Filtrage via EXISTS pour sélectionner les services sans restreindre leurs volumes horaires :
        if ($tvh = $recherche->getTypeVolumeHoraire()) {
            $evh = $recherche->getEtatVolumeHoraire();

            $criteres = [$this->existsVolumeHoraire($qb, $aServ, 'fVh', 'tvh', $evh ? 'ordreEtat' : null)];
            $qb->setParameter('tvh', $tvh);
            if ($evh) {
                $qb->setParameter('ordreEtat', $evh->getOrdre());
            }

            if ($tvh->isRealise()) {
                // En réalisé, les services ayant du prévu validé restent listés (cf. EnseignementsViewHelper::renderLigne)
                $criteres[] = $this->existsVolumeHoraire($qb, $aServ, 'fVhPrevu', 'tvhPrevu', 'ordreValide');
                $qb->setParameter('tvhPrevu', $this->getServiceTypeVolumeHoraire()->getPrevu());
                $qb->setParameter('ordreValide', $this->getServiceEtatVolumeHoraire()->getValide()->getOrdre());
            }

            $qb->andWhere($qb->expr()->orX(...$criteres));
        }

        // Étape : service.etape prioritaire, sinon étape de l'élément
        if ($etape = $recherche->getEtape()) {
            $qb->andWhere("COALESCE(etpServ.id, $aEtp.id) = :etapeId")
                ->setParameter('etapeId', $etape->getId());
        }

        if ($intervenant) {
            $service->finderByIntervenant($intervenant, $qb);
        }

        $structureService->orderBy($qb);
        $etapeService->orderBy($qb);
        $periodeService->orderBy($qb);
        $qb->orderBy($elementPedagogiqueService->getAlias() . '.code');
        $volumeHoraireService->orderBy($qb);
        $this->getServiceTypeIntervention()->orderBy($qb);

        if (!$intervenant && $this->getServiceContext()->getStructure()) {
            $service->finderByComposante($this->getServiceContext()->getStructure(), $qb);
        }

        return $service->getList($qb);
    }



    /**
     * Condition EXISTS : le service possède au moins un VH non historisé du type donné
     * (et, si précisé, dont l'état a un ordre supérieur ou égal au paramètre).
     **/
    private function existsVolumeHoraire(QueryBuilder $qb, string $serviceAlias, string $alias, string $tvhParam, ?string $ordreEtatParam): Expr\Func
    {
        $sub = $this->getServiceService()->getEntityManager()->createQueryBuilder()
            ->select("$alias.id")
            ->from(VolumeHoraire::class, $alias)
            ->andWhere("$alias.service = $serviceAlias")           // corrélation avec le service de la requête principale
            ->andWhere("$alias.histoDestruction IS NULL")
            ->andWhere("$alias.typeVolumeHoraire = :$tvhParam");

        if ($ordreEtatParam) {
            $sub->join("$alias.etatVolumeHoraire", "{$alias}Etat")
                ->andWhere("{$alias}Etat.ordre >= :$ordreEtatParam");
        }

        return $qb->expr()->exists($sub->getDQL());
    }



    public function initializeRealise(Intervenant $intervenant): ?TypeVolumeHoraire
    {
        $constatationServiceTvh = $this->getServiceParametres()->get('constatation_realise');
        $typeVolumeHoraire      = $this->getServiceTypeVolumeHoraire()->getByCode($constatationServiceTvh);

        if (!$typeVolumeHoraire) return null;

        $sql = "SELECT valide FROM tbl_service WHERE intervenant_id = :intervenant AND type_volume_horaire_id = :typeVolumeHoraire AND valide > 0";
        $res = $this->getEntityManager()->getConnection()->fetchOne($sql, [
            'intervenant'       => $intervenant->getId(),
            'typeVolumeHoraire' => $typeVolumeHoraire->getId(),
        ]);

        if ($res) {
            return $typeVolumeHoraire;
        } else {
            return null;
        }
    }



    public function initializePrevu(Intervenant $intervenant): ?TypeVolumeHoraire
    {
        $reportServiceTvh  = $this->getServiceParametres()->get('report_service');
        $typeVolumeHoraire = $this->getServiceTypeVolumeHoraire()->getByCode($reportServiceTvh);

        if (!$typeVolumeHoraire) return null;

        $intervenant = $this->getServiceIntervenant()->getPrecedent($intervenant);
        if (!$intervenant) return null;

        $sql = "SELECT valide FROM tbl_service WHERE intervenant_id = :intervenant AND type_volume_horaire_id = :typeVolumeHoraire AND valide > 0";
        $res = $this->getEntityManager()->getConnection()->fetchOne($sql, [
            'intervenant'       => $intervenant->getId(),
            'typeVolumeHoraire' => $typeVolumeHoraire->getId(),
        ]);

        if ($res) {
            return $typeVolumeHoraire;
        } else {
            return null;
        }
    }

}
