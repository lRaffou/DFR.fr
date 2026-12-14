<?php
require __DIR__ . '/../view/viewHeader.php';
require __DIR__ . '/../view/viewInformation.php';
require __DIR__ . '/../view/viewFooter.php';

echo renderHeader('Informations et confidentialité | Dao Family Records', metadata: [
    'canonical' => dfrAbsoluteUrl('/controller/informations.php'),
    'description' => 'Coordonnées de Dao Family Records, hébergement du site et informations sur les services Spotify, YouTube et Shotgun intégrés.',
], stylesheets: ['information.css']);
echo renderInformation();
echo renderFooter();
