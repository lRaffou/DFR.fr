<?php
require __DIR__ . '/../view/viewHeader.php';
require __DIR__ . '/../view/viewVideo.php';
require __DIR__ . '/../view/viewFooter.php';

echo renderHeader('Vidéos | Dao Family Records', metadata: [
    'description' => 'Les clips, lives et audios officiels des artistes Dao Family Records. Retrouvez les productions du label et les DJ sets filmés sur YouTube.',
], stylesheets: ['video-editorial.css']);
echo renderVideo();
echo renderFooter();
