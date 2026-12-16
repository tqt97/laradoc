<?php

namespace App\View\Components\Prezet;

use Illuminate\View\Component;
use Illuminate\View\View;

class Footer extends Component
{
    public array $navigationItems;

    public function __construct(Header $header)
    {
        $this->navigationItems = $header->navigationItems;
    }

    public function render(): View
    {
        return view('components.prezet.footer', [
            'navigationItems' => $this->navigationItems,
        ]);
    }
}
