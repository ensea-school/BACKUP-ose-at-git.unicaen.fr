<?php

namespace Dossier\Hydrator;

use Dossier\Entity\Db\IntervenantDossier;
use Dossier\Service\Traits\EmployeurServiceAwareTrait;
use Intervenant\Entity\Db\SituationMatrimoniale;
use Intervenant\Entity\Db\Statut;
use Intervenant\Service\CiviliteServiceAwareTrait;
use Intervenant\Service\SituationMatrimonialeServiceAwareTrait;
use Intervenant\Service\StatutServiceAwareTrait;
use Laminas\Hydrator\HydratorInterface;
use Lieu\Service\AdresseNumeroComplServiceAwareTrait;
use Lieu\Service\DepartementServiceAwareTrait;
use Lieu\Service\PaysServiceAwareTrait;
use Lieu\Service\VoirieServiceAwareTrait;

/**
 *
 *
 */
class IntervenantDossierHydrator implements HydratorInterface
{
    use CiviliteServiceAwareTrait;
    use PaysServiceAwareTrait;
    use DepartementServiceAwareTrait;
    use AdresseNumeroComplServiceAwareTrait;
    use VoirieServiceAwareTrait;
    use StatutServiceAwareTrait;
    use EmployeurServiceAwareTrait;
    use SituationMatrimonialeServiceAwareTrait;


    private ?statut $defaultStatut = null;



    /**
     *
     * @param ?Statut $defaultStatut
     */
    public function __construct(?Statut $defaultStatut = null)
    {
        $this->setDefaultStatut($defaultStatut);
    }



    /**
     * Extract values from an object
     *
     * @param IntervenantDossier $object
     *
     * @return array
     */
    public function extract($object): array
    {

        /* Extract fieldset dossier identite */
        $data['DossierIdentite'] = [
            'nomUsuel'        => $object->getNomUsuel(),
            'nomPatronymique' => $object->getNomPatronymique(),
            'prenom'          => $object->getPrenom(),
            'civilite'        => ($object->getCivilite()) ? $object->getCivilite()->getId() : '',
            'dateNaissance'   => $object->getDateNaissance(),
        ];

        $data['DossierIdentiteComplementaire'] = [
            'paysNaissance'             => ($object->getPaysNaissance()) ? $object->getPaysNaissance()->getId() : '',
            'paysNationalite'           => ($object->getPaysNationalite()) ? $object->getPaysNationalite()->getId() : '',
            'departementNaissance'      => ($object->getDepartementNaissance()) ? $object->getDepartementNaissance()->getId() : '',
            'villeNaissance'            => $object->getCommuneNaissance(),
            'situationMatrimoniale'     => ($object->getSituationMatrimoniale()) ? $object->getSituationMatrimoniale()->getId() : '',
            'dateSituationMatrimoniale' => $object->getDateSituationMatrimoniale(),
        ];


        /* Extract fieldset dossier identite */
        $idFrance               = $this->getServicePays()->getIdByLibelle('FRANCE');
        $data['DossierAdresse'] = [
            'precisions'       => $object->getAdressePrecisions(),
            'lieuDit'          => $object->getAdresseLieuDit(),
            'numero'           => $object->getAdresseNumero(),
            'numeroComplement' => ($object->getAdresseNumeroCompl()) ? $object->getAdresseNumeroCompl()->getId() : '',
            'voirie'           => ($object->getAdresseVoirie()) ? $object->getAdresseVoirie()->getId() : '',
            'voie'             => $object->getAdresseVoie(),
            'codePostal'       => $object->getAdresseCodePostal(),
            'ville'            => $object->getAdresseCommune(),
            'pays'             => ($object->getAdressePays()) ? $object->getAdressePays()->getId() : $idFrance,
        ];

        /* Extract fieldset dossier contact */
        $data['DossierContact'] = [
            'emailEtablissement'     => $object->getEmailPro(),
            'emailPersonnel'         => $object->getEmailPerso(),
            'telephoneProfessionnel' => $object->getTelPro(),
            'telephonePersonnel'     => $object->getTelPerso(),
        ];

        /* Extract fiedlset dossier insee */
        $data['DossierInsee'] = [
            'numeroInsee'              => $object->getNumeroInsee(),
            'numeroInseeEstProvisoire' => $object->getNumeroInseeProvisoire(),
        ];

        /* Extract fiedlset dossier bancaire */
        $data['DossierBancaire'] = [
            'ribBic'      => $object->getBIC(),
            'ribIban'     => $object->getIBAN(),
            'ribHorsSepa' => $object->isRibHorsSepa(),
        ];

        /* Extract fiedlset dossier bancaire*/
        if ($object->getEmployeur()) {
            $data['DossierEmployeur'] = [
                'employeur' => [
                    'id'    => $object->getEmployeur()->getId(),
                    'label' => $object->getEmployeur()->getRaisonSociale(),
                ],
            ];
        }

        /* Extract statut intervenant */

        $data['DossierStatut']['statut'] = (!empty($object->getStatut())) ? $object->getStatut()->getId() : '';

        /* Extract Champs autres */
        /* Il faudra penser à gérer les champs de type select*/
        $data['DossierAutres'] = [
            'champ-autre-1' => $object->getAutre1(),
            'champ-autre-2' => $object->getAutre2(),
            'champ-autre-3' => $object->getAutre3(),
            'champ-autre-4' => $object->getAutre4(),
            'champ-autre-5' => $object->getAutre5(),
        ];


        return $data;
    }



    /**
     * @param array  $data
     * @param object $object
     *
     * @return object
     */

    public function hydrate(array $data, object $object): object
    {
        /* @var $object IntervenantDossier */
        //Hydratation de l'indentité
        if (isset($data['DossierIdentite'])) {

            $object->setNomUsuel(trim($data['DossierIdentite']['nomUsuel']));
            $object->setNomPatronymique(trim($data['DossierIdentite']['nomPatronymique']));
            $object->setPrenom(trim($data['DossierIdentite']['prenom']));
            //Civilite
            $civilite = (!empty($data['DossierIdentite']['civilite'])) ?
                $this->getServiceCivilite()->get($data['DossierIdentite']['civilite']) : null;
            $object->setCivilite($civilite);
            //Date de naissance
            $dateNaissance = (!empty($data['DossierIdentite']['dateNaissance'])) ?
                \DateTime::createFromFormat('Y-m-d', $data['DossierIdentite']['dateNaissance']) : null;
            $object->setDateNaissance($dateNaissance);

        }
        //hydratation de l'identité complémentaire
        if (isset($data['DossierIdentiteComplementaire'])) {

            //Pays de naissance
            $paysNaissance = (!empty($data['DossierIdentiteComplementaire']['paysNaissance'])) ?
                $this->getServicePays()->get($data['DossierIdentiteComplementaire']['paysNaissance']) : null;
            $object->setPaysNaissance($paysNaissance);
            //Pays de natioanlite
            $paysNationalite = (!empty($data['DossierIdentiteComplementaire']['paysNationalite'])) ?
                $this->getServicePays()->get($data['DossierIdentiteComplementaire']['paysNationalite']) : $paysNaissance;
            $object->setPaysNationalite($paysNationalite);
            //Si pays n'est pas France alors null pour département
            if (!is_null($paysNaissance) && $paysNaissance->getLibelle() == 'FRANCE') {
                $object->setDepartementNaissance(null);
            }
            //Departement de naissance
            $departementNaissance = (!empty($data['DossierIdentiteComplementaire']['departementNaissance'])) ?
                $this->getServiceDepartement()->get($data['DossierIdentiteComplementaire']['departementNaissance']) : null;
            $object->setDepartementNaissance($departementNaissance);

            $object->setCommuneNaissance(trim($data['DossierIdentiteComplementaire']['villeNaissance']));
            //Situation matrimoniale
            $situationMatrimoniale = (!empty($data['DossierIdentiteComplementaire']['situationMatrimoniale'])) ?
                $this->getServiceSituationMatrimoniale()->get($data['DossierIdentiteComplementaire']['situationMatrimoniale']) : null;
            $object->setSituationMatrimoniale($situationMatrimoniale);
            //Date de la situation matrimoniale : sans objet si la situation n'est pas renseignée ou si célibataire
            $dateSituationMatrimoniale = null;
            if ($situationMatrimoniale
                && $situationMatrimoniale->getCode() !== SituationMatrimoniale::CODE_CELIBATAIRE
                && !empty($data['DossierIdentiteComplementaire']['dateSituationMatrimoniale'])) {
                $dateSituationMatrimoniale = \DateTime::createFromFormat('!Y-m-d', $data['DossierIdentiteComplementaire']['dateSituationMatrimoniale']) ?: null;
            }
            $object->setDateSituationMatrimoniale($dateSituationMatrimoniale);
        }
        //Hydratation de l'adresse
        if (isset($data['DossierAdresse'])) {

            $object->setAdressePrecisions(trim($data['DossierAdresse']['precisions']));
            $object->setAdresseLieuDit(trim($data['DossierAdresse']['lieuDit']));
            $object->setAdresseNumero(trim($data['DossierAdresse']['numero']));
            /* Complement de numéro de voie */
            $numeroComplement = (!empty(trim($data['DossierAdresse']['numeroComplement']))) ?
                $this->getServiceAdresseNumeroCompl()->get($data['DossierAdresse']['numeroComplement']) : null;
            $object->setAdresseNumeroCompl($numeroComplement);

            /* Voirie */
            $voirie = (!empty(trim($data['DossierAdresse']['voirie']))) ?
                $this->getServiceVoirie()->get($data['DossierAdresse']['voirie']) : null;
            $object->setAdresseVoirie($voirie);

            $object->setAdresseVoie(trim($data['DossierAdresse']['voie']));
            $object->setAdresseCodePostal(str_replace(' ', '', $data['DossierAdresse']['codePostal']));
            $object->setAdresseCommune(trim($data['DossierAdresse']['ville']));
            /* Pays adresse */
            $paysAdresse = (!empty($data['DossierAdresse']['pays'])) ?
                $this->getServicePays()->get($data['DossierAdresse']['pays']) : null;
            $object->setAdressePays($paysAdresse);
        }
        //Hydratation de contact
        if (isset($data['DossierContact'])) {

            $object->setEmailPerso(trim($data['DossierContact']['emailPersonnel']));
            $object->setTelPro(trim($data['DossierContact']['telephoneProfessionnel']));
            $object->setTelPerso(trim($data['DossierContact']['telephonePersonnel']));
        }


        //Hydratation d'INSEE
        if (isset($data['DossierInsee'])) {
            $object->setNumeroInsee(trim($data['DossierInsee']['numeroInsee']));
            $object->setNumeroInseeProvisoire($data['DossierInsee']['numeroInseeEstProvisoire']);
        }

        //Hydratation de Iban
        if (isset($data['DossierBancaire'])) {
            $object->setIBAN(str_replace(' ', '', $data['DossierBancaire']['ribIban']));
            $object->setBIC(trim($data['DossierBancaire']['ribBic']));
            $object->setRibHorsSepa($data['DossierBancaire']['ribHorsSepa']);
        }

        //Hydratation d'employeur
        if (isset($data['DossierEmployeur'])) {
            $employeur = (!empty($data['DossierEmployeur']['employeur']['id'])) ?
                $this->getServiceEmployeur()->get($data['DossierEmployeur']['employeur']['id']) : null;
            $object->setEmployeur($employeur);
        }


        //Hydratation statut
        if (!empty($data['DossierStatut']['statut'])) {
            $statut = $this->getServiceStatut()->get($data['DossierStatut']['statut']);
            $object->setStatut($statut);
        }

        //Hydratation des champs autres
        if (isset($data['DossierAutres'])) {
            for ($i = 1; $i <= 5; $i++) {
                $champ = 'champ-autre-' . $i;
                if (isset($data['DossierAutres'][$champ])) {
                    $method = 'setAutre' . $i;
                    $object->$method($data['DossierAutres'][$champ]);
                }
            }
        }


        return $object;
    }



    public function getDefaultStatut(): ?Statut
    {
        return $this->defaultStatut;
    }



    public function setDefaultStatut(?Statut $defaultStatut = null): self
    {
        $this->defaultStatut = $defaultStatut;

        return $this;
    }

}
