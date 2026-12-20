<?php

declare(strict_types=1);

return [
    'action' => [
        'label' => 'Textos das imagens',
        'label_with_count' => 'Textos das imagens (:described de :total descritas)',
        'save_record_first' => 'Guarde primeiro o formulário para descrever as respetivas imagens.',
        'item_label' => 'Editar texto alternativo',
        'item_label_missing' => 'Texto alternativo em falta: editar',
    ],
    'modal' => [
        'heading' => 'Textos das imagens: :field',
        'heading_single' => 'Texto da imagem: :file',
        'description' => 'Descreva cada imagem para as pessoas que não a conseguem ver e para os motores de busca. As alterações são guardadas ao premir o botão abaixo, independentemente do formulário.',
        'submit' => 'Guardar textos',
        'alt' => 'Texto alternativo',
        'alt_locale' => 'Texto alternativo (:locale)',
        'decorative' => 'Imagem decorativa',
        'decorative_help' => 'A imagem não acrescenta informação, por isso os leitores de ecrã ignoram-na (alt=""). Os textos são mantidos.',
        'row_missing' => ':file (descrição em falta)',
        'pending' => '{1} 1 ficheiro novo ainda não está guardado. Guarde primeiro o formulário e depois descreva-o.|[2,*] :count ficheiros novos ainda não estão guardados. Guarde primeiro o formulário e depois descreva-os.',
        'empty' => 'Este campo não tem imagens guardadas.',
        'empty_single' => 'Esta imagem não está guardada neste campo, ou não a pode editar.',
    ],
    'notifications' => [
        'saved' => '{0} Nada foi alterado.|{1} 1 texto de imagem guardado.|[2,*] :count textos de imagens guardados.',
        'conflicts' => '{1} 1 imagem foi entretanto alterada por outra pessoa e não foi guardada. Volte a abrir para ver o novo texto.|[2,*] :count imagens foram entretanto alteradas por outra pessoa e não foram guardadas. Volte a abrir para ver os novos textos.',
        'refused' => '{1} Não pode editar 1 destas imagens.|[2,*] Não pode editar :count destas imagens.',
        'record_missing' => 'Este registo já não existe. Nada foi guardado.',
        'unauthorized' => 'Não pode editar estes textos das imagens.',
    ],
];
