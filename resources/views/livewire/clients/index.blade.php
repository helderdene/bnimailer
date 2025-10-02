@php
use App\Models\Client;

$search = $search ?? '';
$filterStatus = $filterStatus ?? 'all';

$clients = Client::query()
    ->with('event')
    ->when($search, fn($q) => $q->where(function($q) use ($search) {
        $q->where('name', 'like', '%' . $search . '%')
            ->orWhere('email', 'like', '%' . $search . '%');
    }))
    ->when($filterStatus === 'attended', fn($q) => $q->where('attendance_status', 'attended'))
    ->when($filterStatus === 'did_not_attend', fn($q) => $q->where('attendance_status', 'did_not_attend'))
    ->when($filterStatus === 'pending', fn($q) => $q->where('attendance_status', 'pending'))
    ->latest()
    ->paginate(20);
@endphp

<?php

use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public $search = '';
    public $filterStatus = 'all';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFilterStatus()
    {
        $this->resetPage();
    }
}; ?>

<x-layouts.app>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        * {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        /* Modern Card Styles */
        .modern-card {
            background: linear-gradient(145deg, #ffffff 0%, #fafafa 100%);
            border-radius: 16px;
            padding: 24px;
            box-shadow:
                0 1px 2px rgba(0, 0, 0, 0.04),
                0 4px 8px rgba(0, 0, 0, 0.06);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Table Styles */
        .participants-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
        }

        .participants-table thead {
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .participants-table th {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            padding: 14px 16px;
            border-bottom: 1px solid #e2e8f0;
        }

        .participants-table tbody tr {
            transition: all 0.2s ease;
            border-bottom: 1px solid #f1f5f9;
        }

        .participants-table tbody tr:hover {
            background: #fafbfc;
        }

        .participants-table td {
            padding: 14px 16px;
            font-size: 14px;
        }

        /* Status Badge */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        /* Animations */
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-slide-up {
            animation: slideUp 0.5s ease forwards;
        }
    </style>

    <!-- Page Header -->
    <div class="mb-6 animate-slide-up">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">
                    My Participants
                </h1>
                <p class="text-gray-500 mt-1 text-sm">Manage your event participants and contacts</p>
            </div>
        </div>
    </div>

    <!-- Main Content Card -->
    <div class="modern-card animate-slide-up" style="animation-delay: 0.1s;">
        <!-- Filters Section -->
        <div class="flex flex-col sm:flex-row gap-3 mb-6">
            <div class="flex-1 relative">
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Search by name or email..."
                       class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                <div class="absolute left-3 top-2.5">
                    <flux:icon name="magnifying-glass" class="w-4 h-4 text-gray-400" />
                </div>
            </div>

            <div class="flex gap-2">
                <button wire:click="$set('filterStatus', 'all')"
                        class="px-3 py-1.5 text-xs font-medium rounded-lg transition-all {{ $filterStatus == 'all' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    All
                </button>
                <button wire:click="$set('filterStatus', 'attended')"
                        class="px-3 py-1.5 text-xs font-medium rounded-lg transition-all {{ $filterStatus == 'attended' ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    Attended
                </button>
                <button wire:click="$set('filterStatus', 'did_not_attend')"
                        class="px-3 py-1.5 text-xs font-medium rounded-lg transition-all {{ $filterStatus == 'did_not_attend' ? 'bg-red-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    Did Not Attend
                </button>
                <button wire:click="$set('filterStatus', 'pending')"
                        class="px-3 py-1.5 text-xs font-medium rounded-lg transition-all {{ $filterStatus == 'pending' ? 'bg-gray-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    Pending
                </button>
            </div>
        </div>

        <!-- Participants Table -->
        <div class="overflow-x-auto">
            <table class="participants-table w-full">
                    <thead>
                        <tr>
                            <th class="text-left">Participant Details</th>
                            <th class="text-left">Email</th>
                            <th class="text-left">Event</th>
                            <th class="text-center">Attendance</th>
                            <th class="text-left">Registered</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($clients as $client)
                            <tr wire:key="client-{{ $client->id }}">
                                <td>
                                    <div class="flex items-start gap-3">
                                        <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-500 flex items-center justify-center text-white font-bold text-sm">
                                            {{ $client->initials }}
                                        </div>
                                        <div>
                                            <div class="font-semibold text-gray-900">
                                                {{ $client->name }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="text-sm text-gray-600">{{ $client->email }}</div>
                                </td>
                                <td>
                                    <div class="text-sm text-gray-700">{{ $client->event?->name ?? 'N/A' }}</div>
                                </td>
                                <td class="text-center">
                                    @if($client->attendance_status === 'attended')
                                        <span class="status-badge" style="background: rgba(16, 185, 129, 0.1); color: #047857;">
                                            <div class="w-1.5 h-1.5 rounded-full bg-emerald-500"></div>
                                            Attended
                                        </span>
                                    @elseif($client->attendance_status === 'did_not_attend')
                                        <span class="status-badge" style="background: rgba(239, 68, 68, 0.1); color: #991b1b;">
                                            <div class="w-1.5 h-1.5 rounded-full bg-red-500"></div>
                                            Did Not Attend
                                        </span>
                                    @else
                                        <span class="status-badge" style="background: rgba(107, 114, 128, 0.1); color: #4b5563;">
                                            <div class="w-1.5 h-1.5 rounded-full bg-gray-500"></div>
                                            Pending
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="text-sm text-gray-500">{{ $client->registration_date->format('M d, Y') }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="w-12 h-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                        </svg>
                                        <p class="text-gray-500 text-lg font-medium">No participants found</p>
                                        <p class="text-gray-400 text-sm mt-1">Try adjusting your search or filters</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($clients->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">
                    {{ $clients->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>