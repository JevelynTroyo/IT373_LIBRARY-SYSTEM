<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class ConfirmDelete extends Component
{
    public function __construct(
        public string $action,
        public string $title,
        public string $buttonText = 'Delete',
        public string $itemType = 'item',
        public string $formClass = '',
        public string $buttonClass = 'secondary',
    ) {
    }

    public function render(): View
    {
        return view('components.confirm-delete');
    }

    public function formId(): string
    {
        return 'delete-form-'.substr(hash('sha256', $this->action), 0, 12);
    }
}
