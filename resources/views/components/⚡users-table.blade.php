<?php

use App\Models\User;
use Livewire\Component;
use Livewire\Attributes\On;

new class extends Component {
    public $search = '';
    public $role = '';
    public $active = '';


    public function getUsersProperty()
    {
        return User::query()
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('email', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->role, function ($query) {
                $query->where('role', $this->role);
            })
            ->when($this->active !== '', function ($query) {
                $query->where('is_active', $this->active);
            })
            ->latest()
            ->paginate(14);
    }
    public function toggleActive($userId)
    {
        $user = User::findOrFail($userId);

        $user->update([
            'is_active' => !$user->is_active,
        ]);
    }

    public function deleteUser($userId)
    {
        $user = User::findOrFail($userId);
        $user->delete();
    }
};
?>

<div>

    <div class="card p-5 w-full">

        <div class="users-header flex justify-between items-center flex-row flex-nowrap gap-5  w-full pb-4">
            <h3 class="">Users List</h3>
            <div class="h-full flex justify-end gap-5">
            {{-- Search --}}
            <div class=" flex flex-row  items-center gap-5 border rounded">
                <i data-lucide="search" class="h-24px"></i>
                <input type="text" placeholder="Search users..." wire:model.live.debounce.300ms="search"
                    class="w-full border-0 focus:border-transparent focus:outline-none">
            </div>

            <livewire:add-user />
            </div>
        </div>


        {{-- Users table --}}

        <div class="users-table w-full overflow-x-auto" wire:key="users-table-container">

            <table class="w-full text-left border border-gray-200 p-1.5">

                <thead class="bg-gray-200 p-1.5">
                    <tr class="p-1.5 text-sm">
                        <th>Name</th>
                        <th>Email</th>
                        <th>
                            <div class="flex-1">
                                <select wire:model.live="role" class="h-8 border rounded">
                                    <option value="">All Roles</option>
                                    <option value="admin">Admin</option>
                                    <option value="user">User</option>
                                </select>
                            </div>
                        </th>
                        <th>
                            <div class="flex-1">
                                <select wire:model.live="active" class="h-8 border rounded">
                                    <option value="">All Status</option>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody class="p-1.5 text-sm">

                    @forelse($this->users as $user)

                        <tr wire:key="user-{{ $user->id }}" class="border border-gray-100 p-1.5">

                            <td>
                                {{ $user->name }}
                            </td>

                            <td>
                                {{ $user->email }}
                            </td>

                            <td>
                                {{ ucfirst($user->role) }}
                            </td>

                            <td>
                                @if($user->is_active)
                                    <span class="bg-green-200 rounded-2xl p-1">Active</span>
                                @else
                                    <span class="bg-red-200 rounded-2xl p-1">Inactive</span>
                                @endif
                            </td>

                            <td>
                                {{ $user->created_at->format('d M Y') }}
                            </td>
                            <td>
                                <button type="button" wire:click="toggleActive({{ $user->id }})"
                                    class="m-2 p-1.5 rounded-xl text-blue-600 bg-blue-100 hover:bg-blue-200">
                                    {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                                <button type="button" wire:click="deleteUser({{ $user->id }})">
                                    <i data-lucide="trash" class="text-red-400"></i>
                                </button>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6">
                                No users found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>
            <div class="mt-4 pt-2 wire:key=" users-pagination"">
                {{ $this->users->links() }}
            </div>

        </div>

    </div>
</div>