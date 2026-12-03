<?php

namespace Application\View\Helper;

use Application\Service\NavbarService;
use Application\Service\Traits\ContextServiceAwareTrait;
use Unicaen\Framework\Navigation\Navigation;
use Unicaen\Framework\Navigation\Page;
use Unicaen\Framework\Router\Router;
use Unicaen\Framework\User\UserManager;
use Laminas\View\Helper\AbstractHtmlElement;
use Lieu\Service\StructureServiceAwareTrait;
use UnicaenApp\Traits\SessionContainerTrait;
use Intervenant\Entity\Db\Intervenant;
use Intervenant\Service\IntervenantService;
use Utilisateur\Entity\Db\Role;
use Utilisateur\Provider\UserProvider;
use Workflow\Service\WorkflowService;

/**
 * Description of UtilisateurViewHelper
 *
 * @author Laurent LÉCLUSE <laurent.lecluse at unicaen.fr>
 */
class LayoutViewHelper extends AbstractHtmlElement
{
    use ContextServiceAwareTrait;
    use StructureServiceAwareTrait;
    use SessionContainerTrait;


    public function __construct(
        private readonly NavbarService $navbarService,
        private readonly Navigation    $navigation,
        private readonly UserManager   $userManager,
        private readonly Router        $router,
        private readonly UserProvider  $userProvider,
        private readonly WorkflowService $workflowService,
        private readonly IntervenantService $intervenantService,
    )
    {

    }



    public function __invoke(): self
    {
        return $this;
    }



    public function navbarData(): array
    {
        return [
            'appName'   => $this->navbarService->appName(),
            'appTitle'  => $this->navbarService->appTitle(),
            'appUrl'    => $this->navbarService->appUrl(),
            'annees'    => $this->navbarService->annees(),
            'annee'     => $this->navbarService->annee(),
            'menuItems' => $this->navbarService->menuItems(),
            'connexion' => $this->connexionData(),
            //'menuActive' => $this->
        ];
    }



    public function connexionData(): array
    {
        if (!$this->userManager->isConnected()) {
            return ['connecte' => false];
        }

        $user           = $this->userManager->getUser();
        $profile        = $this->userManager->getProfile();
        $needStructures = false;
        $roles          = [];

        $ps = $this->userManager->getProfiles();
        foreach ($ps as $p) {
            /** @var Role $role */
            $r = $p->getContext('role');

            if (!$needStructures && $r?->getPeutChangerStructure()) {
                $needStructures = true;
            }
            $roles[$p->getId()] = [
                'libelle'              => $p->getDisplayName(),
                'peutChangerStructure' => $r?->getPeutChangerStructure() ?? false,
            ];
        }

        $structures = [];
        if ($needStructures) {
            $structures = $this->getStructures();
        }

        return [
            'utilisateurNom'    => $user->getDisplayName(),
            'roleNom'           => $profile?->getDisplayName() ?? 'Authentifié(e)',
            'roleId'            => $profile?->getId(),
            'connecte'          => true,
            'usurpationEnabled' => $this->userManager->isUsurpationEnabled(),
            'usurpationEnCours' => $this->userManager->isUsurpationEnCours(),
            'roles'             => $roles,
            'route'             => $this->router->getCurrentRoute()?->getName(),
            'structureId'       => $this->userProvider->getCustomStructure()?->getId(),
            'structures'        => $structures,
        ];
    }



    /**
     * @return array|Page[]
     */
    public function footerData(): array
    {
        $pages = $this->navigation->home->getPages();
        foreach ($pages as $pn => $page) {
            if (!$page->isFooter()) {
                unset($pages[$pn]);
            }
        }

        return $pages;
    }



    /**
     * @return array|Page[]
     */
    public function menuData(): array
    {
        $currentPage = $this->navigation->getCurrentPage();

        if (!$currentPage) {
            return [];
        }

        if ($currentPage->getParent() === $this->navigation->home) {
            return [];
        }

        $refPage = $this->navigation->getCurrentSubHomePage();

        if (!$refPage) {
            return [];
        }

        $pages = $refPage->getVisiblePages();

        if ($refPage->getName() !== 'intervenant' || !($intervenant = $this->getMenuIntervenant())) {
            return $pages;
        }

        $feuilleDeRoute = $this->workflowService->getFeuilleDeRoute($intervenant);
        $ordres         = [];
        foreach ($feuilleDeRoute->getEtapes() as $etape) {
            $ordres[$etape->workflowEtape->getRoute()][] = $etape->numero;
        }

        uasort($pages, function (Page $pageA, Page $pageB) use ($ordres): int {
            $ordrePage = static function (Page $page) use ($ordres): ?int {
                $ordresPage = $ordres[$page->getRoute()] ?? [];

                return $ordresPage ? min($ordresPage) : null;
            };

            $ordreA = $ordrePage($pageA);
            $ordreB = $ordrePage($pageB);

            if (null === $ordreA || null === $ordreB) {
                if (null === $ordreA && null !== $ordreB) {
                    return -1;
                }
                if (null !== $ordreA && null === $ordreB) {
                    return 1;
                }
            }

            if ($ordreA !== $ordreB) {
                return $ordreA <=> $ordreB;
            }

            return ($pageA->getData('order') ?? 0) <=> ($pageB->getData('order') ?? 0);
        });

        return $pages;
    }



    /**
     * Étapes de saisie de la page courante en lecture seule : visibles car des données ont déjà été saisies,
     * mais toutes les contraintes du workflow ne sont pas remplies.
     *
     * @return array [['libelle' => string, 'raisons' => string[]], ...]
     */
    public function lectureSeuleData(): array
    {
        $route = $this->router->getCurrentRoute()?->getName();
        if (!$route || !($intervenant = $this->getMenuIntervenant())) {
            return [];
        }

        $data = [];
        $etapes = $this->workflowService->getFeuilleDeRoute($intervenant)->getEtapesLectureSeulePourRoute($route);
        foreach ($etapes as $fdre) {
            $data[] = [
                'libelle' => $fdre->libelle,
                'raisons' => $fdre->whyNonAtteignable,
            ];
        }

        return $data;
    }



    private function getMenuIntervenant(): ?Intervenant
    {
        if ($intervenant = $this->getServiceContext()->getIntervenant()) {
            return $intervenant;
        }

        $intervenantId = $this->router->getCurrentParams()['intervenant'] ?? null;

        return $intervenantId ? $this->intervenantService->getByRouteParam((string) $intervenantId) : null;
    }



    /**
     * Retourne la liste des structures associées à des rôles.
     *
     * @return array
     */
    private function getStructures()
    {
        $session = $this->getSessionContainer();
        if (!isset($session->structures)) {
            $qb                  = $this->getServiceStructure()->finderByHistorique();
            $s                   = $this->getServiceStructure()->getList($qb);
            $session->structures = [];
            foreach ($s as $structure) {
                if ($structure->getLevel() > 0) {
                    $session->structures[$structure->getId()] = str_repeat("\xc2\xa0", $structure->getLevel() * 4) . (string)$structure;
                } else {
                    $session->structures[$structure->getId()] = (string)$structure;
                }
            }
        }

        return $session->structures;
    }
}
