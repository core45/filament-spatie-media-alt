<?php

declare(strict_types=1);

return [
    'action' => [
        'label' => 'Teksty obrazów',
        'label_with_count' => 'Teksty obrazów (opisano :described z :total)',
        'save_record_first' => 'Najpierw zapisz formularz, aby opisać jego obrazy.',
        'item_label' => 'Edytuj tekst alternatywny',
        'item_label_missing' => 'Brak tekstu alternatywnego: edytuj',
    ],
    'modal' => [
        'heading' => 'Teksty obrazów: :field',
        'heading_single' => 'Tekst obrazu: :file',
        'description' => 'Opisz każdy obraz dla osób, które go nie widzą, oraz dla wyszukiwarek. Zmiany zapisują się po naciśnięciu przycisku poniżej, niezależnie od formularza.',
        'submit' => 'Zapisz teksty',
        'alt' => 'Tekst alternatywny',
        'alt_locale' => 'Tekst alternatywny (:locale)',
        'decorative' => 'Obraz dekoracyjny',
        'decorative_help' => 'Obraz nie wnosi żadnych informacji, więc czytniki ekranu go pomijają (alt=""). Teksty zostają zachowane.',
        'row_missing' => ':file (brak opisu)',
        'pending' => ':count nowy plik nie jest jeszcze zapisany. Najpierw zapisz formularz, a potem go opisz.|:count nowe pliki nie są jeszcze zapisane. Najpierw zapisz formularz, a potem je opisz.|:count nowych plików nie jest jeszcze zapisanych. Najpierw zapisz formularz, a potem je opisz.',
        'empty' => 'To pole nie ma zapisanych obrazów.',
        'empty_single' => 'Ten obraz nie jest zapisany w tym polu albo nie możesz go edytować.',
    ],
    'notifications' => [
        'saved' => 'Zapisano :count tekst obrazu.|Zapisano :count teksty obrazów.|Zapisano :count tekstów obrazów.|{0} Nic nie zmieniono.',
        'conflicts' => ':count obraz został w międzyczasie zmieniony przez kogoś innego i nie został zapisany. Otwórz ponownie, aby zobaczyć nowy tekst.|:count obrazy zostały w międzyczasie zmienione przez kogoś innego i nie zostały zapisane. Otwórz ponownie, aby zobaczyć nowe teksty.|:count obrazów zostało w międzyczasie zmienionych przez kogoś innego i nie zostało zapisanych. Otwórz ponownie, aby zobaczyć nowe teksty.',
        'refused' => 'Nie możesz edytować :count z tych obrazów.|Nie możesz edytować :count z tych obrazów.|Nie możesz edytować :count z tych obrazów.',
        'record_missing' => 'Ten rekord już nie istnieje. Nic nie zapisano.',
        'unauthorized' => 'Nie możesz edytować tych tekstów obrazów.',
    ],
];
