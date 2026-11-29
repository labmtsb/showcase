<?php

use Livewire\Component;

new class extends Component {
    public string $title = 'Profile';

    public array $breadcrumb = [['name' => 'Profile', 'url' => '#']];

    public function rendering($view)
    {
        $view->layoutData([
            'title' => $this->title,
            'breadcrumb' => $this->breadcrumb,
        ]);
    }
};
?>

<div class="space-y-4">
    <div class="flex justify-between items-center mb-4">

        <h2 class="text-xl font-semibold text-heading">
            Profile
        </h2>

    </div>


    <x-card size="xl" padding="md">
        <livewire:pages::profile.avatar />
    </x-card>

    <x-card size="xl" padding="md">
        <livewire:pages::profile.profile />
    </x-card>

    <x-card size="xl" padding="md">
        <livewire:pages::profile.password />
    </x-card>

</div>
