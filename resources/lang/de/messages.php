<?php

declare(strict_types=1);

return [
    'action' => [
        'label' => 'Bildtexte',
        'label_with_count' => 'Bildtexte (:described von :total beschrieben)',
        'save_record_first' => 'Speichern Sie zuerst das Formular, um die Bilder zu beschreiben.',
        'item_label' => 'Alternativtext bearbeiten',
        'item_label_missing' => 'Alternativtext fehlt: bearbeiten',
    ],
    'modal' => [
        'heading' => 'Bildtexte: :field',
        'heading_single' => 'Bildtext: :file',
        'description' => 'Beschreiben Sie jedes Bild für Personen, die es nicht sehen können, und für Suchmaschinen. Änderungen werden beim Klick auf die Schaltfläche unten gespeichert, unabhängig vom Formular.',
        'submit' => 'Texte speichern',
        'alt' => 'Alternativtext',
        'alt_locale' => 'Alternativtext (:locale)',
        'decorative' => 'Dekoratives Bild',
        'decorative_help' => 'Das Bild liefert keine Informationen, daher überspringen Screenreader es (alt=""). Die Texte bleiben erhalten.',
        'row_missing' => ':file (Beschreibung fehlt)',
        'pending' => '{1} 1 neue Datei ist noch nicht gespeichert. Speichern Sie zuerst das Formular und beschreiben Sie sie dann.|[2,*] :count neue Dateien sind noch nicht gespeichert. Speichern Sie zuerst das Formular und beschreiben Sie sie dann.',
        'empty' => 'Dieses Feld enthält keine gespeicherten Bilder.',
        'empty_single' => 'Dieses Bild ist in diesem Feld nicht gespeichert, oder Sie dürfen es nicht bearbeiten.',
    ],
    'notifications' => [
        'saved' => '{0} Nichts geändert.|{1} 1 Bildtext gespeichert.|[2,*] :count Bildtexte gespeichert.',
        'conflicts' => '{1} 1 Bild wurde inzwischen von jemand anderem geändert und nicht gespeichert. Öffnen Sie es erneut, um den neuen Text zu sehen.|[2,*] :count Bilder wurden inzwischen von jemand anderem geändert und nicht gespeichert. Öffnen Sie sie erneut, um die neuen Texte zu sehen.',
        'refused' => '{1} Sie dürfen 1 dieser Bilder nicht bearbeiten.|[2,*] Sie dürfen :count dieser Bilder nicht bearbeiten.',
        'record_missing' => 'Dieser Datensatz existiert nicht mehr. Es wurde nichts gespeichert.',
        'unauthorized' => 'Sie dürfen diese Bildtexte nicht bearbeiten.',
    ],
];
