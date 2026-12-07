<?php

namespace App\Livewire;

use Livewire\Component;

class ThemeToggle extends Component
{
    public string $theme;

    public function mount()
    {
        $this->theme = auth()->user()->theme_preference;
    }

    public function toggle()
    {
        $this->theme = $this->theme === 'dark' ? 'light' : 'dark';

        auth()->user()->update(['theme_preference' => $this->theme]);

        $this->dispatch('theme-changed', theme: $this->theme);
    }

    public function render()
    {
        return view('livewire.theme-toggle');
    }
}