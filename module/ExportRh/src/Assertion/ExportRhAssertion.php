<?php

namespace ExportRh\Assertion;


use Application\Provider\Privileges;
use Application\Service\Traits\ContextServiceAwareTrait;
use ExportRh\Controller\ExportRhController;
use ExportRh\Service\ExportRhServiceAwareTrait;
use Unicaen\Framework\Application\Application;
use Unicaen\Framework\Authorize\AbstractAssertion;
use Intervenant\Entity\Db\Intervenant;
use Laminas\Permissions\Acl\Resource\ResourceInterface;
use Unicaen\Framework\Authorize\UnAuthorizedException;
use Workflow\Entity\Db\WorkflowEtape;
use Workflow\Service\WorkflowServiceAwareTrait;

/**
 * Description of ExportRhAssertion
 *
 * @author Antony Le Courtes <antony.lecourtes at unicaen.fr>
 */
class ExportRhAssertion extends AbstractAssertion
{
    use ExportRhServiceAwareTrait;
    use ContextServiceAwareTrait;
    use WorkflowServiceAwareTrait;


    protected function assertController(string $controller, ?string $action): bool
    {
        $intervenant = $this->getParam(Intervenant::class);
        if (!$intervenant) {
            return false;
        }

        switch ($controller . '.' . $action) {
            // Consultation : possible même si l'étape est en lecture seule
            case ExportRhController::class . '.exporter':
                return $this->assertIntervenantExportRh($intervenant);

            // Actions : l'étape ne doit pas être en lecture seule
            case ExportRhController::class . '.priseEnCharge':
            case ExportRhController::class . '.renouvellement':
            case ExportRhController::class . '.synchroniser':
                return $this->assertIntervenantExportRh($intervenant) && $this->assertEtapeEditable($intervenant);
        }

        throw new UnAuthorizedException('Action de contrôleur ' . $controller . ':' . $action . ' non traitée');
    }



    protected function assertEntity(ResourceInterface $entity, $privilege = null): bool
    {
        switch (true) {
            case $entity instanceof Intervenant:
                switch ($privilege) {
                    case Privileges::INTERVENANT_EXPORTER:
                        // Formulaire d'export (prise en charge, renouvellement, synchronisation) : action
                        return $this->assertIntervenantExportRh($entity) && $this->assertEtapeEditable($entity);
                }
                break;
        }

        throw new UnAuthorizedException('Action interdite pour la resource ' . $entity->getResourceId() . ', privilège ' . $privilege);
    }



    /**
     * Pas d'export si l'étape est en lecture seule (contraintes du workflow non remplies).
     * Étape absente du workflow de l'intervenant : pas de contrainte.
     */
    protected function assertEtapeEditable(Intervenant $intervenant): bool
    {
        $wfEtape = $this->getServiceWorkflow()->getFeuilleDeRoute($intervenant)->get(WorkflowEtape::EXPORT_RH);

        return $wfEtape ? $wfEtape->isEditable() : true;
    }



    protected function assertIntervenantExportRh(Intervenant $intervenant): bool
    {
        //Si le module export rh n'est pas activé alors on renvoie toujours false
        $config        = Application::getInstance()->container()->get('config');
        $exportRhActif = $config['export-rh']['actif'];
        if (!$exportRhActif) {
            return false;
        }

        return true;

        /*$config = $this->getMvcEvent()->getApplication()->getServiceManager()->get('Config');
        $anneeUniversitaireEnCours = $this->getServiceExportRh()->getAnneeUniversitaireEnCours();
        $anneeContexte             = $this->getServiceContext()->getAnnee();
        //Si nous ne sommes dans l'année universitaire en cours le module export reste inactif
        if ($anneeContexte->getId() == $anneeUniversitaireEnCours->getId() || $anneeContexte->getId() ==
        }*/


        //}

        // on teste au niveau du workflow
        $wfEtape = $this
            ->getServiceWorkflow()
            ->getFeuilleDeRoute($intervenant)
            ->get(WorkflowEtape::EXPORT_RH);

        return $wfEtape?->isAllowed() ?? false;
    }

}