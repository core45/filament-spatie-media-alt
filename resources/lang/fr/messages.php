<?php

declare(strict_types=1);

return [
    'action' => [
        'label' => 'Textes des images',
        'label_with_count' => 'Textes des images (:described décrites sur :total)',
        'save_record_first' => 'Enregistrez d\'abord le formulaire pour décrire ses images.',
        'item_label' => 'Modifier le texte alternatif',
        'item_label_missing' => 'Texte alternatif manquant : modifier',
    ],
    'modal' => [
        'heading' => 'Textes des images : :field',
        'heading_single' => 'Texte de l\'image : :file',
        'description' => 'Décrivez chaque image pour les personnes qui ne peuvent pas la voir et pour les moteurs de recherche. Les modifications sont enregistrées en cliquant sur le bouton ci-dessous, indépendamment du formulaire.',
        'submit' => 'Enregistrer les textes',
        'alt' => 'Texte alternatif',
        'alt_locale' => 'Texte alternatif (:locale)',
        'decorative' => 'Image décorative',
        'decorative_help' => 'L\'image n\'apporte aucune information, les lecteurs d\'écran l\'ignorent donc (alt=""). Les textes sont conservés.',
        'row_missing' => ':file (description manquante)',
        'pending' => '{1} 1 nouveau fichier n\'est pas encore enregistré. Enregistrez d\'abord le formulaire, puis décrivez-le.|[2,*] :count nouveaux fichiers ne sont pas encore enregistrés. Enregistrez d\'abord le formulaire, puis décrivez-les.',
        'empty' => 'Ce champ ne contient aucune image enregistrée.',
        'empty_single' => 'Cette image n\'est pas enregistrée dans ce champ, ou vous ne pouvez pas la modifier.',
    ],
    'notifications' => [
        'saved' => '{0} Rien n\'a changé.|{1} 1 texte d\'image enregistré.|[2,*] :count textes d\'images enregistrés.',
        'conflicts' => '{1} 1 image a été modifiée entre-temps par quelqu\'un d\'autre et n\'a pas été enregistrée. Rouvrez pour voir le nouveau texte.|[2,*] :count images ont été modifiées entre-temps par quelqu\'un d\'autre et n\'ont pas été enregistrées. Rouvrez pour voir les nouveaux textes.',
        'refused' => '{1} Vous n\'avez pas le droit de modifier 1 de ces images.|[2,*] Vous n\'avez pas le droit de modifier :count de ces images.',
        'record_missing' => 'Cet enregistrement n\'existe plus. Rien n\'a été enregistré.',
        'unauthorized' => 'Vous n\'avez pas le droit de modifier ces textes d\'images.',
    ],
];
