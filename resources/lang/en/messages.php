<?php

declare(strict_types=1);

return [
    'action' => [
        'label' => 'Image texts',
        'label_with_count' => 'Image texts (:described of :total described)',
        'save_record_first' => 'Save the form first to describe its images.',
    ],
    'modal' => [
        'heading' => 'Image texts: :field',
        'description' => 'Describe each image for people who cannot see it and for search engines. Changes are saved when you press the button below, independently of the form.',
        'submit' => 'Save texts',
        'alt' => 'Alt text',
        'alt_locale' => 'Alt text (:locale)',
        'decorative' => 'Decorative image',
        'decorative_help' => 'The image adds no information, so screen readers skip it (alt=""). Texts are kept.',
        'row_missing' => ':file (description missing)',
        'pending' => '{1} 1 new file is not saved yet. Save the form first, then describe it.|[2,*] :count new files are not saved yet. Save the form first, then describe them.',
        'empty' => 'This field has no saved images.',
    ],
    'notifications' => [
        'saved' => '{0} Nothing changed.|{1} 1 image text saved.|[2,*] :count image texts saved.',
        'conflicts' => '{1} 1 image was changed by someone else meanwhile and was not saved. Reopen to see the new text.|[2,*] :count images were changed by someone else meanwhile and were not saved. Reopen to see the new texts.',
        'refused' => '{1} You may not edit 1 of these images.|[2,*] You may not edit :count of these images.',
        'record_missing' => 'This record no longer exists. Nothing was saved.',
        'unauthorized' => 'You may not edit these image texts.',
    ],
];
