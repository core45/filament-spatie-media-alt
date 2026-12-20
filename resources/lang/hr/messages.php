<?php

declare(strict_types=1);

return [
    'action' => [
        'label' => 'Tekstovi slika',
        'label_with_count' => 'Tekstovi slika (opisano :described od :total)',
        'save_record_first' => 'Najprije spremite obrazac kako biste opisali njegove slike.',
        'item_label' => 'Uredi alternativni tekst',
        'item_label_missing' => 'Nedostaje alternativni tekst: uredi',
    ],
    'modal' => [
        'heading' => 'Tekstovi slika: :field',
        'heading_single' => 'Tekst slike: :file',
        'description' => 'Opišite svaku sliku za osobe koje je ne mogu vidjeti i za tražilice. Promjene se spremaju kada pritisnete gumb ispod, neovisno o obrascu.',
        'submit' => 'Spremi tekstove',
        'alt' => 'Alternativni tekst',
        'alt_locale' => 'Alternativni tekst (:locale)',
        'decorative' => 'Ukrasna slika',
        'decorative_help' => 'Slika ne donosi nikakve informacije pa je čitači zaslona preskaču (alt=""). Tekstovi se zadržavaju.',
        'row_missing' => ':file (nedostaje opis)',
        'pending' => ':count nova datoteka još nije spremljena. Najprije spremite obrazac, a zatim je opišite.|:count nove datoteke još nisu spremljene. Najprije spremite obrazac, a zatim ih opišite.|:count novih datoteka još nije spremljeno. Najprije spremite obrazac, a zatim ih opišite.',
        'empty' => 'Ovo polje nema spremljenih slika.',
        'empty_single' => 'Ova slika nije spremljena u ovom polju ili je ne možete uređivati.',
    ],
    'notifications' => [
        'saved' => 'Spremljen je :count tekst slike.|Spremljena su :count teksta slika.|Spremljeno je :count tekstova slika.|{0} Ništa nije promijenjeno.',
        'conflicts' => ':count sliku je u međuvremenu promijenio netko drugi pa nije spremljena. Ponovno otvorite prozor da biste vidjeli novi tekst.|:count slike je u međuvremenu promijenio netko drugi pa nisu spremljene. Ponovno otvorite prozor da biste vidjeli nove tekstove.|:count slika je u međuvremenu promijenio netko drugi pa nisu spremljene. Ponovno otvorite prozor da biste vidjeli nove tekstove.',
        'refused' => 'Ne smijete uređivati :count od ovih slika.|Ne smijete uređivati :count od ovih slika.|Ne smijete uređivati :count od ovih slika.',
        'record_missing' => 'Ovaj zapis više ne postoji. Ništa nije spremljeno.',
        'unauthorized' => 'Ne smijete uređivati tekstove ovih slika.',
    ],
];
