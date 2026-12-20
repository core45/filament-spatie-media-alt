<?php

declare(strict_types=1);

return [
    'action' => [
        'label' => 'Textos de imágenes',
        'label_with_count' => 'Textos de imágenes (:described de :total descritas)',
        'save_record_first' => 'Guarda primero el formulario para describir sus imágenes.',
        'item_label' => 'Editar texto alternativo',
        'item_label_missing' => 'Falta el texto alternativo: editar',
    ],
    'modal' => [
        'heading' => 'Textos de imágenes: :field',
        'heading_single' => 'Texto de la imagen: :file',
        'description' => 'Describe cada imagen para las personas que no pueden verla y para los buscadores. Los cambios se guardan al pulsar el botón de abajo, independientemente del formulario.',
        'submit' => 'Guardar textos',
        'alt' => 'Texto alternativo',
        'alt_locale' => 'Texto alternativo (:locale)',
        'decorative' => 'Imagen decorativa',
        'decorative_help' => 'La imagen no aporta información, por lo que los lectores de pantalla la omiten (alt=""). Los textos se conservan.',
        'row_missing' => ':file (falta la descripción)',
        'pending' => '{1} 1 archivo nuevo aún no está guardado. Guarda primero el formulario y luego descríbelo.|[2,*] :count archivos nuevos aún no están guardados. Guarda primero el formulario y luego descríbelos.',
        'empty' => 'Este campo no tiene imágenes guardadas.',
        'empty_single' => 'Esta imagen no está guardada en este campo o no puedes editarla.',
    ],
    'notifications' => [
        'saved' => '{0} No ha cambiado nada.|{1} 1 texto de imagen guardado.|[2,*] :count textos de imágenes guardados.',
        'conflicts' => '{1} Otra persona modificó 1 imagen mientras tanto y no se guardó. Vuelve a abrir para ver el nuevo texto.|[2,*] Otra persona modificó :count imágenes mientras tanto y no se guardaron. Vuelve a abrir para ver los nuevos textos.',
        'refused' => '{1} No puedes editar 1 de estas imágenes.|[2,*] No puedes editar :count de estas imágenes.',
        'record_missing' => 'Este registro ya no existe. No se guardó nada.',
        'unauthorized' => 'No puedes editar estos textos de imágenes.',
    ],
];
