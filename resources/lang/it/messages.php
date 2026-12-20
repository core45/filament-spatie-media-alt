<?php

declare(strict_types=1);

return [
    'action' => [
        'label' => 'Testi delle immagini',
        'label_with_count' => 'Testi delle immagini (:described descritte su :total)',
        'save_record_first' => 'Salva prima il modulo per descriverne le immagini.',
        'item_label' => 'Modifica il testo alternativo',
        'item_label_missing' => 'Testo alternativo mancante: modifica',
    ],
    'modal' => [
        'heading' => 'Testi delle immagini: :field',
        'heading_single' => 'Testo dell\'immagine: :file',
        'description' => 'Descrivi ogni immagine per le persone che non possono vederla e per i motori di ricerca. Le modifiche vengono salvate premendo il pulsante qui sotto, indipendentemente dal modulo.',
        'submit' => 'Salva testi',
        'alt' => 'Testo alternativo',
        'alt_locale' => 'Testo alternativo (:locale)',
        'decorative' => 'Immagine decorativa',
        'decorative_help' => 'L\'immagine non aggiunge informazioni, quindi gli screen reader la saltano (alt=""). I testi vengono conservati.',
        'row_missing' => ':file (descrizione mancante)',
        'pending' => '{1} 1 nuovo file non è ancora salvato. Salva prima il modulo, poi descrivilo.|[2,*] :count nuovi file non sono ancora salvati. Salva prima il modulo, poi descrivili.',
        'empty' => 'Questo campo non ha immagini salvate.',
        'empty_single' => 'Questa immagine non è salvata in questo campo, oppure non puoi modificarla.',
    ],
    'notifications' => [
        'saved' => '{0} Nessuna modifica.|{1} 1 testo di immagine salvato.|[2,*] :count testi di immagini salvati.',
        'conflicts' => '{1} 1 immagine è stata modificata nel frattempo da qualcun altro e non è stata salvata. Riapri per vedere il nuovo testo.|[2,*] :count immagini sono state modificate nel frattempo da qualcun altro e non sono state salvate. Riapri per vedere i nuovi testi.',
        'refused' => '{1} Non puoi modificare 1 di queste immagini.|[2,*] Non puoi modificare :count di queste immagini.',
        'record_missing' => 'Questo record non esiste più. Non è stato salvato nulla.',
        'unauthorized' => 'Non puoi modificare questi testi delle immagini.',
    ],
];
