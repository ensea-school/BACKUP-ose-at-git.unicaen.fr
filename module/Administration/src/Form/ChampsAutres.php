<?php

namespace Administration\Form;

use Administration\Entity\Db\Parametre;
use Administration\Interfaces\ChampsAutresInterface;
use Administration\Service\ParametresService;
use Laminas\Form\Form;
use Unicaen\Framework\Application\Application;

/**
 * Gestion des champs autres (AUTRE_1 à AUTRE_5) dans les formulaires de saisie.
 *
 * Règle : un champ autre n'est proposé à la saisie que si son libellé est renseigné
 * dans les paramètres généraux (<prefixe>_autre_<numero>_libelle, cf. Parametre::CHAMPS_AUTRES).
 *
 * Les éléments de formulaire sont nommés autre1 à autre5.
 */
final class ChampsAutres
{

    /**
     * Libellés des champs autres renseignés pour une entité
     *
     * @return array<int, string> numéro => libellé
     */
    public static function libelles(string $prefixe): array
    {
        $parametres = Application::getInstance()->container()->get(ParametresService::class);

        $libelles = [];
        for ($i = 1; $i <= Parametre::CHAMPS_AUTRES_NOMBRE; $i++) {
            $libelle = trim((string)$parametres->get(Parametre::champAutreLibelle($prefixe, $i)));
            if ($libelle !== '') {
                $libelles[$i] = $libelle;
            }
        }

        return $libelles;
    }



    /**
     * Pour les formulaires construits par spec() : champs autres à ignorer (ceux sans libellé)
     *
     * @return string[]
     */
    public static function ignores(string $prefixe): array
    {
        $libelles = self::libelles($prefixe);

        $ignores = [];
        for ($i = 1; $i <= Parametre::CHAMPS_AUTRES_NOMBRE; $i++) {
            if (!isset($libelles[$i])) {
                $ignores[] = 'autre' . $i;
            }
        }

        return $ignores;
    }



    /**
     * Pour les formulaires construits par spec() : libellés des champs autres affichés, à passer à setLabels()
     *
     * @return array<string, string> nom d'élément => libellé
     */
    public static function labels(string $prefixe): array
    {
        $labels = [];
        foreach (self::libelles($prefixe) as $i => $libelle) {
            $labels['autre' . $i] = $libelle;
        }

        return $labels;
    }



    /**
     * Pour les formulaires construits à la main : ajoute un élément texte par champ autre renseigné
     */
    public static function add(Form $form, string $prefixe): void
    {
        foreach (self::libelles($prefixe) as $i => $libelle) {
            $form->add([
                'name'    => 'autre' . $i,
                'type'    => 'Text',
                'options' => [
                    'label' => $libelle,
                ],
            ]);
        }
    }



    /**
     * Spécification de filtres des champs autres présents dans le formulaire (tous facultatifs)
     */
    public static function inputFilterSpecification(Form $form): array
    {
        $spec = [];
        for ($i = 1; $i <= Parametre::CHAMPS_AUTRES_NOMBRE; $i++) {
            if ($form->has('autre' . $i)) {
                $spec['autre' . $i] = [
                    'required' => false,
                    'filters'  => [
                        ['name' => 'StringTrim'],
                    ],
                ];
            }
        }

        return $spec;
    }



    /**
     * Hydrate uniquement les champs autres présents dans les données postées :
     * ceux qui ne sont pas affichés conservent leur valeur
     */
    public static function hydrate(array $data, ChampsAutresInterface $object): void
    {
        for ($i = 1; $i <= Parametre::CHAMPS_AUTRES_NOMBRE; $i++) {
            if (array_key_exists('autre' . $i, $data)) {
                $value = trim((string)$data['autre' . $i]);
                $object->setAutre($i, $value === '' ? null : $value);
            }
        }
    }



    /**
     * Pour les fiches de consultation : champs autres renommés, prêts à afficher (HTML échappé)
     *
     * @return array<string, string> libellé => valeur
     */
    public static function fiche(ChampsAutresInterface $object, string $prefixe): array
    {
        $vars = [];
        foreach (self::libelles($prefixe) as $i => $libelle) {
            $valeur = trim((string)$object->getAutre($i));

            $vars[htmlspecialchars($libelle)] = $valeur !== ''
                ? nl2br(htmlspecialchars($valeur))
                : '<span class="inconnu">(Non renseigné)</span>';
        }

        return $vars;
    }



    /**
     * @return array<string, ?string> nom d'élément => valeur
     */
    public static function extract(ChampsAutresInterface $object): array
    {
        $data = [];
        for ($i = 1; $i <= Parametre::CHAMPS_AUTRES_NOMBRE; $i++) {
            $data['autre' . $i] = $object->getAutre($i);
        }

        return $data;
    }
}
