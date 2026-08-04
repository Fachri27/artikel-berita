<?php

namespace App\Livewire\Admin\Articles;

use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class Create extends Component
{
    public function render()
    {
        return view('livewire.admin.articles.create');
    }
}