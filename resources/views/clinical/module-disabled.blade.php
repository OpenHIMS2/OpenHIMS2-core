@extends('layouts.clinical')

@section('title', 'Module disabled')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card border shadow-sm text-center">
                <div class="card-body py-5">
                    <i class="bi bi-puzzle text-muted" style="font-size: 3rem;"></i>
                    <h4 class="mt-3">This module is disabled</h4>
                    <p class="text-muted mb-4">
                        The <strong>{{ strtoupper($moduleCode ?? 'requested') }}</strong> module that provides
                        this page has been disabled by an administrator. Its data is safe and the page
                        will return as soon as the module is enabled again.
                    </p>
                    <a href="{{ route('clinical.dashboard') }}" class="btn btn-outline-primary">
                        <i class="bi bi-arrow-left me-1"></i> Back to my views
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
