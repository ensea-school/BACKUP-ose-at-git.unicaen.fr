<?php

namespace Mission\Form;

use Application\Form\AbstractForm;
use Application\Service\Traits\ContextServiceAwareTrait;
use Laminas\Stdlib\ArrayUtils;
use Lieu\Form\Element\Structure;
use Lieu\Service\StructureServiceAwareTrait;
use Mission\Entity\Db\OffreEmploi;
use Mission\Entity\Db\TypeMission;
use Mission\Validator\DateMissionValidator;


/**
 * Description of OffreEmploiForm
 *
 * @author Antony Le Courtes  <antony.lecourtes at unicaen.fr>
 */
class OffreEmploiForm extends AbstractForm
{
    use ContextServiceAwareTrait;
    use StructureServiceAwareTrait;

    public function init()
    {
        $this->spec(OffreEmploi::class, ['intervenant', 'autoValidation', 'validation']);

        $this->spec([
            'description' => ['type' => 'Textarea', 'input' => ['required' => true,],],
            'structure'   => ['type' => Structure::class],
        ]);

        $this->build();

        $tmDql = "SELECT tm FROM " . TypeMission::class . " tm WHERE tm.histoDestruction IS NULL AND tm.annee = :annee";
        $tmDqlParams = ['annee' => $this->getServiceContext()->getAnnee()];

        $this->setValueOptions('typeMission', $tmDql, $tmDqlParams);

        $this->get('structure')->setOption('enseignement', false);

        $this->setLabels([
            'structure'    => 'Composante proposant l\'offre',
            'typeMission'  => 'Type de mission',
            'dateDebut'    => 'Date de début',
            'dateFin'      => 'Date de fin',
            'dateLimite'   => 'Date limite de candidature',
            'nombreHeures' => 'Nombre d\'heure(s)',
            'nombrePostes' => 'Nombre de poste(s)',
            'description'  => 'Descriptif de l\'offre',
            'titre'        => 'Titre de l\'offre',
        ]);

        $this->addSubmit();
    }

    public function getInputFilterSpecification()
    {

        $dateDebut = new \DateTime($this->get('dateDebut')->getValue() ?? '');
        $dateFin   = new \DateTime($this->get('dateFin')->getValue() ?? '');
        $annee     = $this->getServiceContext()->getAnnee();

        // On complète les filtres générés par spec() (description obligatoire, FloatFromString, etc.) au lieu de les écraser
        return ArrayUtils::merge(parent::getInputFilterSpecification(), [
            'dateDebut' => [
                'required'   => true,
                'validators' => [
                    new DateMissionValidator(['annee'        => $annee,
                        'dateDebut'    => $dateDebut,
                        'dateFin'      => $dateFin,
                        'dateVerifiee' => $dateDebut,
                    ]),
                ],
            ],
            'dateFin'   => [
                'required' => true,
            ],
        ]);
    }

}