<?php

use Livewire\Component;

new class extends Component {
    public $menuItems = [
        [
            'label' => 'Home',
            'route' => '/home',
            'icon' => 'house',
        ],
        [
            'label' => 'Projects',
            'route' => '/projects',
            'icon' => 'folder-kanban',
        ],
        [
            'label' => 'Showcase',
            'route' => '/showcase',
            'icon' => 'layers',
        ],
        [
            'label' => 'Profile',
            'route' => '/profile',
            'icon' => 'user-cog',
        ],
        [
            'label' => 'Notifications',
            'route' => '/notifications',
            'icon' => 'bell',
            'show-badge' => 'true',
            'badge-type' => 'unread',
        ],
    ];
};
?>

<div>
    <ul class="space-y-2 font-medium">

        @foreach ($menuItems as $key => $value)
            <livewire:partial.navitem :key="$value['route']" :route="$value['route']" :label="$value['label']" :icon="$value['icon']"
                :show-badge="$value['show-badge'] ?? false" :badge-type="$value['badge-type'] ?? 'unread'" />
        @endforeach

    </ul>
</div>
