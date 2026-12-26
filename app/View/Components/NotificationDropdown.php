<?php

namespace App\View\Components;

use App\Services\NotificationService;
use Illuminate\View\Component;

class NotificationDropdown extends Component
{
    public int $totalNoLeidas;

    public function __construct()
    {
        $notificationService = app(NotificationService::class);
        $this->totalNoLeidas = $notificationService->contarNoLeidas(auth()->id());

    }

    public function render()
    {
        return view('components.notification-dropdown');
    }
}
