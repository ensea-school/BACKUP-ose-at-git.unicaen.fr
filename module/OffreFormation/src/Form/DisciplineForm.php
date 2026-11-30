<?php

namespace OffreFormation\Form;

use Administration\Service\ParametresServiceAwareTrait;
use Application\Form\AbstractForm;
use Laminas\Hydrator\HydratorInterface;

/**
 * Description of DisciplineForm
 *
 * @author Laurent LECLUSE <laurent.lecluse at unicaen.fr>
 */
class DisciplineForm extends AbstractForm
{
    use ParametresServiceAwareTrait;


    public function init()
    {
        $this->setAttribute('action', $this->getCurrentUrl());
        $hydrator = new DisciplineFormHydrator;
        $this->setHydrator($hydrator);

        $this->add([
            'type'    => 'Text',
            'name'    => 'source-code',
            'options' => [
                'label' => 'Code',
            ],
        ]);

        $this->add([
            'type'    => 'Text',
            'name'    => 'libelle-long',
            'options' => [
                'label' => 'Libellé long',
            ],
        ]);

        $this->add([
            'type'    => 'Text',
            'name'    => 'libelle-court',
            'options' => [
                'label' => 'Libellé court',
            ],
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $libelle = $this->getServiceParametres()->get('discipline_autre_' . $i . '_libelle');
            if ($libelle) {
                $this->add([
                    'type'    => 'Text',
                    'name'    => 'autre-' . $i,
                    'options' => [
                        'label' => $libelle,
                    ],
                ]);
            }
        }

        $this->add([
            'name' => 'id',
            'type' => 'Hidden',
        ]);

        $this->add([
            'name'       => 'submit',
            'type'       => 'Submit',
            'attributes' => [
                'value' => 'Enregistrer',
                'class' => 'btn btn-primary',
            ],
        ]);
    }



    /**
     * Should return an array specification compatible with
     * {@link Laminas\InputFilter\Factory::createInputFilter()}.
     *
     * @return array
     */
    public function getInputFilterSpecification()
    {
        return [
            'source-code'     => [
                'required' => true,
            ],
            'libelle-long'    => [
                'required' => true,
            ],
            'libelle-court'   => [
                'required' => true,
            ],
            'autre-1'         => [
                'required' => false,
            ],
            'autre-2'         => [
                'required' => false,
            ],
            'autre-3'         => [
                'required' => false,
            ],
            'autre-4'         => [
                'required' => false,
            ],
            'autre-5'         => [
                'required' => false,
            ],
        ];
    }
}





class DisciplineFormHydrator implements HydratorInterface
{

    /**
     * @param array                                    $data
     * @param \OffreFormation\Entity\Db\Discipline $object
     *
     * @return object
     */
    public function hydrate(array $data, $object)
    {
        $object->setSourceCode($data['source-code']);
        $object->setLibelleLong($data['libelle-long']);
        $object->setLibelleCourt($data['libelle-court']);
        for ($i = 1; $i <= 5; $i++) {
            if (isset($data['autre-' . $i])) $object->setAutre($i, $data['autre-' . $i]);
        }

        return $object;
    }



    /**
     * @param \OffreFormation\Entity\Db\Discipline $object
     *
     * @return array
     */
    public function extract($object): array
    {
        $data = [
            'id'              => $object->getId(),
            'source-code'     => $object->getSourceCode(),
            'libelle-long'    => $object->getLibelleLong(),
            'libelle-court'   => $object->getLibelleCourt(),
            'autre-1'         => $object->getAutre1(),
            'autre-2'         => $object->getAutre2(),
            'autre-3'         => $object->getAutre3(),
            'autre-4'         => $object->getAutre4(),
            'autre-5'         => $object->getAutre5(),
        ];

        return $data;
    }
}