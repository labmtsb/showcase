<?php

use Livewire\Component;

new class extends Component {
    public $menuItems = [
        [
            'label' => 'Users',
            'route' => '/users',
            'icon' => 'users',
        ],
    ];
};
?>

<div>
    <ul class="space-y-2 font-medium">

        @foreach ($menuItems as $key => $value)
            <livewire:partial.navitem :route="$value['route']" :label="$value['label']" :icon="$value['icon']" />
        @endforeach

    </ul>
</div>
