<?php

namespace Workflow\Model;

use Lieu\Entity\Db\Structure;
use Intervenant\Entity\Db\Intervenant;
use Application\Entity\Db\Perimetre;
use Workflow\Entity\Db\WorkflowEtape;
use Workflow\Tbl\Process\Model\IntervenantEtapeStructure;
use Workflow\Tbl\Process\WorkflowProcess;
use Workflow\Service\WorkflowService;

class FeuilleDeRoute
{
    private WorkflowService $service;

    private Intervenant $intervenant;

    private ?Structure $structure = null;

    /**
     * @var array|WorkflowEtape[]
     */
    private array $workflowEtapes;

    /**
     * @var array|FeuilleDeRouteEtape[]
     */
    private array $fdr = [];

    private ?string $couranteCache = null;

    private bool $builted = false;



    public function __construct(WorkflowService $service, Intervenant $intervenant, array $workflowEtapes)
    {
        $this->service        = $service;
        $this->intervenant    = $intervenant;
        $this->workflowEtapes = $workflowEtapes;
    }



    public function refresh(): void
    {
        $this->fdr     = [];
        $this->builted = false;
        $this->couranteCache = null;
    }



    public function getStructure(): ?Structure
    {
        return $this->structure;
    }



    public function setStructure(?Structure $structure): FeuilleDeRoute
    {
        $this->structure = $structure;
        $this->refresh();

        return $this;
    }



    public function getIntervenant(): Intervenant
    {
        return $this->intervenant;
    }



    /**
     * Retourne la liste des étapes de la feuille de route
     *
     * @return array|FeuilleDeRouteEtape[]
     */
    public function getEtapes(): array
    {
        if (!$this->builted) {
            $this->build();
        }

        return $this->fdr;
    }



    public function get(string $etapeCode): ?FeuilleDeRouteEtape
    {
        if (!$this->builted) {
            $this->build();
        }

        if (array_key_exists($etapeCode, $this->fdr)) {
            return $this->fdr[$etapeCode];
        } else {
            return null;
        }
    }



    public function getCourante(): ?FeuilleDeRouteEtape
    {
        if (!$this->couranteCache) {
            $wfEtape = $this->getNext();
            if ($wfEtape){
                $this->couranteCache = $wfEtape->getCode();
            }
        }

        return $this->fdr[$this->couranteCache] ?? null;
    }



    public function getNext(string|WorkflowEtape|FeuilleDeRouteEtape|null $etape = null, bool $needAllowed = true): ?FeuilleDeRouteEtape
    {
        if (!$this->builted) {
            $this->build();
        }

        if ($etape instanceof WorkflowEtape) {
            $etape = $etape->getCode();
        }
        if ($etape instanceof FeuilleDeRouteEtape) {
            $etape = $etape->workflowEtape->getCode();
        }

        // Si l'étape n'est pas précisée, on est déjà dans la prochaine
        $isNext = $etape === null;

        foreach($this->fdr as $code => $wfEtape){
            if ($isNext){
                if ($wfEtape->isVisible() && $wfEtape->atteignable && !$wfEtape->isFranchie()){
                    if (!$needAllowed || $wfEtape->isAllowed()){
                        return $wfEtape;
                    }
                }
            }elseif($code === $etape){
                $isNext = true;
            }
        }

        return null; /** @TODO */
    }



    private function build(): void
    {
        $this->refresh();

        $sql       = "
        SELECT
          w.etape_code,
          w.structure_id,
          str.libelle_court structure_libelle,
          str.ids structure_ids,
          w.atteignable,
          w.objectif,
          w.partiel,
          w.realisation,
          w.why_non_atteignable
        FROM
          tbl_workflow w
          JOIN workflow_etape we ON we.id = w.etape_id
          LEFT JOIN structure str ON str.id = w.structure_id        
        WHERE
          w.intervenant_id = :intervenant
        ORDER BY
          we.ordre
        ";
        $sqlParams = ['intervenant' => $this->intervenant->getId()];
        $stmt      = $this->service->getBdd()->selectEach($sql, $sqlParams);

        $rowsByEtape   = [];
        $activeEtapes  = [];

        while ($d = $stmt->next()) {
            mpg_lower($d);

            $etapeCode = $d['etape_code'];

            if (!isset($activeEtapes[$etapeCode])) {
                $activeEtapes[$etapeCode] = $this->workflowEtapes[$etapeCode];
            }

            $rowsByEtape[$etapeCode][] = $d;
        }

        foreach ($activeEtapes as $etapeCode => $etape) {
            foreach ($rowsByEtape[$etapeCode] as $d) {
                $atteignable = (bool)$d['atteignable'];
                $why         = $d['why_non_atteignable'];

                // Ligne sans composante (ex. contrat couvrant plusieurs composantes) : tbl_workflow exige les
                // dépendances de toutes les composantes. On les ré-évalue selon le contexte (voir la constante).
                if (!$atteignable
                    && (int)$d['structure_id'] === 0
                    && in_array($etapeCode, self::ETAPES_SANS_COMPOSANTE_EVALUEES_PAR_COMPOSANTE, true)
                ) {
                    $motifs = [];
                    if ($this->dependancesOkPourStructure($etape, $rowsByEtape, $motifs)) {
                        $atteignable = true;
                        $why         = null;
                    }
                }

                $this->buildEtape(
                    $etape,
                    (int)$d['structure_id'],
                    $d['structure_libelle'],
                    $d['structure_ids'],
                    $atteignable,
                    (float)$d['objectif'],
                    (float)$d['realisation'],
                    $why
                );
            }

            if ($this->getStructure() && !isset($this->fdr[$etapeCode])) {
                $this->buildEtapeVide($etape, $rowsByEtape);
            }
        }

        foreach ($this->fdr as $fdre) {
            if (count($fdre->structures) == 1) {
                //$fdre->structures = []; // Pas de détail par structures s'il n'y en a qu'une
            }
            if (!$this->getStructure() && $fdre->atteignable) {
                // Périmètre établissement : étape atteignable pour au moins une structure,
                // les motifs de blocage restent consultables dans le détail par structure
                $fdre->whyNonAtteignable = [];
            }
        }

        $this->builted = true;
    }



    private function buildEtape(WorkflowEtape $etape, int $structureId, ?string $structureLibelle, ?string $structureIds, bool $atteignable, float $objectif, float $realisation, ?string $whyNonAtteignable): void
    {
        $inStructure = null;
        $inMain      = false;

        if (!$this->getStructure()) {
            // Périmètre établissement
            $inMain      = true;
            $inStructure = $structureId !== 0 ? $structureId : null;
        } else {
            // Périmètre composante : on garde le global, la composante et ses sous-structures.
            if ($structureId === 0 || str_contains($structureIds ?? '', '-' . $this->getStructure()->getId() . '-')) {
                $inMain = true;
            }
        }

        if ($inMain) {
            if (!array_key_exists($etape->getCode(), $this->fdr)) {
                $fdre = $this->createEtape($etape);
                $fdre->whyNonAtteignable = [];
                if (!$this->getStructure()) {
                    // Périmètre établissement : l'étape est atteignable dès qu'au moins une structure l'est
                    // (on part de "non atteignable" et chaque structure atteignable la débloque)
                    $fdre->atteignable = false;
                }

                $this->fdr[$etape->getCode()] = $fdre;
            }else{
                $fdre = $this->fdr[$etape->getCode()];
            }

            $fdre->objectif    += $objectif;
            $fdre->realisation += $realisation;

            if (!$this->getStructure()) {
                // Périmètre établissement : il suffit qu'une structure soit atteignable
                // Le détail (et les blocages) par structure reste disponible dans $fdre->structures
                if ($atteignable) {
                    $fdre->atteignable = true;
                }
            } elseif (!$atteignable) {
                // Périmètre composante : toutes les lignes de la composante doivent être atteignables
                $fdre->atteignable = false;
            }

            if (!$atteignable) {
                $arrayWNA = $this->makeWhyNonAtteignable($whyNonAtteignable);
                foreach ($arrayWNA as $wa) {
                    if (!in_array($wa, $fdre->whyNonAtteignable)) {
                        $fdre->whyNonAtteignable[] = $wa;
                    }
                }
            }
        }

        if ($inStructure !== null) {
            $fdre = $this->fdr[$etape->getCode()];
            $fdres                          = new FeuilleDeRouteEtape($this, $this->service, $etape);
            $fdres->numero                  = count($fdre->structures) + 1;
            $fdres->libelle                 = $structureLibelle;
            $fdres->url                     = null;
            $fdres->atteignable             = $atteignable;
            $fdres->objectif                = $objectif;
            $fdres->realisation             = $realisation;
            $fdres->structureIds            = $structureIds;
            $fdres->whyNonAtteignable       = $atteignable ? [] : $this->makeWhyNonAtteignable($whyNonAtteignable);
            $fdre->structures[$structureId] = $fdres;
        }
    }



    /**
     * Indique si une étape est accessible pour une structure donnée.
     *
     * En périmètre établissement, une étape globale est accessible dès qu'une structure l'est :
     * les actions portant sur une structure précise (agrément, service, validation...) doivent donc
     * vérifier l'état de l'étape pour CETTE structure (ou la composante qui la contient).
     *
     * Si la structure n'est pas fournie, ou si l'étape n'a pas de détail par structure, l'état global est retourné.
     */
    public function isAllowedPourStructure(string $etapeCode, ?Structure $structure): bool
    {
        return $this->testPourStructure($etapeCode, $structure, fn(FeuilleDeRouteEtape $e) => $e->isAllowed());
    }



    /**
     * Indique si les actions d'une étape sont autorisées pour une structure donnée
     * (toutes les contraintes du workflow sont remplies, cf. FeuilleDeRouteEtape::isEditable).
     *
     * Même règle de résolution par structure que isAllowedPourStructure.
     */
    public function isEditablePourStructure(string $etapeCode, ?Structure $structure): bool
    {
        return $this->testPourStructure($etapeCode, $structure, fn(FeuilleDeRouteEtape $e) => $e->isEditable());
    }



    /**
     * Étapes pour lesquelles toutes les actions (saisie, suppression, validation, dévalidation...) sont bloquées
     * lorsque l'étape n'est visible que parce que des données existent déjà (lecture seule) :
     * on ne peut que consulter l'existant.
     *
     * Une étape ne doit figurer ici que si ses assertions utilisent isEditable / isEditablePourStructure.
     * Toutes les étapes du workflow sont aujourd'hui concernées (ordre du workflow par défaut).
     */
    public const ETAPES_LECTURE_SEULE = [
        WorkflowEtape::CANDIDATURE_SAISIE,
        WorkflowEtape::DONNEES_PERSO_SAISIE,
        WorkflowEtape::PJ_SAISIE,
        WorkflowEtape::DONNEES_PERSO_VALIDATION,
        WorkflowEtape::PJ_VALIDATION,
        WorkflowEtape::CANDIDATURE_VALIDATION,
        WorkflowEtape::DONNEES_PERSO_COMPL_SAISIE,
        WorkflowEtape::PJ_COMPL_SAISIE,
        WorkflowEtape::DONNEES_PERSO_COMPL_VALIDATION,
        WorkflowEtape::PJ_COMPL_VALIDATION,
        WorkflowEtape::ENSEIGNEMENT_SAISIE,
        WorkflowEtape::REFERENTIEL_SAISIE,
        WorkflowEtape::MISSION_SAISIE,
        WorkflowEtape::ENSEIGNEMENT_VALIDATION,
        WorkflowEtape::REFERENTIEL_VALIDATION,
        WorkflowEtape::MISSION_VALIDATION,
        WorkflowEtape::CONSEIL_RESTREINT,
        WorkflowEtape::CONSEIL_ACADEMIQUE,
        WorkflowEtape::CONTRAT,
        WorkflowEtape::EXPORT_RH,
        WorkflowEtape::ENSEIGNEMENT_SAISIE_REALISE,
        WorkflowEtape::REFERENTIEL_SAISIE_REALISE,
        WorkflowEtape::MISSION_SAISIE_REALISE,
        WorkflowEtape::CLOTURE_REALISE,
        WorkflowEtape::ENSEIGNEMENT_VALIDATION_REALISE,
        WorkflowEtape::REFERENTIEL_VALIDATION_REALISE,
        WorkflowEtape::MISSION_VALIDATION_REALISE,
        WorkflowEtape::MISSION_PRIME,
        WorkflowEtape::DEMANDE_MEP,
        WorkflowEtape::SAISIE_MEP,
    ];



    /**
     * Retourne les étapes de saisie en lecture seule associées à une route
     *
     * @return FeuilleDeRouteEtape[]
     */
    public function getEtapesLectureSeulePourRoute(string $route): array
    {
        $etapes = [];
        foreach ($this->getEtapes() as $code => $fdre) {
            if (!$fdre->isLectureSeule()) {
                continue;
            }
            $we = $fdre->workflowEtape;
            if ($we->getRoute() === $route || $we->getRouteIntervenant() === $route) {
                $etapes[$code] = $fdre;
            }
        }

        return $etapes;
    }



    private function testPourStructure(string $etapeCode, ?Structure $structure, callable $test): bool
    {
        $fdre = $this->get($etapeCode);
        if (!$fdre) {
            return false;
        }

        if (!$structure || empty($fdre->structures)) {
            return $test($fdre);
        }

        $trouvee = false;
        foreach ($fdre->structures as $strId => $fdres) {
            $concernee = $strId === $structure->getId()
                // la structure fournie est une sous-structure de celle du workflow
                || str_contains($structure->getIds() ?? '', '-' . $strId . '-')
                // la structure du workflow est une sous-structure de celle fournie
                || str_contains($fdres->structureIds ?? '', '-' . $structure->getId() . '-');

            if ($concernee) {
                $trouvee = true;
                if ($test($fdres)) {
                    return true;
                }
            }
        }

        // Structure inconnue du workflow pour cette étape : on s'en remet à l'état global
        return $trouvee ? false : $test($fdre);
    }



    /**
     * Étapes dont la ligne sans composante (ex. contrat couvrant plusieurs composantes) est ré-évaluée à l'affichage :
     * tbl_workflow y exige les dépendances de TOUTES les composantes, alors qu'ici
     *  - depuis une composante, seules les dépendances de cette composante comptent ;
     *  - sans composante, il suffit qu'une composante ait satisfait la dépendance (ex. un agrément).
     */
    private const ETAPES_SANS_COMPOSANTE_EVALUEES_PAR_COMPOSANTE = [
        WorkflowEtape::CONTRAT,
    ];



    /**
     * Étape par composante pour laquelle tbl_workflow n'a aucune ligne dans la composante du contexte
     * (étape active pour le statut, mais rien de saisi/créé dans cette composante).
     *
     * Elle est atteignable si toutes ses dépendances directes applicables sont satisfaites pour cette composante
     * (aucune dépendance applicable = atteignable). Sinon elle reste bloquée avec les motifs.
     * ex. un intervenant qui fait du prévisionnel en chimie et une heure de réalisé à l'IUT : le contrat
     * (sans composante ou propre à l'IUT) suffit à ouvrir le réalisé de l'IUT.
     */
    private function buildEtapeVide(WorkflowEtape $etape, array $rowsByEtape = []): void
    {
        $fdre              = $this->createEtape($etape);
        $fdre->objectif    = 1;
        $fdre->realisation = 0;

        $why               = [];
        $fdre->atteignable = $this->dependancesOkPourStructure($etape, $rowsByEtape, $why);
        $fdre->whyNonAtteignable = $fdre->atteignable ? [] : ($why ?: [$etape->getDescNonFranchie()]);

        $this->fdr[$etape->getCode()] = $fdre;
    }



    /**
     * Évalue les dépendances d'une étape pour la structure du contexte, quand tbl_workflow n'a aucune ligne
     * pour cette structure (même règle que WorkflowProcess::calculDependances).
     *
     * @param array $rowsByEtape lignes brutes de tbl_workflow pour l'intervenant, indexées par code d'étape
     * @param array $why         motifs de blocage (en sortie)
     */
    private function dependancesOkPourStructure(WorkflowEtape $etape, array $rowsByEtape, array &$why): bool
    {
        $structure = $this->getStructure(); // null = sans composante (admin)
        $statut    = $this->intervenant->getStatut();
        $typeId    = $statut?->getTypeIntervenant()?->getId();

        foreach ($etape->getDependances() as $dependance) {
            if (!$dependance->isActive()) {
                continue;
            }
            $precEtape = $dependance->getEtapePrecedante();
            $isCloture = $precEtape->getCode() === WorkflowEtape::CLOTURE_REALISE;
            if ($isCloture && !$statut?->getCloture()) {
                continue;
            }
            if (!$isCloture && $dependance->getTypeIntervenant() && $typeId !== $dependance->getTypeIntervenant()->getId()) {
                continue;
            }
            if (!isset($this->workflowEtapes[$precEtape->getCode()])) {
                continue; // étape précédente inexistante pour cet intervenant
            }

            $precs = [];
            foreach ($rowsByEtape[$precEtape->getCode()] ?? [] as $d) {
                $strId  = (int)$d['structure_id'];
                $strIds = $d['structure_ids'] ?? '';
                if ($structure
                    && $dependance->getPerimetre()?->getCode() === Perimetre::COMPOSANTE
                    && $strId !== 0
                    && !str_contains($strIds, '-' . $structure->getId() . '-')
                    && !str_contains($structure->getIds() ?? '', '-' . $strId . '-')
                ) {
                    continue;
                }
                $ies              = new IntervenantEtapeStructure();
                $ies->structure   = $strId;
                $ies->objectif    = (float)$d['objectif'];
                $ies->partiel     = (float)$d['partiel'];
                $ies->realisation = (float)$d['realisation'];
                // Dans tbl_workflow, une ligne non atteignable avec des données est bloquée par ses dépendances
                // (sans données, la réalisation est nulle de toute façon)
                $ies->bloqueParDependance = !(bool)$d['atteignable'];
                $precs[$strId]    = $ies;
            }
            $precs = WorkflowProcess::neutraliserBloquees($precs);

            if (!$structure && $dependance->getPerimetre()?->getCode() === Perimetre::COMPOSANTE) {
                // Sans composante (admin) : il suffit qu'une composante ait satisfait la dépendance
                $ok = false;
                foreach ($precs as $prec) {
                    if (WorkflowProcess::evaluerAvancement($dependance->getAvancement(), [$prec])) {
                        $ok = true;
                        break;
                    }
                }
            } else {
                $ok = WorkflowProcess::evaluerAvancement($dependance->getAvancement(), $precs);
            }

            if (!$ok) {
                $why[] = $precEtape->getDescNonFranchie();
            }
        }

        return empty($why);
    }



    private function createEtape(WorkflowEtape $etape): FeuilleDeRouteEtape
    {
        $affectation = $this->service->getServiceContext()->getAffectation();
        $intervenant = $this->service->getServiceContext()->getIntervenant();

        $fdre          = new FeuilleDeRouteEtape($this, $this->service, $etape);
        $fdre->numero  = count($this->fdr) + 1;
        $fdre->libelle = $etape->getLibelle((bool)$intervenant);

        if ($intervenant && !$affectation) {
            $fdre->url = $this->service->getUrl($etape->getRouteIntervenant() ?: $etape->getRoute(), ['intervenant' => $this->intervenant->getId()]);
        } else {
            $fdre->url = $this->service->getUrl($etape->getRoute(), ['intervenant' => $this->intervenant->getId()]);
        }

        return $fdre;
    }



    private function makeWhyNonAtteignable(?string $whyNonAtteignable): array
    {
        if (!isset($whyNonAtteignable)) {
            return [];
        }

        $raisons = [];

        $whyNonAtteignable = json_decode($whyNonAtteignable);
        foreach ($whyNonAtteignable as $whyNonAtteignableItem) {
            if (isset($this->workflowEtapes[$whyNonAtteignableItem])) {
                $raisons[] = $this->workflowEtapes[$whyNonAtteignableItem]->getDescNonFranchie();
            } elseif (isset($whyNonAtteignableItem)) {
                $raisons[] = $whyNonAtteignableItem;
            }
        }

        return $raisons;
    }
}
