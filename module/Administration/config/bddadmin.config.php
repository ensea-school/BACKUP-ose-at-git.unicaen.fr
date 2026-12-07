<?php

namespace Administration;

return [
    'unicaen-bddadmin' => [

        'data' => [
            'sources' => [
                10 => DataSource\DataSource::class,
                20 => 'data/nomenclatures.php',
                30 => 'data/default',
            ],

            'actions' => [
                'privileges' => 'Mise à jour des privilèges dans la base de données',
            ],
            'config'  => require 'data/data_updater_config.php',
        ],

        'migration' => [
            Migration\v23minimum::class,
            Migration\v24Formules::class,
            Migration\v24MisesEnPaiement::class,
            Migration\v24Primes::class,
            Migration\v24Signature::class,
            Migration\v24ParametresContrat::class,
            Migration\v24FonctionReferentielParent::class,
            Migration\v25CentreCoutsTypeMission::class,
            Migration\v25DoublonsValidations::class,
            Migration\v24ParametresAnnualises::class,
            Migration\v25Workflow::class,
            Migration\v25ExportRh::class,
            Migration\v25CheminPedagogique::class,
            Migration\v25ChampsAutres::class,
            Migration\v25MissionTauxCongesPayes::class,
        ],
    ],

    'services' => [
        DataSource\DataSource::class => DataSource\DataSourceFactory::class,
    ],

];