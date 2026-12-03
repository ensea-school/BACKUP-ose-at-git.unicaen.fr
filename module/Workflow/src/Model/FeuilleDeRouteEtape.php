<?php

namespace Workflow\Model;


use Unicaen\Framework\Application\Application;
use Unicaen\Framework\Authorize\Authorize;
use Unicaen\Framework\Authorize\GuardProvider;
use Unicaen\Framework\Router\Router;
use Workflow\Entity\Db\WorkflowEtape;
use Workflow\Service\WorkflowService;

class FeuilleDeRouteEtape
{
    private WorkflowService $service;

    private FeuilleDeRoute $feuilleDeRoute;

    /**
     * @var array|FeuilleDeRouteEtape[]
     */
    public array $structures = [];

    public int           $numero;
    public WorkflowEtape $workflowEtape;
    public string        $libelle;
    public ?string       $url               = null;
    public bool          $atteignable       = true;
    public float         $objectif          = 0.0;
    public float         $realisation       = 0.0;
    public array         $whyNonAtteignable = [];

    /** Chemin arborescent de la structure ("-1-12-125-"), renseigné uniquement pour le détail par structure */
    public ?string       $structureIds      = null;
    private Authorize    $authorize;
    private Router    $router;



    public function __construct(FeuilleDeRoute $feuilleDeRoute, WorkflowService $service, WorkflowEtape $etape)
    {
        $this->feuilleDeRoute = $feuilleDeRoute;
        $this->service        = $service;
        $this->workflowEtape  = $etape;

        // Récupération en direct du service Authorize
        $container       = Application::getInstance()->container();
        $this->authorize = $container->get(Authorize::class);
        $this->router    = $container->get(Router::class);
    }



    public function getRealisationPourc(): int
    {
        $objectif = max($this->objectif, $this->realisation, 1);

        return round(($this->realisation / $objectif) * 100, 0);
    }



    public function getCode(): string
    {
        return $this->workflowEtape->getCode();
    }



    public function isCourante(): bool
    {
        return $this === $this->feuilleDeRoute->getCourante();
    }



    public function isFranchie(): bool
    {
        return $this->realisation >= $this->objectif;
    }



    /**
     * L'étape est accessible (consultable) : atteignable, ou des données ont déjà été saisies
     */
    public function isAllowed(): bool
    {
        return $this->atteignable || $this->realisation > 0;
    }



    /**
     * Les actions (ajout, modification...) de l'étape sont autorisées : toutes les contraintes du workflow sont remplies
     */
    public function isEditable(): bool
    {
        return $this->atteignable;
    }



    /**
     * L'étape n'est consultable que parce que des données ont déjà été saisies,
     * alors que toutes les contraintes du workflow ne sont pas remplies.
     *
     * Ne concerne que les étapes de saisie (cf. FeuilleDeRoute::ETAPES_LECTURE_SEULE)
     */
    public function isLectureSeule(): bool
    {
        return in_array($this->getCode(), FeuilleDeRoute::ETAPES_LECTURE_SEULE, true)
            && $this->isAllowed()
            && !$this->isEditable();
    }



    public function isVisible(): bool
    {
        $route = $this->workflowEtape->getRoute();
        $context = $this->service->getServiceContext();
        if ($context->getIntervenant() && !$context->getAffectation()) {
            $route = $this->workflowEtape->getRouteIntervenant() ?: $route;
        }

        if (!$this->router->hasRoute($route)) {
            return false;
        }

        return $this->authorize->isAllowedRoute($route, [
            'intervenant' => $this->feuilleDeRoute->getIntervenant(),
        ]);
    }



    /**
     * L'étape est affichée dans la feuille de route, même si elle n'est pas encore accessible (grisée, non cliquable),
     * pour que l'on connaisse les étapes à venir.
     *
     * Seuls les rôles et privilèges requis par la page de l'étape sont testés, pas l'assertion :
     * celle-ci refuse l'accès tant que l'étape n'est pas atteignable, ce qui la masquerait.
     */
    public function isAffichable(): bool
    {
        $route = $this->workflowEtape->getRoute();
        $context = $this->service->getServiceContext();
        if ($context->getIntervenant() && !$context->getAffectation()) {
            $route = $this->workflowEtape->getRouteIntervenant() ?: $route;
        }

        if (!$this->router->hasRoute($route)) {
            return false;
        }

        $r          = $this->router->getRoute($route);
        $controller = $r->getController();
        if (!$controller) {
            return false;
        }

        /** @var GuardProvider $guardProvider */
        $guardProvider = Application::getInstance()->container()->get(GuardProvider::class);

        $rules = array_filter([
            $guardProvider->get($controller, $r->getAction()),
            $guardProvider->get($controller),
        ]);
        if (empty($rules)) {
            return false; // comme Authorize::isAllowedRoute : pas de règle => pas d'accès
        }

        foreach ($rules as $rule) {
            $rule            = clone $rule;
            $rule->assertion = null;
            if (!$this->authorize->isAllowedRule($rule)) {
                return false;
            }
        }

        return true;
    }



    public function isNavigable()
    {
        if (!$this->isAllowed()) {
            return false;
        }

        if ($route = $this->workflowEtape->getRoute()) {
            $params = [
                'intervenant' => $this->feuilleDeRoute->getIntervenant(),
            ];
            return $this->authorize->isAllowedRoute($route, $params);
        } else {
            return true;
        }
    }
}
