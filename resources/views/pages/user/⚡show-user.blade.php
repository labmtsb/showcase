<?php

use Livewire\Component;

new class extends Component {
    public string $title = 'Users';

    public array $breadcrumb = [['name' => 'Users', 'url' => '#']];

    public function rendering($view)
    {
        $view->layoutData([
            'title' => $this->title,
            'breadcrumb' => $this->breadcrumb,
        ]);
    }
};
?>

<div>
    {{-- The biggest battle is the war against ignorance. - Mustafa Kemal Atatürk --}}
</div>
