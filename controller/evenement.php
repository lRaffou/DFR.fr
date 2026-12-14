<?php
require __DIR__ . '/../view/viewHeader.php';
require __DIR__ . '/../view/viewEvenement.php';
require __DIR__ . '/../view/viewFooter.php';

echo renderHeader('Événements | Dao Family Records', metadata: [
    'description' => 'Les prochaines dates Shotgun et les archives de The Red Night et Cœur Meurtri. Soirées techno, house et open airs de Dao Family Records à Toulouse.',
], stylesheets: ['event-concepts.css']);
echo renderEvenement();
echo renderFooter();
