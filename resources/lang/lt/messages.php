<?php

declare(strict_types=1);

return [
    'action' => [
        'label' => 'Vaizdų tekstai',
        'label_with_count' => 'Vaizdų tekstai (aprašyta :described iš :total)',
        'save_record_first' => 'Pirmiausia išsaugokite formą, kad galėtumėte aprašyti jos vaizdus.',
        'item_label' => 'Redaguoti alternatyvųjį tekstą',
        'item_label_missing' => 'Trūksta alternatyviojo teksto: redaguoti',
    ],
    'modal' => [
        'heading' => 'Vaizdų tekstai: :field',
        'heading_single' => 'Vaizdo tekstas: :file',
        'description' => 'Aprašykite kiekvieną vaizdą žmonėms, kurie jo nemato, ir paieškos sistemoms. Pakeitimai išsaugomi paspaudus žemiau esantį mygtuką, nepriklausomai nuo formos.',
        'submit' => 'Išsaugoti tekstus',
        'alt' => 'Alternatyvusis tekstas',
        'alt_locale' => 'Alternatyvusis tekstas (:locale)',
        'decorative' => 'Dekoratyvus vaizdas',
        'decorative_help' => 'Vaizdas nepateikia jokios informacijos, todėl ekrano skaitytuvai jį praleidžia (alt=""). Tekstai išsaugomi.',
        'row_missing' => ':file (trūksta aprašymo)',
        'pending' => ':count naujas failas dar neišsaugotas. Pirmiausia išsaugokite formą, tada jį aprašykite.|:count nauji failai dar neišsaugoti. Pirmiausia išsaugokite formą, tada juos aprašykite.|:count naujų failų dar neišsaugota. Pirmiausia išsaugokite formą, tada juos aprašykite.',
        'empty' => 'Šiame lauke nėra išsaugotų vaizdų.',
        'empty_single' => 'Šis vaizdas nėra išsaugotas šiame lauke arba negalite jo redaguoti.',
    ],
    'notifications' => [
        'saved' => 'Išsaugotas :count vaizdo tekstas.|Išsaugoti :count vaizdų tekstai.|Išsaugota :count vaizdų tekstų.|{0} Nieko nepakeista.',
        'conflicts' => ':count vaizdą tuo metu pakeitė kitas asmuo ir jis nebuvo išsaugotas. Atidarykite iš naujo, kad pamatytumėte naują tekstą.|:count vaizdus tuo metu pakeitė kitas asmuo ir jie nebuvo išsaugoti. Atidarykite iš naujo, kad pamatytumėte naujus tekstus.|:count vaizdų tuo metu pakeitė kitas asmuo ir jie nebuvo išsaugoti. Atidarykite iš naujo, kad pamatytumėte naujus tekstus.',
        'refused' => 'Negalite redaguoti :count iš šių vaizdų.|Negalite redaguoti :count iš šių vaizdų.|Negalite redaguoti :count iš šių vaizdų.',
        'record_missing' => 'Šio įrašo nebėra. Niekas neišsaugota.',
        'unauthorized' => 'Negalite redaguoti šių vaizdų tekstų.',
    ],
];
