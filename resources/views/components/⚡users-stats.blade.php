<?php

use Livewire\Component;
use App\Models\User;
use Livewire\Attributes\Computed;

new class extends Component {


    #[Computed]
    public function stats(): array
    {
        return [
            'total' => User::count(),

            'active' => User::where('is_active', true)->count(),

            'inactive' => User::where('is_active', false)->count(),

            'admins' => User::where('role', 'admin')->count(),

            'regular_users' => User::where('role', 'user')->count(),
        ];
    }
};
?>

<div>
    <div class="p-5" wire:poll.10s>
        <div class="info-data flex justify-between">

            <div class="card flex flex-col flex-1  shadow-s">
                <div class="info flex flex-row justify-between">
                <div class="info">
                    <h3 class="card-title pb-3">Total Users</h3>
                    <h2 class="text-purple-700 pb-3">{{ number_format($this->stats['total']) }}</h2>
                </div>
                <div class="card-icon text-purple-700 bg-purple-100">
                    <i data-lucide="users"></i>
                </div>
                </div>
                <p>Registered accounts</p>
            </div>


            <div class="card flex flex-col flex-1 shadow-s">
                <div class="info flex flex-row justify-between">
                <div class="info ">
                    <h3 class="card-title pb-3">Active Users</h3>
                    <h2 class="text-green-500 pb-3">{{ number_format($this->stats['active']) }}</h2>
                </div>
                <div class="card-icon text-green-500 bg-green-100">
                    <i data-lucide="user-check"></i>
                </div>
                </div>
                <p>Can access the system</p>
            </div>


            <div class="card flex flex-col flex-1 shadow-s">
                <div class="info flex flex-row justify-between">
                <div class="info ">
                    <h3 class="card-title pb-3">Inactive Users</h3>
                    <h2 class="text-red-500 pb-3">{{ number_format($this->stats['inactive']) }}</h2>
                </div>
                <div class="card-icon text-red-500 bg-red-100">
                    <i data-lucide="user-x"></i>
                </div>
                </div>
                <p>Access disabled</p>
            </div>


            <div class="card flex flex-col flex-1 shadow-s">
                <div class="info flex flex-row justify-between">
                <div class="info ">
                    <h3 class="card-title pb-3">Administrators</h3>
                    <h2 class="text-amber-500 pb-3">{{ number_format($this->stats['admins']) }}</h2>
                </div>
                <div class="card-icon text-amber-500 bg-amber-100">
                    <i data-lucide="shield-check"></i>
                </div>
                </div>
                <p>Admin accounts</p>
            </div>

            <div class="card flex flex-col flex-1 shadow-s">
                <div class="info flex flex-row justify-between">
                <div class="info ">
                    <h3 class="card-title pb-3">Regular Users</h3>
                    <h2 class="text-blue-500 pb-3">{{ number_format($this->stats['regular_users']) }}</h2>
                </div>
                <div class="card-icon text-blue-500 bg-blue-100">
                    <i data-lucide="user"></i>
                </div>
                </div>
                <p>Standard accounts</p>
            </div>

        </div>
    </div>
</div>