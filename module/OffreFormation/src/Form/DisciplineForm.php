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
            // Un champ autre n'est proposé que si son libellé est paramétré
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
        $spec = [
            'source-code'   => [
                'required' => true,
            ],
            'libelle-long'  => [
                'required' => true,
            ],
            'libelle-court' => [
                'required' => true,
            ],
        ];

        // Seuls les champs autres affichés (libellé paramétré) sont filtrés, donc enregistrés :
        // les autres conservent leur valeur en base
        for ($i = 1; $i <= 5; $i++) {
            if ($this->has('autre-' . $i)) {
                $spec['autre-' . $i] = ['required' => false];
            }
        }

        return $spec;
    }
}


class DisciplineFormHydrator implements HydratorInterface
{

    /**
     * @param array                                $data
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
            'id'            => $object->getId(),
            'source-code'   => $object->getSourceCode(),
            'libelle-long'  => $object->getLibelleLong(),
            'libelle-court' => $object->getLibelleCourt(),
            'autre-1'       => $object->getAutre1(),
            'autre-2'       => $object->getAutre2(),
            'autre-3'       => $object->getAutre3(),
            'autre-4'       => $object->getAutre4(),
            'autre-5'       => $object->getAutre5(),
        ];

        return $data;
    }
}