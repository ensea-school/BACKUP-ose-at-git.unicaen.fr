<?php

namespace Mission\Assertion;

use Application\Provider\Privileges;
use Application\Service\Traits\ContextServiceAwareTrait;
use Mission\Controller\OffreEmploiController;
use Unicaen\Framework\Authorize\AbstractAssertion;
use Unicaen\Framework\Authorize\UnAuthorizedException;
use Unicaen\Framework\Navigation\Page;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Lieu\Entity\Db\Structure;
use Mission\Entity\Db\Candidature;
use Mission\Entity\Db\OffreEmploi;
use UnicaenApp\Service\EntityManagerAwareInterface;
use UnicaenApp\Service\EntityManagerAwareTrait;
use Workflow\Entity\Db\WorkflowEtape;
use Workflow\Service\WorkflowServiceAwareTrait;


/**
 * Description of MissionAssertion
 *
 * @author Antony Le Courtes <antony.lecourtes at unicaen.fr>
 */
class OffreEmploiAssertion extends AbstractAssertion implements EntityManagerAwareInterface
{
    use EntityManagerAwareTrait;
    use WorkflowServiceAwareTrait;
    use ContextServiceAwareTrait;


    protected function assertPage(Page $page): bool
    {
        $page = $page->getData();
        switch ($page['route']) {
            case 'candidature':
            case 'offre-emploi':
                //Si il n'y a pas d'offre d'emploi alors il ne peut pas y avoir des candidatures
                if (!$this->canHaveCandidature() || !$this->canHaveOffreEmploi()) {
                    return false;
                }

                return true;
        }

        return true;
    }



    protected function assertEntity(?ResourceInterface $entity = null, $privilege = null): bool
    {
        if ($privilege && !$this->authorize->isAllowedPrivilege($privilege)) return false;

        switch (true) {
            case $entity instanceof OffreEmploi:
                switch ($privilege) {
                    case Privileges::MISSION_OFFRE_EMPLOI_VISUALISATION:
                        return $this->assertOffreEmploiVisualisation($entity);
                    case Privileges::MISSION_OFFRE_EMPLOI_MODIFIER:
                        return $this->assertOffreEmploiEdition($entity);
                    case Privileges::MISSION_OFFRE_EMPLOI_VALIDER:
                        return $this->assertOffreEmploiValidation($entity);
                    case Privileges::MISSION_OFFRE_EMPLOI_POSTULER:
                        return $this->assertOffreEmploiPostuler($entity);
                    case Privileges::MISSION_CANDIDATURE_VISUALISATION:
                        return $this->assertCandidatureVisualisation($entity);
                    case Privileges::MISSION_OFFRE_EMPLOI_SUPPRESSION:
                        return $this->assertOffreEmploiSupprimer($entity);
                }
                break;
            case $entity instanceof Candidature:
                switch ($privilege) {
                    case Privileges::MISSION_CANDIDATURE_VALIDER:
                        return $this->canValiderRefuserCandidature($entity);
                    case Privileges::MISSION_CANDIDATURE_REFUSER:
                        return $this->canValiderRefuserCandidature($entity);
                }
                break;
        }

        return true;
    }



    protected function assertController(string $controller, ?string $action): bool
    {

        $candidature = $this->getParam(Candidature::class);
        $offreEmploi = $this->getParam(OffreEmploi::class);


        switch ($controller . '.' . $action) {
            case OffreEmploiController::class . '.accepterCandidature':
                return $this->canValiderRefuserCandidature($candidature);
            case OffreEmploiController::class . '.candidature':
                return $this->canHaveCandidature();
            case OffreEmploiController::class . '.saisir':
                return $this->canModifierOffreEmploi($offreEmploi);
            case OffreEmploiController::class . '.supprimer':
                return $this->canSupprimerOffreEmploi($offreEmploi);
            default:
                throw new UnAuthorizedException('Action de contrôleur ' . $controller . ':' . $action . ' non traitée');
        }

    }



    protected function assertOffreEmploiVisualisation(OffreEmploi $offre): bool
    {
        return $this->asserts(
            $this->assertStructure($offre->getStructure()),
        );
    }



    protected function assertStructure(?Structure $structure): bool
    {
        if (!$structure) {
            return true;
        }

        if (!$this->getServiceContext()->getStructure()) {
            return true;
        }

        return $structure->inStructure($this->getServiceContext()->getStructure());
    }



    protected function assertOffreEmploiEdition(OffreEmploi $offre): bool
    {


        return $this->asserts([
                                  $this->getServiceContext()->getAffectation(),
                                  $offre->canSaisie(),
                                  $this->assertOffreEmploi($offre),
                              ]);
    }



    protected function assertOffreEmploi(OffreEmploi $offre): bool
    {
        return $this->asserts([
                                  $this->assertStructure($offre->getStructure()),
                              ]);
    }



    protected function assertOffreEmploiValidation(OffreEmploi $offre): bool
    {

        return $this->asserts([
                                  $this->getServiceContext()->getAffectation(),
                                  $this->assertOffreEmploi($offre),
                              ]);
    }



    protected function assertOffreEmploiPostuler(OffreEmploi $offre): bool
    {

        //On vérifier que l'on a bien un contexte avec un intervenant
        if (!$this->getServiceContext()->getIntervenant() || !$offre->isValide()) {
            return false;
        }


        return true;
    }



    protected function assertCandidatureVisualisation(OffreEmploi $offre): bool
    {
        return $this->asserts([
                                  $this->getServiceContext()->getAffectation(),
                              ]);
    }



    protected function assertOffreEmploiSupprimer(OffreEmploi $offre): bool
    {
        return $this->asserts([
                                  !$offre->isValide(),
                                  $this->getServiceContext()->getAffectation(),
                                  $this->assertOffreEmploi($offre),
                              ]);
    }



    protected function canHaveCandidature(): bool
    {
        $query = <<<'SQL'
        SELECT id 
        FROM offre_emploi 
        WHERE histo_destruction IS NULL 
          AND validation_id IS NOT NULL
        SQL;

        $conn = $this->getEntityManager()->getConnection();
        if (false === $conn->executeQuery($query)->fetchOne()) {
            return false;
        }

        return true;
    }



    protected function canHaveOffreEmploi(): bool
    {
        $query = <<<'SQL'
        SELECT
        a.id
        FROM affectation a
        WHERE EXISTS (
            SELECT 1
            FROM role_privilege rp
            JOIN privilege p
                ON p.id = rp.privilege_id
            WHERE rp.role_id = a.role_id
              AND p.code = 'offre-emploi-ajouter'
        )
        SQL;

        $conn = $this->getEntityManager()->getConnection();
        if (false === $conn->executeQuery($query, ['privilege_code' => 'offre-emploi-ajouter'])->fetchOne()) {
            return false;
        }

        return true;
    }



    protected function canValiderRefuserCandidature(Candidature $candidature): bool
    {
        $feuilleDeRoute = $this->getServiceWorkflow()->getFeuilleDeRoute($candidature->getIntervenant(), $candidature->getOffre()->getStructure());
        $wfEtape        = $feuilleDeRoute->get(WorkflowEtape::CANDIDATURE_VALIDATION);
        $structureOffre = $candidature->getOffre()->getStructure();

        // Action : l'étape doit être modifiable (pas en lecture seule)
        return $wfEtape && $wfEtape->isEditable() && $this->assertStructure($structureOffre);
    }



    protected function canModifierOffreEmploi(?OffreEmploi $offreEmploi): bool
    {
        // Création d'une nouvelle offre : pas d'entité, seul le privilège compte
        if (!$offreEmploi) {
            return true;
        }

        $structureOffre = $offreEmploi->getStructure();


        if ($offreEmploi->isValide() || !$this->assertStructure($structureOffre)) {
            return false;
        }

        return true;
    }



    protected function canSupprimerOffreEmploi(OffreEmploi $offreEmploi): bool
    {
        $structureOffre = $offreEmploi->getStructure();
        $candidatures   = $offreEmploi->getCandidatures();

        return empty($candidatures) && !$this->assertStructure($structureOffre);

    }


}