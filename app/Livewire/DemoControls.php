<?php

namespace App\Livewire;

use App\Agent\Registrar;
use App\Agent\RegistryUnavailable;
use Livewire\Component;

/** Lets anyone (judges included) make one step fail on purpose and watch the agent recover. */
class DemoControls extends Component
{
    public function toggle(Registrar $registrar): void
    {
        try {
            $registrar->setOutage(! $registrar->outageUntil());
        } catch (RegistryUnavailable) {
            // the registry service itself is unreachable, which the page already shows
        }
    }

    public function render(Registrar $registrar)
    {
        try {
            $until = $registrar->outageUntil();
            $reachable = true;
        } catch (RegistryUnavailable) {
            [$until, $reachable] = [null, false];
        }

        return view('livewire.demo-controls', ['until' => $until, 'reachable' => $reachable]);
    }
}
