<?php

namespace Contrat\Assertion;

use Administration\Entity\Db\Parametre;
use Administration\Service\ParametresServiceAwareTrait;
use Application\Provider\Privileges;
use Application\Service\Traits\ContextServiceAwareTrait;
use Contrat\Controller\ContratController;
use Contrat\Entity\Db\Contrat;
use Contrat\Service\ContratServiceAwareTrait;
use Unicaen\Framework\Authorize\AbstractAssertion;
use Intervenant\Entity\Db\Intervenant;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Lieu\Entity\Db\Structure;
use Unicaen\Framework\Authorize\UnAuthorizedException;
use Workflow\Entity\Db\WorkflowEtape;
use Workflow\Service\WorkflowServiceAwareTrait;

// sous réserve que vous utilisiez les privilèges d'UnicaenAuth et que vous ayez généré votre fournisseur


/**
 * Description of ContratAssertion
 *
 * @author LECLUSE Laurent <laurent.lecluse at unicaen.fr>
 */
class ContratAssertion extends AbstractAssertion
{
    use ParametresServiceAwareTrait;
    use ContratServiceAwareTrait;
    use ContextServiceAwareTrait;


    /**
     * @return \Application\Service\ContextService|null
     */
    public function getContextService(): ?\Application\Service\ContextService
    {
        return $this->getServiceContext();
    }



    use WorkflowServiceAwareTrait;


    /**
     * @param ResourceInterface $entity
     * @param string            $privilege
     *
     * @return boolean
     */
    protected function assertEntity(ResourceInterface $entity, $privilege = null): bool
    {
        $intervenant = $this->getParam(Intervenant::class)
            ?? $this->getParam(Contrat::class)?->getIntervenant();

        if (!$this->isEtapeAccessible($intervenant)) {
            return false;
        };

        // Hors consultation, aucune action si l'étape est en lecture seule (contraintes du workflow non remplies)
        $consultation = in_array($privilege, [
            Privileges::CONTRAT_VISUALISATION,
            Privileges::CONTRAT_PROJET_GENERATION,
            Privileges::CONTRAT_CONTRAT_GENERATION,
        ], true);
        if (!$consultation && $entity instanceof Contrat && !$this->assertWorkflowEditable($entity->getIntervenant() ?? $intervenant, $entity->getStructure())) {
            return false;
        }

        switch (true) {
            case $entity instanceof Contrat:
                switch ($privilege) {
                    case Privileges::CONTRAT_PROJET_GENERATION:
                    case Privileges::CONTRAT_CONTRAT_GENERATION:
                    case Privileges::CONTRAT_ENVOI_EMAIL:
                        return true;
                    case Privileges::CONTRAT_VISUALISATION:
                        return $this->assertVisualisation($entity);

                    case Privileges::CONTRAT_CREATION:
                        return $this->assertCreation($entity);

                    case Privileges::CONTRAT_VALIDATION:
                        return $this->assertValidation($entity);

                    case Privileges::CONTRAT_DEPOT_RETOUR_SIGNE:
                        return $this->assertDepotRetourSigne($entity);

                    case Privileges::CONTRAT_ENVOYER_SIGNATURE_ELECTRONIQUE:
                        return $this->assertEnvoyerSignatureElectronique($entity);

                    case Privileges::CONTRAT_SAISIE_DATE_RETOUR_SIGNE:
                        return $this->assertSaisieDateRetour($entity);

                    case Privileges::CONTRAT_DEVALIDATION:
                        return $this->assertDevalidation($entity);

                    case Privileges::CONTRAT_SUPPRESSION:
                        return $this->assertSuppression($entity);
                }
                break;
        }

        throw new UnAuthorizedException('Action interdite pour la resource ' . $entity->getResourceId() . ', privilège ' . $privilege);
    }



    protected function assertVisualisation(Contrat $contrat): bool
    {
        return $this->assertRole($contrat);
    }



    protected function assertRole(Contrat $contrat, $checkStructure = true): bool
    {
        if ($intervenant = $this->getServiceContext()->getIntervenant()) {
            if (!$this->assertIntervenant($contrat, $intervenant)) return false;
        }

        if ($checkStructure && ($structure = $this->getServiceContext()->getStructure())) {
            if (!$this->assertStructure($contrat, $structure)) return false;
        }

        return true;
    }



    protected function assertIntervenant(Contrat $contrat, Intervenant $intervenant): bool
    {
        return $contrat->getIntervenant() == $intervenant;
    }



    protected function assertStructure(Contrat $contrat, Structure $structure): bool
    {
        return $contrat->getStructure() == null || $contrat->getStructure()->inStructure($structure);
    }

    protected function assertDepotRetourSigne(Contrat $contrat): bool
    {
        return $this->asserts([
                                  $this->assertRole($contrat),
                                  !$contrat->estUnProjet(),
                              ]);
    }



    protected function assertCreation(Contrat $contrat): bool
    {
        return $this->asserts([
                                  $this->assertRole($contrat),
                                  $this->assertWorkflow($contrat),
                              ]);
    }



    protected function assertWorkflow(Contrat $contrat): bool
    {
        $feuilleDeRoute = $this->getServiceWorkflow()->getFeuilleDeRoute($contrat->getIntervenant(), $contrat->getStructure());
        $wfEtape        = $feuilleDeRoute->get(WorkflowEtape::CONTRAT);

        return $wfEtape?->isAllowed() ?? false;
    }



    protected function assertValidation(Contrat $contrat): bool
    {
        return $this->asserts([
                                  $this->assertRole($contrat),
                                  !$contrat->getValidation(),
                              ]);
    }



    protected function assertEnvoyerSignatureElectronique(Contrat $contrat): bool
    {


        return $this->asserts([
                                  $this->assertRole($contrat),
                                  !$contrat->estUnProjet(),
                                  $contrat->getValidation(),
                              ]);
    }



    protected function assertSaisieDateRetour(Contrat $contrat): bool
    {
        return $this->asserts([
                                  $this->assertRole($contrat),
                                  !$contrat->estUnProjet(),

                              ]);
    }



    protected function assertDevalidation(Contrat $contrat): bool
    {
        //Si j'ai un signature electronique sur le contrat je ne peux plus le dévalider
        if ($contrat->getProcessSignature()) {
            return false;
        }
        if (!$contrat->estUnAvenant()) {
            $contratService = $this->getServiceContrat();
            $devalid        = !$contratService->hasAvenant($contrat);
        } else {
            $devalid = true;
        }

        $contratDirectResult = $this->getServiceParametres()->get('contrat_direct');
        $contratDirect       = ($contratDirectResult == Parametre::CONTRAT_DIRECT);

        return $this->asserts([
                                  $this->assertRole($contrat),
                                  $contrat->getValidation() && !$contratDirect,
                                  !$contrat->getDateRetourSigne(),
                                  $devalid,
                              ]);
    }



    protected function assertSuppression(Contrat $contrat): bool
    {
        if (!$contrat->estUnAvenant()) {
            $devalid = $contrat->getIntervenant()->getAvenantEnfant($contrat)->count() < 1; // on ne peut supprimer un contrat que si aucun avenant n'existe
        } else {
            $devalid = true;
        }

        $contratDirectResult = $this->getServiceParametres()->get('contrat_direct');
        $contratDirect       = ($contratDirectResult == Parametre::CONTRAT_DIRECT);

        return $this->asserts([
                                  $devalid,
                                  $this->assertRole($contrat),
                                  !$contrat->getValidation() || $contratDirect,
                                  !$contrat->getDateRetourSigne(),
                              ]);
    }



    protected function assertController(string $controller, ?string $action): bool
    {
        switch ($controller . '.' . $action) {
            // Consultation : possible même si l'étape est en lecture seule
            case ContratController::class . '.index':
            case ContratController::class . '.exporter':
                $intervenant = $this->getParam(Intervenant::class)
                    ?? $this->getParam(Contrat::class)?->getIntervenant();

                return $this->isEtapeAccessible($intervenant);

            // Actions : l'étape doit être modifiable
            case ContratController::class . '.creer':
            case ContratController::class . '.creerMission':
            case ContratController::class . '.supprimer':
            case ContratController::class . '.valider':
            case ContratController::class . '.devalider':
            case ContratController::class . '.deposerFichier':
            case ContratController::class . '.supprimerFichier':
            case ContratController::class . '.saisirRetour':
            case ContratController::class . '.creerProcessSignature':
            case ContratController::class . '.supprimerProcessSignature':
            case ContratController::class . '.rafraichirProcessSignature':
                $contrat     = $this->getParam(Contrat::class);
                $intervenant = $this->getParam(Intervenant::class) ?? $contrat?->getIntervenant();

                return $this->isEtapeAccessible($intervenant)
                    && $this->assertWorkflowEditable($intervenant, $contrat?->getStructure());
            default:
                throw new UnAuthorizedException('Action de contrôleur ' . $controller . ':' . $action . ' non traitée');
        }
    }



    /**
     * Les actions sur les contrats sont autorisées : l'étape n'est pas en lecture seule
     * (contraintes du workflow remplies pour la composante du contrat, ou du contexte)
     */
    protected function assertWorkflowEditable(?Intervenant $intervenant, ?Structure $structure = null): bool
    {
        if (!$intervenant) {
            return false;
        }

        return $this->getServiceWorkflow()->getFeuilleDeRoute($intervenant, $structure)
                   ->get(WorkflowEtape::CONTRAT)?->isEditable() ?? false;
    }



    /**
     * @param Intervenant $intervenant
     * @return bool
     */
    public function isEtapeAccessible(mixed $intervenant): bool
    {
        if (!$intervenant) {
            return false;
        }

        $wfEtape = $this
            ->getServiceWorkflow()
            ->getFeuilleDeRoute($intervenant)
            ->get(WorkflowEtape::CONTRAT);

        return $wfEtape?->isAllowed() ?? false;
    }
}