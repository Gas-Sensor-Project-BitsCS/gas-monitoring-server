@extends('layouts.app')
@section('content')
    <div class="p-5">

        {{-- Header --}}
        <div class="page-header flex flex-row justify-between  mb-2">

            <div>
                <h1 class=" text-2xl font-semibold">
                    Alerts
                </h1>
                <p>system and Devices alerts</p>
            </div>
            
        </div>


        {{-- Users table --}}
        <livewire:alerts-table/>

    </div>
@endsection

@push('scripts')
    {{-- <script>
        lucide.createIcons();
    </script> --}}
@endpush