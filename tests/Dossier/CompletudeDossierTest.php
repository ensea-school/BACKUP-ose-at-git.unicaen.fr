<?php

namespace Dossier;

use Dossier\Tbl\Process\DossierProcess;
use Intervenant\Entity\Db\Statut;
use tests\OseTestCase;

/**
 * Class de test pour le calcul de la complétude des données personnelles
 */
class CompletudeDossierTest extends OseTestCase
{
    private DossierProcess $service;



    protected function setUp(): void
    {
        $this->service = new DossierProcess();

    }



    /**
     * Test de la complétude identité pour un cas particulier : au moins
     * un champs obligatoire n'est pas fourni
     *
     * @return void
     */
    public function testCompletudeIdentiteRetourneFalseSiChampManquant(): void
    {
        $dossier = [
            'civilite_id' => '1',
            'nom_usuel'   => 'Dupont',
            'prenom'      => 'Jean',
            // 'date_naissance' est manquant
        ];
        $this->assertFalse($this->service->getCalculateurCompletude()->completudeIdentite($dossier));
    }



    /**
     * Test de la complétude identité pour un cas particulier : tous les champs
     * obligatoires sont fournis
     *
     * @return void
     */
    public function testCompletudeIdentiteRetourneTrueSiTousChampsPresents(): void
    {
        $dossier = [
            'civilite_id'    => '1',
            'nom_usuel'      => 'Dupont',
            'prenom'         => 'Jean',
            'date_naissance' => '1990-01-01',
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeIdentite($dossier));
    }



    /**
     * Test de la complétude identité pour un cas particulier : au moins
     * un champs obligatoire est vide
     *
     * @return void
     */
    public function testCompletudeIdentiteRetourneFalseSiChampVide(): void
    {
        $dossier = [
            'civilite_id'    => '',
            'nom_usuel'      => 'Dupont',
            'prenom'         => 'Jean',
            'date_naissance' => '1990-01-01',
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeIdentite($dossier));
    }



    /**
     * Test de la complétude identité complémentaire pour un cas particulier : les données d'identité
     * complémentaire ne sont pas demandé donc on considéra que c'est complet
     *
     * @return void
     */
    public function testCompletudeIdentiteComplementaireRetourneTrueQuandIdentiteComplementaireDesactivee(): void
    {
        $dossier = [
            'dossier_identite_comp' => false,
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeIdentiteComplementaire($dossier));
    }



    /**
     * Test de la complétude identité complémentaire pour un cas particulier : au moins un champs obligatoire n'est
     * pas fourni
     *
     * @return void
     */
    public function testCompletudeIdentiteComplementaireRetourneFalseQuandChampsObligatoireManquant(): void
    {
        $dossier = [
            'dossier_identite_comp' => true,
            'pays_naissance_id'     => 1,
            'pays_nationalite_id'   => '',
            // vide
            'commune_naissance'     => 'Paris',
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeIdentiteComplementaire($dossier));
    }



    public function testCompletudeIdentiteComplementaireRetourneFalseSiFranceSansDepartement(): void
    {
        $dossier = [
            'dossier_identite_comp'    => true,
            'pays_naissance_id'        => 1,
            'pays_nationalite_id'      => 1,
            'commune_naissance'        => 'Paris',
            'libelle_pays_naissance'   => 'France',
            'departement_naissance_id' => '',
            // Manquant
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeIdentiteComplementaire($dossier));
    }



    /**
     * Test de la complétude identité complémentaire pour un cas particulier : pays naissance france et
     * département bien fourni
     *
     * @return void
     */
    public function testCompletudeIdentiteComplementaireRetourneTrueQuandFranceAvecDepartement(): void
    {
        $dossier = [
            'dossier_identite_comp'    => true,
            'pays_naissance_id'        => 1,
            'pays_nationalite_id'      => 1,
            'commune_naissance'        => 'Paris',
            'libelle_pays_naissance'   => 'France',
            'departement_naissance_id' => 75,
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeIdentiteComplementaire($dossier));
    }



    /**
     * Test de la complétude identité complémentaire pour un cas particulier : pays naissance différent de france et
     * département non fourni
     *
     * @return void
     */
    public function testCompletudeIdentiteComplementaireRetourneTrueQuandAutreQueFranceSansDepartement(): void
    {
        $dossier = [
            'dossier_identite_comp'    => true,
            'pays_naissance_id'        => 1,
            'pays_nationalite_id'      => 1,
            'commune_naissance'        => 'Paris',
            'libelle_pays_naissance'   => 'Belgique',
            'departement_naissance_id' => '',
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeIdentiteComplementaire($dossier));
    }



    /**
     * Test de la complétude identité complémentaire pour un cas particulier : la situation matrimoniqle est
     * obligatoire, mais aucune valeur n'est fournie, sans date de situation matrimoniale
     *
     * @return void
     */
    public function testCompletudeIdentiteComplementaireRetourneFalseSituationMatriSansDateNiCode(): void
    {
        $dossier = [
            'dossier_identite_comp'          => true,
            'dossier_situation_matrimoniale' => true,
            // Absence de SITUATION_MATRIMONIALE_CODE et de SITUATION_MATRIMONIALE_DATE
            'pays_naissance_id'              => 1,
            'pays_nationalite_id'            => 1,
            'commune_naissance'              => 'Paris',
            'libelle_pays_naissance'         => 'Espagne',
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeIdentiteComplementaire($dossier));
    }



    /**
     * Test de la complétude identité complémentaire pour un cas particulier : situation matrimoniale obligatoire,
     * célibataire et pas de date de situation matrimoniale fournie
     *
     * @return void
     */
    public function testCompletudeIdentiteComplementaireRetourneTrueSiCelibataireSansDate(): void
    {
        $dossier = [
            'dossier_identite_comp'          => true,
            'dossier_situation_matrimoniale' => true,
            'situation_matrimoniale_code'    => Statut::CODE_SITUATION_MATRIMONIALE_CELIBATAIRE,
            // Célibataire
            'pays_naissance_id'              => 1,
            'pays_nationalite_id'            => 1,
            'commune_naissance'              => 'Lyon',
            'libelle_pays_naissance'         => 'Espagne',
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeIdentiteComplementaire($dossier));
    }



    /**
     * Test de la complétude identité complémentaire pour un cas particulier : Situation matrimoniale
     * obligatoire, autre que célibataire et date de la situation non fournie
     *
     * @return void
     */
    public function testCompletudeIdentiteComplementaireRetourneFalseSiAutreQueCelibataireSansDate(): void
    {
        $dossier = [
            'dossier_identite_comp'          => true,
            'dossier_situation_matrimoniale' => true,
            'situation_matrimoniale_code'    => 'DIV',
            'pays_naissance_id'              => 1,
            'pays_nationalite_id'            => 1,
            'commune_naissance'              => 'Lyon',
            'libelle_pays_naissance'         => 'Espagne',
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeIdentiteComplementaire($dossier));
    }



    /**
     * Test de la complétude identité complémentaire pour un cas particulier : tout est fourni
     * et la situation matrimoniqle est obligatoire
     *
     * @return void
     */
    public function testCompletudeIdentiteComplementaireRetourneTrueSiSituationMatriAvecDate(): void
    {
        $dossier = [
            'dossier_identite_comp'          => true,
            'dossier_situation_matrimoniale' => true,
            'situation_matrimoniale_code'    => 'DIV',
            'situation_matrimoniale_date'    => '1990-01-01',
            'pays_naissance_id'              => 1,
            'pays_nationalite_id'            => 1,
            'commune_naissance'              => 'Lyon',
            'libelle_pays_naissance'         => 'Espagne',
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeIdentiteComplementaire($dossier));
    }



    /**
     * Test de la complétude contact pour un cas particulier : le bloc contact n'est pas demandé
     * donc on considéra qu'il est complet
     *
     * @return void
     */
    public function testCompletudeContactRetourneTrueQuandContactDesactive(): void
    {
        $dossier = [
            'dossier_contact' => false,
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeContact($dossier));
    }



    /**
     * Test de la complétude contact pour un cas particulier : email perso obligatoire, mais
     * non renseigné
     *
     * @return void
     */
    public function testCompletudeContactRetourneFalseSiEmailPersoRequisMaisVide(): void
    {
        $dossier = [
            'dossier_contact'     => true,
            'dossier_email_perso' => true,
            'email_perso'         => '',
            'email_pro'           => '',
            'dossier_tel_perso'   => false,
            'tel_perso'           => '',
            'tel_pro'             => '0123456789',
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeContact($dossier));
    }



    /**
     * Test de la complétude contact pour un cas particulier : aucun email n'est renseigné
     * donc l'email perso devient automatiquement obligatoire
     *
     * @return void
     */
    public function testCompletudeContactRetourneFalseSiAucunEmailRenseigne(): void
    {
        $dossier = [
            'dossier_contact'     => true,
            'dossier_email_perso' => false,
            'email_perso'         => '',
            'email_pro'           => '',
            'dossier_tel_perso'   => false,
            'tel_perso'           => '0611223344',
            'tel_pro'             => '',
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeContact($dossier));
    }



    /**
     * Test de la complétude contact pour un cas particulier : Tel perso obligatoire,
     * mais non renseigné
     *
     * @return void
     */
    public function testCompletudeContactRetourneFalseSiTelPersoRequisMaisVide(): void
    {
        $dossier = [
            'dossier_contact'     => true,
            'dossier_tel_perso'   => true,
            'tel_perso'           => '',
            'tel_pro'             => '',
            'dossier_email_perso' => false,
            'email_perso'         => 'test@email.com',
            'email_pro'           => '',
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeContact($dossier));
    }



    /**
     * Test de la complétude contact pour un cas particulier : aucun téléphone n'est renseigné
     * le téléphone perso devient donc obligatoire
     *
     * @return void
     */
    public function testCompletudeContactRetourneFalseSiAucunTelephoneRenseigne(): void
    {
        $dossier = [
            'dossier_contact'     => true,
            'tel_perso'           => '',
            'tel_pro'             => '',
            'dossier_tel_perso'   => false,
            'email_perso'         => 'test@email.com',
            'email_pro'           => '',
            'dossier_email_perso' => false,
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeContact($dossier));
    }



    /**
     * Test de la complétude contact pour un cas particulier : tous les champs sont fourni,
     * email perso et tel pro obligatoire
     *
     * @return void
     */
    public function testCompletudeContactRetourneTrueAvecEmailEtTelephoneRenseignes(): void
    {
        $dossier = [
            'dossier_contact'     => true,
            'dossier_email_perso' => true,
            'email_perso'         => 'test@email.com',
            'email_pro'           => '',
            'dossier_tel_perso'   => true,
            'tel_perso'           => '0611223344',
            'tel_pro'             => '0611223344',
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeContact($dossier));
    }



    /**
     * Test de la complétude contact pour un cas particulier : tous les champs sont fourni,
     * email perso et tel pro obligatoire
     *
     * @return void
     */
    public function testCompletudeContactRetourneTrueAvecInfosNonRenseignes(): void
    {
        $dossier = [
            'dossier_contact'     => true,
            'dossier_email_perso' => true,
            'email_perso'         => 'test@email.com',
            'email_pro'           => '',
            'dossier_tel_perso'   => true,
            'tel_perso'           => '0611223344',
            'tel_pro'             => '',
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeContact($dossier));
    }



    /**
     * Test de la complétude adresse pour un cas particulier : adresse demandée,
     * donc on considère qu'il est complet
     *
     * @return void
     */
    public function testCompletudeAdresseRetourneTrueQuandAdresseDesactivee(): void
    {
        $dossier = [
            'dossier_adresse' => false,
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeAdresse($dossier));
    }



    /**
     * Test de la complétude adresse pour un cas particulier : aucune infos d'adresse
     * n'est fourni hormis la commune et le code postal
     *
     * @return void
     */
    public function testCompletudeAdresseRetourneFalseSiAucuneInfoAdresse(): void
    {
        $dossier = [
            'dossier_adresse'     => true,
            'adresse_precisions'  => '',
            'adresse_lieu_dit'    => '',
            'adresse_voie'        => '',
            'adresse_numero'      => '',
            'adresse_commune'     => 'Paris',
            'adresse_code_postal' => '75000',
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeAdresse($dossier));
    }



    /**
     * Test de la complétude adresse pour un cas particulier : adresse fournie
     * sans commune ni code postal
     *
     * @return void
     */
    public function testCompletudeAdresseRetourneFalseSiCommuneOuCodePostalManquant(): void
    {
        $dossier = [
            'dossier_adresse'     => true,
            'adresse_precisions'  => '',
            'adresse_lieu_dit'    => '',
            'adresse_voie'        => 'Rue de Rivoli',
            'adresse_numero'      => '1',
            'adresse_commune'     => '',
            'adresse_code_postal' => '',
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeAdresse($dossier));
    }



    /**
     * Test de la complétude adresse pour un cas particulier : adresse fournie complète avec
     * commune et code postal
     *
     * @return void
     */
    public function testCompletudeAdresseRetourneTrueSiAdresseVoieEtNumeroRenseignesEtCommuneEtCodePostalOk()
    {
        $dossier = [
            'dossier_adresse'     => true,
            'adresse_precisions'  => '',
            'adresse_lieu_dit'    => '',
            'adresse_voie'        => 'Rue de la Paix',
            'adresse_numero'      => '10',
            'adresse_commune'     => 'Paris',
            'adresse_code_postal' => '75002',
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeAdresse($dossier));
    }



    /**
     * Test de la complétude adresse pour un cas particulier : adresse fourni avec un
     * lieu dit et commune et code postal
     *
     * @return void
     */
    public function testCompletudeAdresseRetourneTrueSiLieuDitEstRenseigneEtCommuneEtCodePostalOk(): void
    {
        $dossier = [
            'dossier_adresse'     => true,
            'adresse_precisions'  => '',
            'adresse_lieu_dit'    => 'Ferme du bois',
            'adresse_voie'        => '',
            'adresse_numero'      => '',
            'adresse_commune'     => 'Lyon',
            'adresse_code_postal' => '69000',
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeAdresse($dossier));
    }



    /**
     * Test de la complétude adresse pour un cas particulier : adresse fourni avec une
     * précision et commune et code postal
     *
     * @return void
     */
    public function testCompletudeAdresseRetourneTrueSiPrecisionsRenseigneesEtCommuneEtCodePostalOk()
    {
        $dossier = [
            'dossier_adresse'     => true,
            'adresse_precisions'  => 'Appartement 12B',
            'adresse_lieu_dit'    => '',
            'adresse_voie'        => '',
            'adresse_numero'      => '',
            'adresse_commune'     => 'Nice',
            'adresse_code_postal' => '06000',
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeAdresse($dossier));
    }



    /**
     * Test de la complétude adresse pour un cas particulier : adresse fourni avec une
     * précision et commune et code postal
     *
     * @return void
     */
    public function testCompletudeAdresseRetourneFalseSiVoieRenseigneeMaisPasNumeroVoieEtCommuneEtCodePostalOk(): void
    {
        $dossier = [
            'dossier_adresse'     => true,
            'adresse_precisions'  => 'Appartement 12B',
            'adresse_lieu_dit'    => '',
            'adresse_voie'        => 'RUE',
            'adresse_numero'      => '',
            'adresse_commune'     => 'Nice',
            'adresse_code_postal' => '06000',
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeAdresse($dossier));
    }



    /**
     * Test de la complétude banque pour un cas particulier : informations bancaires non
     * demandées donc on considère que c'est complet
     *
     * @return void
     */
    public function testCompletudeBanqueRetourneTrueQuandBanqueDesactivee()
    {
        $dossier = [
            'dossier_banque' => false,
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeBanque($dossier));
    }



    /**
     * Test de la complétude banque pour un cas particulier : Iban non fourni
     *
     * @return void
     */
    public function testCompletudeBanqueRetourneFalseSiIBANVide(): void
    {
        $dossier = [
            'dossier_banque' => true,
            'iban'           => '',
            'bic'            => 'ABCDFRPPXXX',
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeBanque($dossier));
    }



    /**
     * Test de la complétude banque pour un cas particulier : Bic non fourni
     *
     * @return void
     */
    public function testCompletudeBanqueRetourneFalseSiBICVide(): void
    {
        $dossier = [
            'dossier_banque' => true,
            'iban'           => 'FR7630004000031234567890143',
            'bic'            => '',
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeBanque($dossier));
    }



    /**
     * Test de la complétude banque pour un cas particulier : Iban et Bic non fourni
     *
     * @return void
     */
    public function testCompletudeBanqueRetourneFalseSiIBANEtBICVides(): void
    {
        $dossier = [
            'dossier_banque' => true,
            'iban'           => '',
            'bic'            => '',
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeBanque($dossier));
    }



    /**
     * Test de la complétude banque pour un cas particulier : Bic et Iban fourni
     *
     * @return void
     */
    public function testCompletudeBanqueRetourneTrueSiIBANEtBICRenseignes()
    {
        $dossier = [
            'dossier_banque' => true,
            'iban'           => 'FR7630004000031234567890143',
            'bic'            => 'ABCDFRPPXXX',
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeBanque($dossier));
    }



    /**
     * Test de la complétude INSEE pour un cas particulier : INSEE non demandé
     * donc on considère que c'est complet
     *
     * @return void
     */
    public function testCompletudeInseeRetourneTrueQuandInseeDesactive(): void
    {
        $dossier = [
            'dossier_insee' => false,
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeInsee($dossier));
    }



    /**
     * Test de la complétude INSEE pour un cas particulier : INSEE non fourni
     *
     * @return void
     */
    public function testCompletudeInseeRetourneFalseQuandNumeroInseeVide(): void
    {
        $dossier = [
            'dossier_insee' => true,
            'numero_insee'  => '',
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeInsee($dossier));
    }



    /**
     * Test de la complétude INSEE pour un cas particulier : INSEE fourni
     *
     * @return void
     */
    public function testCompletudeInseeRetourneTrueQuandNumeroInseeRenseigne(): void
    {
        $dossier = [
            'dossier_insee' => true,
            'numero_insee'  => '1234567890123',
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeInsee($dossier));
    }



    /**
     * Test de la complétude Employeur pour un cas particulier : employeur non demandé
     * donc on considéra que c'est complet
     *
     * @return void
     */
    public function testCompletudeEmployeurRetourneTrueQuandEmployeurDesactive(): void
    {
        $dossier = [
            'dossier_employeur' => false,
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeEmployeur($dossier));
    }



    /**
     * Test de la complétude Employeur pour un cas particulier : employeur demandé mais
     * facultatif
     *
     * @return void
     */
    public function testCompletudeEmployeurRetourneTrueQuandEmployeurFacultatifEtNonRenseigne(): void
    {
        $dossier = [
            'dossier_employeur'            => true,
            'dossier_employeur_facultatif' => true,
            'employeur_id'                 => '',
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeEmployeur($dossier));
    }



    /**
     * Test de la complétude Employeur pour un cas particulier : employeur obligatoire,
     * mais non renseigné
     * @return void
     */
    public function testCompletudeEmployeurRetourneFalseQuandEmployeurObligatoireEtNonRenseigne(): void
    {
        $dossier = [
            'dossier_employeur'            => true,
            'dossier_employeur_facultatif' => false,
            'employeur_id'                 => '',
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeEmployeur($dossier));
    }



    /**
     * Test de la complétude Employeur pour un cas particulier : employeur demandé et fourni
     *
     * @return void
     */
    public function testCompletudeEmployeurRetourneTrueQuandEmployeurObligatoireEtRenseigne(): void
    {
        $dossier = [
            'dossier_employeur'            => true,
            'dossier_employeur_facultatif' => false,
            'employeur_id'                 => 123,
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeEmployeur($dossier));
    }



    /**
     * Test de la complétude champs autres pour un cas particulier : champs autres désactivés
     * donc on considéra que c'est complet
     *
     * @return void
     */
    public function testCompletudeChampsAutresRetourneTrueQuandChampDesactive(): void
    {
        $numero  = 1;
        $dossier = [
            'dossier_autre_1' => false,
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeChampsAutres($dossier, $numero));
    }



    /**
     * Test de la complétude champs autres pour un cas particulier : champs autres demandé
     * mais facultatif
     *
     * @return void
     */
    public function testCompletudeChampsAutresRetourneTrueQuandChampFacultatifEtVide(): void
    {
        $numero  = 2;
        $dossier = [
            'dossier_autre_2'             => true,
            'dossier_autre_2_obligatoire' => false,
            'autre_2'                     => '',
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeChampsAutres($dossier, $numero));
    }



    /**
     * Test de la complétude champs autres pour un cas particulier : champs autres obligatoires
     * mais non fourni
     *
     * @return void
     */
    public function testCompletudeChampsAutresRetourneFalseQuandChampObligatoireEtVide(): void
    {
        $numero  = 3;
        $dossier = [
            'dossier_autre_3'             => true,
            'dossier_autre_3_obligatoire' => true,
            'autre_3'                     => '',
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeChampsAutres($dossier, $numero));
    }



    /**
     * Test de la complétude champs autres pour un cas particulier : champs autres obligatoire
     * et fourni
     *
     * @return void
     */
    public function testCompletudeChampsAutresRetourneTrueQuandChampObligatoireEtRenseigne(): void
    {
        $numero  = 4;
        $dossier = [
            'dossier_autre_4'             => true,
            'dossier_autre_4_obligatoire' => true,
            'autre_4'                     => 'Quelque chose',
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeChampsAutres($dossier, $numero));
    }



    /**
     * Test du calcul complétude avant recrutement un cas particulier : Tout est demandé et tout
     * est complet
     *
     * @return void
     */
    public function testCompletudeAvantRecrutementRetourneTrueSiToutEstComplet(): void
    {
        $dossier = [
            'dossier_identite_comp' => 1,
            'dossier_contact'       => 1,
            'dossier_adresse'       => 1,
            'dossier_insee'         => 1,
            'dossier_banque'        => 1,
            'dossier_employeur'     => 1,
            'dossier_autre_1'       => 1,
            'dossier_autre_2'       => 1,
            'dossier_autre_3'       => 1,
            'dossier_autre_4'       => 1,
            'dossier_autre_5'       => 1,
        ];

        $destination = [
            'completude_statut'        => true,
            'completude_identite'      => true,
            'completude_identite_comp' => true,
            'completude_contact'       => true,
            'completude_adresse'       => true,
            'completude_insee'         => true,
            'completude_banque'        => true,
            'completude_employeur'     => true,
            'completude_autre_1'       => true,
            'completude_autre_2'       => true,
            'completude_autre_3'       => true,
            'completude_autre_4'       => true,
            'completude_autre_5'       => true,
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeAvantRecrutement($dossier, $destination));
    }



    /**
     * Test du calcul complétude avant recrutement un cas particulier : les informations d'identité
     * ne sont pas complète
     *
     * @return void
     */
    public function testCompletudeAvantRecrutementRetourneFalseSiIdentiteIncomplet(): void
    {
        $dossier     = ['dossier_contact' => 1];
        $destination = ['completude_identite' => false,
                        'completude_contact'  => true];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeAvantRecrutement($dossier, $destination));
    }



    /**
     * Test du calcul complétude avant recrutement un cas particulier : tous les blocs
     * demandés ne sont pas complets
     *
     * @return void
     */
    public function testCompletudeAvantRecrutementRetourneFalseSiUnBlocDemandeEstIncomplet()
    {
        $dossier = [
            'dossier_identite_comp' => 1,
            'dossier_contact'       => 1,
        ];

        $destination = [
            'completude_statut'        => true,
            'completude_identite'      => true,
            'completude_identite_comp' => true,
            'completude_contact'       => false,
            // bloc activé mais incomplet
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completucompletudeAvantRecrutement($dossier, $destination));
    }



    /**
     * Test du calcul complétude avant recrutement un cas particulier : des blocs sont complets,
     * mais non demandés
     *
     * @return void
     */
    public function testCompletudeAvantRecrutementIgnoreBlocNonDemande(): void
    {
        $dossier = [
            'dossier_contact' => 0,
            'dossier_autre_1' => 0,
        ];

        $destination = [
            'completude_statut'   => true,
            'completude_identite' => true,
            'completude_contact'  => false,
            'completude_autre_1'  => false,
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeAvantRecrutement($dossier, $destination));
    }



    /**
     * Test du calcul complétude après recrutement un cas particulier : tous les
     * blocs demandés sont complets
     *
     * @return void
     */
    public function testCompletudeApresRecrutementRetourneTrueSiToutEstComplet(): void
    {
        $dossier = [
            'dossier_identite_comp' => 2,
            'dossier_contact'       => 2,
            'dossier_adresse'       => 2,
            'dossier_insee'         => 2,
            'dossier_banque'        => 2,
            'dossier_employeur'     => 2,
            'dossier_autre_1'       => 2,
            'dossier_autre_2'       => 2,
            'dossier_autre_3'       => 2,
            'dossier_autre_4'       => 2,
            'dossier_autre_5'       => 2,
        ];

        $destination = [
            'completude_statut'        => true,
            'completude_identite_comp' => true,
            'completude_contact'       => true,
            'completude_adresse'       => true,
            'completude_insee'         => true,
            'completude_banque'        => true,
            'completude_employeur'     => true,
            'completude_autre_1'       => true,
            'completude_autre_2'       => true,
            'completude_autre_3'       => true,
            'completude_autre_4'       => true,
            'completude_autre_5'       => true,
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeApresRecrutement($dossier, $destination));
    }



    /**
     * Test du calcul complétude après recrutement un cas particulier : un des blocs
     * demandés n'est pas complet
     *
     * @return void
     */
    public function testCompletudeApresRecrutementRetourneFalseSiUnBlocDemandeEstIncomplet(): void
    {
        $dossier = [
            'dossier_contact' => 2,
        ];

        $destination = [
            'completude_contact' => false,
        ];

        $this->assertFalse($this->service->getCalculateurCompletude()->completudeApresRecrutement($dossier, $destination));
    }



    /**
     * Test du calcul complétude après recrutement un cas particulier : tous les
     * blocs demandés sont complets
     *
     * @return void
     */
    public function testCompletudeApresRecrutementRetourneTrueSiTousLesBlocsSontDesactives(): void
    {
        $dossier = [
            'dossier_contact' => 0,
            'dossier_adresse' => 1,
            'dossier_banque'  => 0,
        ];

        $destination = [
            'completude_contact' => false,
            'completude_adresse' => false,
            'completude_banque'  => false,
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeApresRecrutement($dossier, $destination));
    }



    /**
     * Test du calcul complétude après recrutement un cas particulier : ne vérifie que les
     * blocs demandés aprés le recrutement
     *
     * @return void
     */
    public function testCompletudeApresRecrutementIgnoreLesBlocsDemandesAvantRecrutementOuDesactive(): void
    {
        $dossier = [
            'dossier_contact' => 1,
            'dossier_insee'   => 0,
            'dossier_banque'  => 2,
        ];

        $destination = [
            'completude_contact' => false,
            'completude_insee'   => false,
            'completude_banque'  => true,
        ];

        $this->assertTrue($this->service->getCalculateurCompletude()->completudeApresRecrutement($dossier, $destination));
    }

}
